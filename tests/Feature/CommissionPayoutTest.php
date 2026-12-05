<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Mutuelle;
use App\Models\Operation;
use App\Models\RuleChange;
use App\Models\Turn;
use App\Models\User;
use App\Services\Ledger\MemberLedger;
use App\Services\Members\MemberService;
use App\Services\Turns\TurnScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Versements (F-13) et commission du responsable (F-25, RM-06, RM-23 à RM-28). */
class CommissionPayoutTest extends TestCase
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
        $this->group = Group::factory()->create(['amount_fcfa' => 5000, 'starts_on' => '2026-02-05']);
        $this->president = User::factory()->create(['name' => 'Afi']);
        $this->tresorier = User::factory()->create(['name' => 'Bio']);
        $this->m = [
            'p' => $this->joinGroup($this->president, $this->group, Role::President),
            't' => $this->joinGroup($this->tresorier, $this->group, Role::Tresorier),
            'a' => $this->joinGroup(User::factory()->create(['name' => 'Kossi']), $this->group),
            'b' => $this->joinGroup(User::factory()->create(['name' => 'Rose']), $this->group),
        ];
        // Ordre fixé : Kossi reçoit au tour 1, Rose au tour 2, puis Bio, puis Afi.
        app(TurnScheduler::class)->generate($this->group, [$this->m['a']->id, $this->m['b']->id, $this->m['t']->id, $this->m['p']->id], $this->president);
    }

    private function setCommission(array $data, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->president)->put("/groupes/{$this->group->id}/commission", array_merge([
            'enabled' => '1',
            'beneficiary_membership_id' => $this->m['p']->id,
            'payer' => 'beneficiary',
        ], $data));
    }

    private function payOut(?int $turnId = null)
    {
        $turnId ??= Turn::whereNull('paid_out_at')->orderBy('position')->value('id');

        return $this->actingAs($this->tresorier)->post("/groupes/{$this->group->id}/versement", [
            'turn_id' => $turnId, 'method' => 'especes', 'paid_on' => now()->toDateString(),
        ]);
    }

    private function pay(Membership $membership, int $amount)
    {
        return $this->actingAs($this->tresorier)->post("/groupes/{$this->group->id}/cotisations", [
            'membership_id' => $membership->id, 'amount_fcfa' => $amount, 'method' => 'especes',
            'paid_on' => now()->toDateString(), 'client_uuid' => (string) Str::uuid(),
        ]);
    }

    public function test_seul_le_president_fixe_la_commission_sans_vote(): void
    {
        $this->setCommission(['mode' => 'percent', 'value_percent' => '5'], $this->tresorier)->assertForbidden();
        $this->setCommission(['mode' => 'percent', 'value_percent' => '5'], $this->m['a']->user)->assertForbidden();

        $this->setCommission(['mode' => 'percent', 'value_percent' => '2,5'])->assertRedirect("/groupes/{$this->group->id}");

        $this->assertSame(['enabled' => true, 'mode' => 'percent', 'value' => 250, 'payer' => 'beneficiary', 'beneficiary_membership_id' => $this->m['p']->id],
            $this->group->fresh()->rule('commission'));
        // Le cycle n'a pas commencé : la commission vaut dès le tour 1.
        $this->assertSame(1, RuleChange::sole()->effective_turn);
        $this->assertDatabaseHas('audit_logs', ['action' => 'commission.updated', 'user_id' => $this->president->id]);
    }

    public function test_la_commission_ne_peut_pas_aller_a_un_simple_membre(): void
    {
        $this->setCommission(['mode' => 'fixed', 'value_fixed' => 2000, 'beneficiary_membership_id' => $this->m['a']->id])
            ->assertSessionHasErrors('beneficiary_membership_id');
        $this->assertSame(0, RuleChange::count());
    }

    public function test_versement_avec_retenue_sur_la_cagnotte(): void
    {
        $this->setCommission(['mode' => 'percent', 'value_percent' => '5']);
        $this->travelTo('2026-02-05');

        $this->actingAs($this->tresorier)->get("/groupes/{$this->group->id}/versement")
            ->assertOk()->assertSee('Kossi')->assertSee('20 000 FCFA')->assertSee('19 000 FCFA');

        $response = $this->payOut();

        $payout = Operation::where('type', OperationType::Versement)->sole();
        $commission = Operation::where('type', OperationType::Commission)->sole();
        $response->assertRedirect("/groupes/{$this->group->id}/versements/{$payout->id}");

        // RM-06 : montant net + commission = cagnotte brute.
        $this->assertSame(19000, $payout->amount_fcfa);
        $this->assertSame(1000, $commission->amount_fcfa);
        $this->assertSame(20000, $payout->amount_fcfa + $commission->amount_fcfa);
        $this->assertSame($this->m['a']->id, $payout->membership_id);
        $this->assertSame($this->m['p']->id, $commission->membership_id); // RM-28 : au responsable
        $this->assertSame($payout->turn_id, $commission->turn_id);

        // Passage au tour suivant : c'est maintenant à Rose.
        $this->assertNotNull(Turn::where('position', 1)->value('paid_out_at'));
        $this->actingAs($this->tresorier)->get("/groupes/{$this->group->id}")->assertSee('Tour 2 sur 4')->assertSee("C'est le tour de Rose", false);

        // RM-26 : le reçu détaille la cagnotte, la commission et le net.
        $this->actingAs($this->tresorier)->get("/groupes/{$this->group->id}/versements/{$payout->id}")
            ->assertOk()
            ->assertSee('Cagnotte : 20 000 FCFA')
            ->assertSee('Commission du responsable (5 %) : 1 000 FCFA')
            ->assertSee('Montant reçu par Kossi : 19 000 FCFA');
    }

    public function test_un_tour_ne_se_verse_qu_une_fois_et_dans_l_ordre(): void
    {
        $this->travelTo('2026-02-05');
        $turn2 = Turn::where('position', 2)->value('id');

        $this->payOut($turn2)->assertSessionHasErrors('turn_id');
        $turn1 = Turn::where('position', 1)->value('id');
        $this->payOut($turn1);
        $this->payOut($turn1)->assertSessionHasErrors('turn_id'); // double clic

        $this->assertSame(1, Operation::where('type', OperationType::Versement)->count());
        // Sans commission : le bénéficiaire reçoit toute la cagnotte, aucune ligne de commission.
        $this->assertSame(20000, Operation::where('type', OperationType::Versement)->value('amount_fcfa'));
        $this->assertSame(0, Operation::where('type', OperationType::Commission)->count());
    }

    public function test_un_membre_ne_peut_pas_verser(): void
    {
        $this->actingAs($this->m['a']->user)->get("/groupes/{$this->group->id}/versement")->assertForbidden();
    }

    public function test_une_modification_ne_touche_pas_le_tour_en_cours(): void
    {
        $this->setCommission(['mode' => 'fixed', 'value_fixed' => 2000]);
        $this->travelTo('2026-02-10'); // le tour 1 est en cours

        $this->setCommission(['mode' => 'fixed', 'value_fixed' => 3000]);
        $this->assertSame(2, RuleChange::latest('id')->first()->effective_turn);

        // Tous les membres voient le changement annoncé et l'historique (RM-27).
        $this->actingAs($this->m['a']->user)->get("/groupes/{$this->group->id}")
            ->assertSee('2 000 FCFA à chaque tour, retenue sur la cagnotte du bénéficiaire')
            ->assertSee('À partir du tour 2')
            ->assertSee('Historique des modifications (2)');

        $this->payOut();
        $this->assertSame(2000, Operation::where('type', OperationType::Commission)->latest('id')->value('amount_fcfa'));

        $this->travelTo('2026-03-05');
        $this->payOut();
        $this->assertSame(3000, Operation::where('type', OperationType::Commission)->latest('id')->value('amount_fcfa'));
    }

    public function test_le_membre_est_prevenu_dans_son_espace(): void
    {
        $this->travelTo('2026-02-10');
        $this->setCommission(['mode' => 'share', 'value_share' => 1]);
        $url = app(MemberService::class)->issueAccessLink($this->m['a'], $this->president);

        $this->get($url)->assertOk()
            ->assertSee('La commission du responsable change')
            ->assertSee('1 part (5 000 FCFA) à chaque tour');
    }

    public function test_commission_payee_par_tous_les_membres(): void
    {
        // 2 000 FCFA par tour, payés par les 4 mains : 500 FCFA de supplément chacune (RM-24).
        $this->setCommission(['mode' => 'fixed', 'value_fixed' => 2000, 'payer' => 'members']);
        $this->travelTo('2026-02-05');

        foreach ($this->m as $membership) {
            $this->pay($membership, 5500);
        }

        $kossi = Operation::where('membership_id', $this->m['a']->id)->where('type', OperationType::Cotisation)->sole();
        $supplement = Operation::where('membership_id', $this->m['a']->id)->where('type', OperationType::SupplementCommission)->sole();
        $this->assertSame(5000, $kossi->amount_fcfa);
        $this->assertSame(500, $supplement->amount_fcfa);
        $this->assertSame($kossi->id, $supplement->related_id);
        $this->assertSame('À jour', app(MemberLedger::class)->balance($this->m['a']->fresh())->summary());

        // Le reçu de cotisation détaille le supplément (RM-26).
        $this->actingAs($this->tresorier)->get("/groupes/{$this->group->id}/operations/{$kossi->id}/recu")
            ->assertSee('Kossi a payé 5 500 FCFA')
            ->assertSee('supplément commission du responsable : 500 FCFA');

        // Le bénéficiaire reçoit la cagnotte entière ; la commission = les suppléments payés.
        $this->payOut();
        $this->assertSame(20000, Operation::where('type', OperationType::Versement)->value('amount_fcfa'));
        $this->assertSame(2000, Operation::where('type', OperationType::Commission)->value('amount_fcfa'));
    }

    public function test_annuler_une_cotisation_annule_son_supplement(): void
    {
        $this->setCommission(['mode' => 'fixed', 'value_fixed' => 2000, 'payer' => 'members']);
        $this->travelTo('2026-02-05');
        $this->pay($this->m['a'], 5500);
        $cotisation = Operation::where('type', OperationType::Cotisation)->sole();

        $this->actingAs($this->tresorier)->post("/groupes/{$this->group->id}/operations/{$cotisation->id}/annulation", ['note' => 'mauvais membre']);

        $this->assertSame(2, Operation::where('type', OperationType::Annulation)->count());
        $this->assertSame(0, app(MemberLedger::class)->paid($this->m['a']->fresh()));
    }

    public function test_la_commission_est_visible_avant_l_adhesion(): void
    {
        $this->setCommission(['mode' => 'percent', 'value_percent' => '5']);
        $mutuelle = Mutuelle::factory()->create(['owner_user_id' => $this->president->id]);
        $this->group->update(['mutuelle_id' => $mutuelle->id]);

        // RM-25 / RM-32 : page publique, sans compte.
        $this->get("/m/{$mutuelle->slug}")->assertOk()->assertSee('5 % de la cagnotte à chaque tour, retenue sur la cagnotte du bénéficiaire');

        // Et dans le message d'invitation WhatsApp.
        $response = $this->actingAs($this->president)->post("/groupes/{$this->group->id}/membres/{$this->m['a']->id}/lien");
        $this->assertStringContainsString(rawurlencode('Commission du responsable : 5 %'), $response->headers->get('Location'));
    }
}
