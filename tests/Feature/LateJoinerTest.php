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
use App\Services\Ledger\MemberLedger;
use App\Services\Ledger\PenaltyService;
use App\Services\Members\MemberService;
use App\Support\Fcfa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * QA-07 : un membre ajouté en cours de cycle RATTRAPE les échéances passées (option B),
 * mais n'est jamais pénalisé pour une échéance d'avant son arrivée.
 */
class LateJoinerTest extends TestCase
{
    use RefreshDatabase;

    private User $president;

    private Group $group;

    private Membership $founder;

    protected function setUp(): void
    {
        parent::setUp();
        // Groupe commencé le 5 janvier, 5 000 FCFA par mois, pénalité 500 FCFA après 3 jours de grâce.
        $this->travelTo('2026-03-10');
        $this->group = Group::factory()->create([
            'amount_fcfa' => 5000,
            'starts_on' => '2026-01-05',
            'rules' => ['penalty_fcfa' => 500, 'grace_days' => 3, 'social_fund_enabled' => false, 'commission' => ['enabled' => false]],
        ]);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
        $this->founder = $this->joinGroup(User::factory()->create(), $this->group);
    }

    private function addLateJoiner(): Membership
    {
        // Ajouté le 10 mars : les échéances du 5 janvier, 5 février et 5 mars sont déjà passées.
        return app(MemberService::class)->add($this->group, 'Ablavi Nouvelle', '+2290196000077', 1, $this->president);
    }

    private function penaltiesOf(Membership $membership)
    {
        return Operation::where('membership_id', $membership->id)->where('type', OperationType::Penalite)->get();
    }

    public function test_le_nouveau_membre_retient_sa_date_d_arrivee(): void
    {
        $this->assertSame('2026-03-10', $this->addLateJoiner()->joined_on->toDateString());
    }

    public function test_les_echeances_passees_sont_a_rattraper_et_non_en_retard(): void
    {
        $balance = app(MemberLedger::class)->balance($this->addLateJoiner()->fresh());

        $this->assertFalse($balance->isLate());
        $this->assertSame(15000, $balance->catchUp());
        $this->assertSame(15000, $balance->owed(), 'il doit toujours payer les 3 échéances');
        $this->assertSame('À rattraper : '.Fcfa::format(15000), $balance->summary());
    }

    public function test_aucune_penalite_pour_une_echeance_d_avant_son_arrivee(): void
    {
        $late = $this->addLateJoiner();

        app(PenaltyService::class)->applyAutomatic();

        $this->assertCount(0, $this->penaltiesOf($late));
        $this->assertCount(3, $this->penaltiesOf($this->founder), 'le membre fondateur reste pénalisé');
    }

    public function test_une_echeance_apres_son_arrivee_est_penalisee_normalement(): void
    {
        $late = $this->addLateJoiner();

        // Le 10 avril : l'échéance du 5 avril (après son arrivée) n'est pas réglée.
        $this->travelTo('2026-04-10');
        app(PenaltyService::class)->applyAutomatic();

        $penalties = $this->penaltiesOf($late);
        $this->assertCount(1, $penalties);
        $this->assertSame('2026-04-05', $penalties->first()->period_due_on->toDateString());

        $balance = app(MemberLedger::class)->balance($late->fresh());
        $this->assertTrue($balance->isLate());
        $this->assertSame(5000, $balance->late() - $balance->catchUp());
        $this->assertSame(15000, $balance->catchUp());
    }

    public function test_le_rattrapage_diminue_quand_il_paie(): void
    {
        $late = $this->addLateJoiner();
        app(ContributionService::class)->record($late->fresh(), 10000, PaymentMethod::Especes, '2026-03-10', $this->president);

        $balance = app(MemberLedger::class)->balance($late->fresh());
        $this->assertSame(5000, $balance->catchUp());
        $this->assertFalse($balance->isLate());
    }

    public function test_la_fiche_et_la_liste_affichent_a_rattraper(): void
    {
        $late = $this->addLateJoiner();

        $this->actingAs($this->president)->get(route('members.show', [$this->group, $late]))
            ->assertOk()->assertSee('À rattraper : '.Fcfa::format(15000))->assertDontSee('En retard de');
        $this->actingAs($this->president)->get(route('groups.show', $this->group))
            ->assertOk()->assertSee('À rattraper');
    }

    public function test_un_membre_ajoute_avant_le_debut_n_a_rien_a_rattraper(): void
    {
        $this->travelTo('2026-01-01');
        $group = Group::factory()->create(['amount_fcfa' => 5000, 'starts_on' => '2026-01-05']);
        $membership = app(MemberService::class)->add($group, 'Tôt', '+2290196000078', 1, $this->president);

        $this->assertNull($membership->joined_on, 'arrivé avant la première échéance : membre depuis le début');
    }
}
