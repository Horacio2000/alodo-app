<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use App\Services\Ledger\ContributionService;
use App\Services\Ledger\MemberLedger;
use App\Services\Ledger\PenaltyService;
use App\Services\Receipts\ReceiptText;
use App\Support\Fcfa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/** Pénalités : F-12, RM-10 à RM-12. */
class PenaltyTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private User $tresorier;

    private Group $group;

    private Membership $kossi;

    protected function setUp(): void
    {
        parent::setUp();
        // 5 000 FCFA par mois depuis le 5 janvier, pénalité 500 FCFA après 3 jours de grâce.
        // Le 10 mars : les échéances du 5 janvier, 5 février et 5 mars ont dépassé leur délai.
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
        $this->kossi = $this->joinGroup(User::factory()->create(['name' => 'Kossi', 'phone' => '+2290196000001']), $this->group);
    }

    private function penalties(): PenaltyService
    {
        return app(PenaltyService::class);
    }

    private function balance()
    {
        return app(MemberLedger::class)->balance($this->kossi->fresh());
    }

    private function pay(int $amount, string $on = '2026-03-10'): Operation
    {
        return app(ContributionService::class)->record($this->kossi->fresh(), $amount, PaymentMethod::Especes, $on, $this->tresorier);
    }

    private function kossiPenalties()
    {
        return Operation::where('membership_id', $this->kossi->id)->where('type', OperationType::Penalite)->get();
    }

    public function test_une_penalite_par_echeance_en_retard_et_jamais_deux_fois(): void
    {
        // Président et trésorier n'ont rien payé non plus : 3 membres x 3 échéances.
        $this->assertSame(9, $this->penalties()->applyAutomatic());
        $this->assertCount(3, $this->kossiPenalties());
        $this->assertSame(1500, $this->balance()->penalties);
        $this->assertSame('En retard de '.Fcfa::format(15000).', pénalités dues '.Fcfa::format(1500), $this->balance()->summary());

        // RM-11 : relancer le calcul (la nuit suivante) n'ajoute rien.
        $this->assertSame(0, $this->penalties()->applyAutomatic());
        $this->assertCount(3, $this->kossiPenalties());
        $this->assertSame(3, AuditLog::where('action', 'penalty.applied')->whereJsonContains('details->membership_id', $this->kossi->id)->count());
    }

    public function test_un_paiement_dans_le_delai_de_grace_evite_la_penalite(): void
    {
        $this->pay(5000, '2026-01-08'); // dernier jour de grâce de l'échéance du 5 janvier

        $this->penalties()->applyAutomatic();

        $this->assertSame(['2026-02-05', '2026-03-05'], $this->kossiPenalties()->map(fn ($p) => $p->period_due_on->toDateString())->all());
    }

    public function test_un_paiement_apres_le_delai_de_grace_n_efface_pas_le_retard(): void
    {
        $this->pay(15000, '2026-03-08'); // tout réglé le dernier jour de grâce de mars : trop tard pour janvier et février

        $this->penalties()->applyAutomatic();

        $this->assertSame(['2026-01-05', '2026-02-05'], $this->kossiPenalties()->map(fn ($p) => $p->period_due_on->toDateString())->all());
    }

    public function test_pas_de_penalite_avant_la_fin_du_delai_de_grace(): void
    {
        $this->travelTo('2026-01-08'); // dernier jour de grâce : pas encore de pénalité

        $this->assertSame(0, $this->penalties()->applyAutomatic());

        $this->travelTo('2026-01-09');
        $this->assertSame(3, $this->penalties()->applyAutomatic());
    }

    public function test_pourcentage_de_l_echeance_selon_les_mains(): void
    {
        $this->group->update(['rules' => array_merge($this->group->rules, ['penalty_fcfa' => 0, 'penalty_percent' => 10])]);
        $this->kossi->update(['shares' => 2]); // doit 10 000 par échéance

        $this->assertSame(1000, $this->penalties()->amountFor($this->kossi->fresh()));
    }

    public function test_aucune_penalite_si_le_groupe_n_en_prevoit_pas(): void
    {
        $this->group->update(['rules' => array_merge($this->group->rules, ['penalty_fcfa' => 0])]);

        $this->assertSame(0, $this->penalties()->applyAutomatic());
    }

    public function test_le_paiement_regle_le_retard_puis_les_penalites(): void
    {
        $this->penalties()->applyAutomatic();

        $contribution = $this->pay(16000); // 15 000 de retard + 1 000 sur les 1 500 de pénalités

        $balance = $this->balance();
        $this->assertSame(0, $balance->late());
        $this->assertSame(500, $balance->penalties);
        $this->assertSame(15000, $contribution->amount_fcfa);
        $this->assertSame(1000, app(MemberLedger::class)->penaltyPaidOf($contribution));

        $receipt = app(ReceiptText::class)->contribution($contribution);
        $this->assertStringContainsString('a payé '.Fcfa::format(16000), $receipt);
        $this->assertStringContainsString('Dont pénalités de retard : '.Fcfa::format(1000), $receipt);
    }

    public function test_les_penalites_passent_avant_l_avance(): void
    {
        $this->pay(15000, '2026-03-08');
        $this->penalties()->applyAutomatic(); // 2 pénalités : 1 000

        $this->pay(6000); // 1 000 de pénalités, puis 5 000 d'avance sur avril

        $this->assertSame(0, $this->balance()->penalties);
        $this->assertSame(5000, $this->balance()->advance());
    }

    public function test_annuler_la_cotisation_annule_aussi_le_paiement_de_penalite(): void
    {
        $this->penalties()->applyAutomatic();
        $contribution = $this->pay(16500);
        $this->assertSame(0, $this->balance()->penalties);

        app(ContributionService::class)->cancel($contribution, 'Erreur de saisie', $this->tresorier);

        $this->assertSame(1500, $this->balance()->penalties);
    }

    public function test_le_tresorier_annule_une_penalite_avec_motif_sans_qu_elle_revienne(): void
    {
        $this->penalties()->applyAutomatic();
        $penalty = $this->kossiPenalties()->first();

        $this->actingAs($this->tresorier)
            ->post(route('penalties.cancel', [$this->group, $penalty]), ['note' => ''])
            ->assertSessionHasErrors('note');

        $this->actingAs($this->tresorier)
            ->post(route('penalties.cancel', [$this->group, $penalty]), ['note' => 'Malade ce mois-là'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($penalty->isCancelled());
        $this->assertSame(1000, $this->balance()->penalties);
        $this->assertDatabaseHas('audit_logs', ['action' => 'penalty.cancelled', 'group_id' => $this->group->id]);

        // RM-11 + RM-12 : le calcul de la nuit suivante ne recrée pas la pénalité annulée.
        $this->assertSame(0, $this->penalties()->applyAutomatic());
    }

    public function test_une_penalite_deja_payee_ne_s_annule_pas_directement(): void
    {
        $this->penalties()->applyAutomatic();
        $this->pay(16500);

        $this->expectException(InvalidArgumentException::class);
        $this->penalties()->cancel($this->kossiPenalties()->first(), 'Oubli', $this->tresorier);
    }

    public function test_ajout_manuel_par_le_tresorier_mais_pas_par_un_membre(): void
    {
        $this->actingAs($this->kossi->user)
            ->post(route('penalties.store', [$this->group, $this->kossi]), ['amount_fcfa' => 1000, 'note' => 'Absent'])
            ->assertForbidden();

        $this->actingAs($this->tresorier)
            ->post(route('penalties.store', [$this->group, $this->kossi]), ['amount_fcfa' => 1000, 'note' => 'Absent à la réunion'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1000, $this->balance()->penalties);
        $this->assertSame('Absent à la réunion', $this->kossiPenalties()->first()->note);

        // La fiche du membre montre la pénalité et le montant proposé à l'encaissement l'inclut.
        $this->actingAs($this->tresorier)->get(route('members.show', [$this->group, $this->kossi]))
            ->assertOk()->assertSee('Pénalité')->assertSee('Absent à la réunion');
        $this->actingAs($this->tresorier)->get(route('contributions.create', [$this->group, 'membre' => $this->kossi->id]))
            ->assertSee('value="16000"', false);
    }

    public function test_la_commande_de_nuit(): void
    {
        $this->artisan('alodo:penalites')->expectsOutputToContain('9 pénalité(s) appliquée(s)')->assertSuccessful();
        $this->artisan('alodo:penalites')->expectsOutputToContain('0 pénalité(s)')->assertSuccessful();
    }

    public function test_le_bilan_compte_les_penalites(): void
    {
        $this->penalties()->applyAutomatic();

        $this->actingAs($this->president)->get(route('reports.show', $this->group))
            ->assertOk()
            ->assertSee('Pénalités appliquées : '.Fcfa::format(4500));
    }
}
