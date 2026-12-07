<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Turn;
use App\Models\User;
use App\Services\Turns\TurnScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Échange de deux tours : F-08, RM-07. */
class TurnSwapTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private Group $group;

    /** @var array<string, Membership> */
    private array $m;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-10');
        $this->group = Group::factory()->create(['amount_fcfa' => 5000, 'starts_on' => '2026-02-05']);
        $this->president = User::factory()->create(['name' => 'Afi']);
        $this->m = [
            'p' => $this->joinGroup($this->president, $this->group, Role::President),
            'a' => $this->joinGroup(User::factory()->create(['name' => 'Kossi']), $this->group),
            'b' => $this->joinGroup(User::factory()->create(['name' => 'Rose']), $this->group),
        ];
        app(TurnScheduler::class)->generate($this->group, [$this->m['a']->id, $this->m['b']->id, $this->m['p']->id], $this->president);
    }

    private function turn(int $position): Turn
    {
        return Turn::where('position', $position)->sole();
    }

    private function swapTurns(int $first, int $second, ?User $as = null, string $reason = 'Mariage en février')
    {
        return $this->actingAs($as ?? $this->president)->post(route('turns.swap', $this->group), [
            'first_turn_id' => $this->turn($first)->id,
            'second_turn_id' => $this->turn($second)->id,
            'reason' => $reason,
        ]);
    }

    public function test_le_president_echange_deux_tours_et_les_dates_ne_bougent_pas(): void
    {
        $this->travelTo('2026-03-01'); // le cycle a commencé : plus de nouveau tirage possible, mais l'échange reste permis
        $dates = Turn::orderBy('position')->pluck('due_on')->map->toDateString()->all();

        $this->swapTurns(1, 3)->assertRedirect(route('turns.edit', $this->group));

        $this->assertSame($this->m['p']->id, $this->turn(1)->membership_id);
        $this->assertSame($this->m['a']->id, $this->turn(3)->membership_id);
        $this->assertSame($dates, Turn::orderBy('position')->pluck('due_on')->map->toDateString()->all());

        // L'échange est journalisé (RM-07) et affiché dans l'historique.
        $this->assertDatabaseHas('audit_logs', ['action' => 'turns.swapped', 'user_id' => $this->president->id]);
        $this->actingAs($this->president)->get(route('turns.edit', $this->group))
            ->assertOk()
            ->assertSee('Historique des échanges')
            ->assertSee('Kossi ↔ Afi')
            ->assertSee('Mariage en février');
    }

    public function test_un_tour_deja_verse_ne_s_echange_plus(): void
    {
        $this->turn(1)->update(['paid_out_at' => now()]);

        $this->swapTurns(1, 2)->assertSessionHasErrors('swap');

        $this->assertSame($this->m['a']->id, $this->turn(1)->membership_id);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'turns.swapped']);
    }

    public function test_seul_le_president_peut_echanger(): void
    {
        $this->swapTurns(1, 2, $this->m['a']->user)->assertForbidden();
    }

    public function test_le_motif_est_obligatoire_et_les_tours_doivent_etre_differents(): void
    {
        $this->swapTurns(1, 2, reason: '')->assertSessionHasErrors('reason');
        $this->swapTurns(2, 2)->assertSessionHasErrors('second_turn_id');
        $this->assertSame($this->m['a']->id, $this->turn(1)->membership_id);
    }

    public function test_deux_tours_du_meme_membre_ne_s_echangent_pas(): void
    {
        $this->m['a']->update(['shares' => 2]);
        app(TurnScheduler::class)->generate($this->group, [$this->m['a']->id, $this->m['a']->id, $this->m['b']->id, $this->m['p']->id], $this->president);

        $this->swapTurns(1, 2)->assertSessionHasErrors('swap');
    }
}
