<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use App\Services\Ledger\ContributionService;
use App\Services\Ledger\PenaltyService;
use App\Services\Ledger\SocialFundService;
use App\Support\Fcfa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Caisse sociale et règles du groupe : F-14, RM-13 à RM-16. */
class SocialFundTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private User $tresorier;

    private Group $group;

    private Membership $kossi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10');
        $this->group = Group::factory()->create([
            'amount_fcfa' => 5000,
            'starts_on' => '2026-01-05',
            'rules' => ['penalty_fcfa' => 500, 'grace_days' => 3, 'social_fund_enabled' => false, 'commission' => ['enabled' => false]],
        ]);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
        $this->tresorier = User::factory()->create();
        $this->joinGroup($this->tresorier, $this->group, Role::Tresorier);
        $this->kossi = $this->joinGroup(User::factory()->create(['name' => 'Kossi']), $this->group);
    }

    private function enable(bool $penalties = false): void
    {
        $this->actingAs($this->president)->put(route('rules.update', $this->group), [
            'penalty_kind' => 'fixed', 'penalty_fcfa' => 500, 'grace_days' => 3,
            'social_fund_enabled' => '1', 'penalties_to_social_fund' => $penalties ? '1' : '0',
        ])->assertRedirect(route('groups.show', $this->group));
        $this->group->refresh();
    }

    private function deposit(int $amount)
    {
        return $this->actingAs($this->tresorier)->post(route('social-fund.deposit', $this->group), [
            'membership_id' => $this->kossi->id, 'amount_fcfa' => $amount, 'method' => 'especes', 'paid_on' => '2026-03-10', 'note' => 'Contribution',
        ]);
    }

    private function withdraw(int $amount, array $extra = [])
    {
        return $this->actingAs($this->tresorier)->post(route('social-fund.withdraw', $this->group), array_merge([
            'membership_id' => $this->kossi->id, 'amount_fcfa' => $amount, 'reason' => 'naissance',
            'details' => 'Naissance de sa fille', 'method' => 'especes', 'paid_on' => '2026-03-10',
        ], $extra));
    }

    private function fund(): int
    {
        return app(SocialFundService::class)->balance($this->group->fresh());
    }

    public function test_caisse_fermee_tant_que_le_president_ne_l_active_pas(): void
    {
        $this->actingAs($this->tresorier)->get(route('social-fund.show', $this->group))->assertNotFound();

        // Seul le président modifie les règles.
        $this->actingAs($this->tresorier)->get(route('rules.edit', $this->group))->assertForbidden();
        $this->actingAs($this->tresorier)->put(route('rules.update', $this->group), ['penalty_kind' => 'none', 'grace_days' => 0])->assertForbidden();

        $this->enable();

        $this->assertTrue($this->group->rule('social_fund_enabled'));
        $this->assertSame(500, $this->group->rule('penalty_fcfa'));
        $this->assertSame([], array_diff(['commission'], array_keys($this->group->rules))); // les autres règles sont gardées
        $this->assertDatabaseHas('audit_logs', ['action' => 'rules.updated', 'group_id' => $this->group->id]);
        $this->actingAs($this->kossi->user)->get(route('social-fund.show', $this->group))->assertOk()->assertSee('Solde disponible');
    }

    public function test_entree_puis_sortie_avec_motif_et_beneficiaire(): void
    {
        $this->enable();

        $this->deposit(10000)->assertSessionHasNoErrors();
        $this->withdraw(4000)->assertSessionHasNoErrors();

        $this->assertSame(6000, $this->fund());
        $sortie = Operation::where('type', OperationType::CaisseSortie)->firstOrFail();
        $this->assertSame('Naissance : Naissance de sa fille', $sortie->note);
        $this->assertSame($this->kossi->id, $sortie->membership_id);

        // Le tableau du groupe montre le solde de la caisse (F-15).
        $this->actingAs($this->tresorier)->get(route('groups.show', $this->group))->assertSee(Fcfa::format(6000));
    }

    public function test_une_sortie_exige_un_motif_et_un_beneficiaire(): void
    {
        $this->enable();
        $this->deposit(10000);

        $this->withdraw(1000, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->withdraw(1000, ['membership_id' => ''])->assertSessionHasErrors('membership_id');
        $this->assertSame(10000, $this->fund());
    }

    public function test_le_solde_ne_devient_jamais_negatif(): void
    {
        $this->enable();
        $this->deposit(3000);

        $this->withdraw(5000)->assertSessionHasErrors(['sortie' => 'Solde insuffisant : la caisse sociale contient '.Fcfa::format(3000).'.']);
        $this->assertSame(3000, $this->fund());

        // Annuler l'entrée après une sortie ferait passer la caisse sous zéro : refusé.
        $this->withdraw(2000);
        $entree = Operation::where('type', OperationType::CaisseEntree)->firstOrFail();
        $this->actingAs($this->tresorier)->post(route('social-fund.cancel', [$this->group, $entree]), ['note' => 'Erreur'])
            ->assertSessionHasErrors('annulation');
        $this->assertSame(1000, $this->fund());
    }

    public function test_annuler_une_sortie_rend_l_argent_a_la_caisse(): void
    {
        $this->enable();
        $this->deposit(3000);
        $this->withdraw(2000);
        $sortie = Operation::where('type', OperationType::CaisseSortie)->firstOrFail();

        $this->actingAs($this->tresorier)->post(route('social-fund.cancel', [$this->group, $sortie]), ['note' => 'Mauvais membre'])
            ->assertSessionHasNoErrors();

        $this->assertSame(3000, $this->fund());
        $this->assertTrue($sortie->isCancelled());
    }

    public function test_un_simple_membre_ne_peut_rien_enregistrer(): void
    {
        $this->enable();

        $this->actingAs($this->kossi->user)->post(route('social-fund.deposit', $this->group), [
            'amount_fcfa' => 1000, 'method' => 'especes', 'paid_on' => '2026-03-10',
        ])->assertForbidden();
    }

    public function test_rm13_les_penalites_payees_peuvent_alimenter_la_caisse(): void
    {
        app(PenaltyService::class)->applyAutomatic();
        app(ContributionService::class)->record($this->kossi, 16500, PaymentMethod::Especes, '2026-03-10', $this->tresorier);

        $this->enable(penalties: false);
        $this->assertSame(0, $this->fund());

        $this->enable(penalties: true);
        $this->assertSame(1500, $this->fund());
    }
}
