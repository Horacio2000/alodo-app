<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\Turn;
use App\Models\User;
use App\Services\Ledger\MemberLedger;
use App\Services\Turns\TurnScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Retenue sur la cagnotte d'un bénéficiaire en retard (RM-09) et contribution à la caisse sociale (RM-14). */
class ArrearsAndContributionsTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private User $tresorier;

    private Group $group;

    /** @var array<string, Membership> */
    private array $m;

    protected function setUp(): void
    {
        parent::setUp();
        // 4 membres à 1 main, 5 000 FCFA par mois : cagnotte de 20 000 FCFA. Début le 5 février.
        $this->travelTo('2026-01-10');
        $this->group = Group::factory()->create([
            'amount_fcfa' => 5000,
            'starts_on' => '2026-02-05',
            'rules' => ['commission' => ['enabled' => false]],
        ]);
        $this->president = User::factory()->create(['name' => 'Afi']);
        $this->tresorier = User::factory()->create(['name' => 'Bio']);
        $this->m = [
            'p' => $this->joinGroup($this->president, $this->group, Role::President),
            't' => $this->joinGroup($this->tresorier, $this->group, Role::Tresorier),
            'a' => $this->joinGroup(User::factory()->create(['name' => 'Kossi']), $this->group),
            'b' => $this->joinGroup(User::factory()->create(['name' => 'Rose']), $this->group),
        ];
        // Rose reçoit au tour 2 (5 mars).
        app(TurnScheduler::class)->generate($this->group, [$this->m['a']->id, $this->m['b']->id, $this->m['t']->id, $this->m['p']->id], $this->president);
    }

    private function rules(array $data)
    {
        return $this->actingAs($this->president)->put(route('rules.update', $this->group), array_merge([
            'penalty_kind' => 'none', 'grace_days' => 0, 'social_fund_enabled' => '0',
        ], $data))->assertRedirect(route('groups.show', $this->group));
    }

    private function pay(Membership $membership, int $amount, string $on): void
    {
        $this->actingAs($this->tresorier)->post("/groupes/{$this->group->id}/cotisations", [
            'membership_id' => $membership->id, 'amount_fcfa' => $amount, 'method' => 'especes',
            'paid_on' => $on, 'client_uuid' => (string) Str::uuid(),
        ])->assertRedirect();
    }

    private function payOutNext()
    {
        return $this->actingAs($this->tresorier)->post("/groupes/{$this->group->id}/versement", [
            'turn_id' => Turn::whereNull('paid_out_at')->orderBy('position')->value('id'),
            'method' => 'especes', 'paid_on' => now()->toDateString(),
        ]);
    }

    /** Tour 1 versé le 5 février ; le 5 mars, Rose (tour 2) n'a payé que février : elle doit mars. */
    private function roseIsLateOnHerTurn(): void
    {
        $this->travelTo('2026-02-05');
        foreach ($this->m as $membership) {
            $this->pay($membership, 5000, '2026-02-05');
        }
        $this->payOutNext()->assertRedirect();

        $this->travelTo('2026-03-06');
        foreach (['p', 't', 'a'] as $key) {
            $this->pay($this->m[$key], 5000, '2026-03-05');
        }
    }

    public function test_sans_retenue_le_beneficiaire_en_retard_recoit_tout(): void
    {
        $this->roseIsLateOnHerTurn();

        $this->payOutNext()->assertRedirect();

        $this->assertSame(20000, Operation::where('type', OperationType::Versement)->latest('id')->value('amount_fcfa'));
        $this->assertTrue(app(MemberLedger::class)->balance($this->m['b']->fresh())->isLate());
    }

    public function test_avec_retenue_le_retard_est_regle_sur_la_cagnotte(): void
    {
        $this->rules(['withhold_arrears' => '1']);
        $this->roseIsLateOnHerTurn();

        $this->actingAs($this->tresorier)->get("/groupes/{$this->group->id}/versement")
            ->assertSee('Retenue pour son retard')
            ->assertSee('15 000');

        $this->payOutNext()->assertRedirect();

        // Rose reçoit 20 000 − 5 000 ; ses 5 000 de mars sont enregistrés comme une cotisation liée au versement.
        $payout = Operation::where('type', OperationType::Versement)->latest('id')->first();
        $this->assertSame(15000, $payout->amount_fcfa);
        $retained = Operation::where('type', OperationType::Cotisation)->where('related_id', $payout->id)->sole();
        $this->assertSame(5000, $retained->amount_fcfa);
        $this->assertSame($this->m['b']->id, $retained->membership_id);
        $this->assertFalse(app(MemberLedger::class)->balance($this->m['b']->fresh())->isLate());
        $this->assertDatabaseHas('audit_logs', ['action' => 'turn.paid_out']);

        $this->actingAs($this->tresorier)->get("/groupes/{$this->group->id}/versements/{$payout->id}")
            ->assertOk()
            ->assertSee('Retenue pour retard')
            ->assertSee('15 000');
    }

    public function test_la_retenue_ne_touche_pas_un_beneficiaire_a_jour(): void
    {
        $this->rules(['withhold_arrears' => '1']);
        $this->roseIsLateOnHerTurn();
        $this->pay($this->m['b'], 5000, '2026-03-06');

        $this->payOutNext()->assertRedirect();

        $this->assertSame(20000, Operation::where('type', OperationType::Versement)->latest('id')->value('amount_fcfa'));
    }

    public function test_contribution_de_la_periode_a_la_caisse_sociale(): void
    {
        $this->rules(['social_fund_enabled' => '1', 'social_fund_fcfa' => 500]);
        $this->travelTo('2026-03-10');

        $page = $this->actingAs($this->tresorier)->get(route('social-fund.show', $this->group));
        $page->assertOk()->assertSee('Contributions de la période')->assertSee('du 05/03/2026 au 04/04/2026')->assertSee('0 sur 4 à jour');

        $this->actingAs($this->tresorier)->post(route('social-fund.contributions', $this->group), [
            'memberships' => [$this->m['a']->id, $this->m['b']->id], 'method' => 'especes', 'paid_on' => '2026-03-10',
        ])->assertSessionHas('status', '2 contribution(s) enregistrée(s).');

        $this->assertSame(2, Operation::where('type', OperationType::CaisseEntree)->where('amount_fcfa', 500)->count());
        $this->actingAs($this->tresorier)->get(route('social-fund.show', $this->group))->assertSee('2 sur 4 à jour');

        // Kossi a déjà payé : le recocher ne crée pas une deuxième contribution.
        $this->actingAs($this->tresorier)->post(route('social-fund.contributions', $this->group), [
            'memberships' => [$this->m['a']->id], 'method' => 'especes', 'paid_on' => '2026-03-10',
        ])->assertSessionHasErrors('contributions');
        $this->assertSame(2, Operation::where('type', OperationType::CaisseEntree)->count());

        // À la période suivante, tout le monde redoit sa contribution.
        $this->travelTo('2026-04-06');
        $this->actingAs($this->tresorier)->get(route('social-fund.show', $this->group))->assertSee('0 sur 4 à jour');
    }

    public function test_seul_un_responsable_encaisse_les_contributions(): void
    {
        $this->rules(['social_fund_enabled' => '1', 'social_fund_fcfa' => 500]);

        $this->actingAs($this->m['a']->user)->post(route('social-fund.contributions', $this->group), [
            'memberships' => [$this->m['a']->id], 'method' => 'especes', 'paid_on' => now()->toDateString(),
        ])->assertForbidden();
    }
}
