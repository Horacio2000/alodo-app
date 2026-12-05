<?php

namespace Tests\Feature;

use App\Enums\GroupType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\User;
use App\Support\Fcfa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ordre des tours : F-07, RM-05, RM-07. */
class TurnTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private Group $group;

    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-01');
        $this->president = User::factory()->create();
        $this->group = Group::factory()->create(['starts_on' => '2026-02-05']);
        $p = $this->joinGroup($this->president, $this->group, Role::President);
        $a = $this->joinGroup(User::factory()->create(), $this->group);
        $b = $this->joinGroup(User::factory()->create(), $this->group);
        $b->update(['shares' => 2]);
        $this->ids = ['p' => $p->id, 'a' => $a->id, 'b' => $b->id];
    }

    public function test_tirage_au_sort_un_tour_par_main(): void
    {
        $this->actingAs($this->president)->post("/groupes/{$this->group->id}/tours", ['mode' => 'tirage'])->assertRedirect();

        $turns = $this->group->currentCycle()->turns;

        // RM-05 : 4 mains (1 + 1 + 2) = 4 tours ; le membre à 2 mains a 2 tours.
        $this->assertCount(4, $turns);
        $this->assertSame(2, $turns->where('membership_id', $this->ids['b'])->count());
        $this->assertSame(
            ['2026-02-05', '2026-03-05', '2026-04-05', '2026-05-05'],
            $turns->map(fn ($t) => $t->due_on->toDateString())->all(),
        );
    }

    public function test_le_tableau_du_groupe_montre_le_tour_et_la_cagnotte(): void
    {
        $this->actingAs($this->president)->post("/groupes/{$this->group->id}/tours", ['mode' => 'tirage']);
        $this->travelTo('2026-02-10');

        // 4 mains actives × cotisation = cagnotte d'un tour. Le 1er tour (5 février) n'est pas encore versé : c'est toujours le tour en cours.
        $pot = Fcfa::format($this->group->amount_fcfa * 4);
        $this->actingAs($this->president)->get("/groupes/{$this->group->id}")
            ->assertOk()
            ->assertSee('Tour 1 sur 4')
            ->assertSee($pot)
            ->assertSee('En retard')
            ->assertSee('0 sur 3 sont à jour');
    }

    public function test_ordre_manuel(): void
    {
        $order = [$this->ids['b'], $this->ids['a'], $this->ids['b'], $this->ids['p']];

        $this->actingAs($this->president)->post("/groupes/{$this->group->id}/tours", ['mode' => 'manuel', 'order' => $order]);

        $this->assertSame($order, $this->group->currentCycle()->turns->pluck('membership_id')->all());
    }

    public function test_ordre_manuel_incoherent_refuse(): void
    {
        // Le membre "b" a 2 mains mais n'apparaît qu'une fois.
        $order = [$this->ids['b'], $this->ids['a'], $this->ids['p'], $this->ids['p']];

        $this->actingAs($this->president)
            ->post("/groupes/{$this->group->id}/tours", ['mode' => 'manuel', 'order' => $order])
            ->assertSessionHasErrors('order');

        $this->assertNull($this->group->currentCycle());
    }

    public function test_on_peut_refaire_le_tirage_avant_le_debut_mais_pas_apres(): void
    {
        $url = "/groupes/{$this->group->id}/tours";
        $this->actingAs($this->president)->post($url, ['mode' => 'tirage']);
        $this->actingAs($this->president)->post($url, ['mode' => 'tirage'])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->group->cycles()->count());

        $this->travelTo('2026-02-06'); // le cycle a commencé (RM-07)

        $this->actingAs($this->president)->post($url, ['mode' => 'tirage'])->assertSessionHasErrors('order');
    }

    public function test_les_mains_ne_changent_plus_une_fois_les_tours_tires(): void
    {
        $this->actingAs($this->president)->post("/groupes/{$this->group->id}/tours", ['mode' => 'tirage']);

        $this->actingAs($this->president)
            ->put("/groupes/{$this->group->id}/membres/{$this->ids['a']}", ['shares' => 3])
            ->assertSessionHasErrors('membership');
    }

    public function test_seul_le_president_tire_les_tours(): void
    {
        $tresorier = User::factory()->create();
        $this->joinGroup($tresorier, $this->group, Role::Tresorier);

        $this->actingAs($tresorier)->post("/groupes/{$this->group->id}/tours", ['mode' => 'tirage'])->assertForbidden();
    }

    public function test_pas_de_tours_pour_une_tontine_d_epargne(): void
    {
        $this->group->update(['type' => GroupType::Epargne]);

        $this->actingAs($this->president)
            ->post("/groupes/{$this->group->id}/tours", ['mode' => 'tirage'])
            ->assertSessionHasErrors('order');
    }
}
