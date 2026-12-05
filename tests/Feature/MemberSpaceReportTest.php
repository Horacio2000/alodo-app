<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\Turn;
use App\Models\User;
use App\Services\Members\MemberService;
use App\Services\Reports\GroupReport;
use App\Services\Stats\ManagerStats;
use App\Services\Turns\TurnScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Espace membre (F-16, US-05) et bilan du groupe (F-19, US-06). */
class MemberSpaceReportTest extends TestCase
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
        // 3 mains, 5 000 FCFA par mois depuis le 5 février : cagnotte de 15 000 FCFA.
        $this->group = Group::factory()->create(['name' => 'Tontine du lundi', 'amount_fcfa' => 5000, 'starts_on' => '2026-02-05']);
        $this->president = User::factory()->create(['name' => 'Afi']);
        $this->m = [
            'p' => $this->joinGroup($this->president, $this->group, Role::President),
            'k' => $this->joinGroup(User::factory()->create(['name' => 'Kossi']), $this->group),
            'r' => $this->joinGroup(User::factory()->create(['name' => 'Rose']), $this->group),
        ];
        app(TurnScheduler::class)->generate($this->group, [$this->m['k']->id, $this->m['r']->id, $this->m['p']->id], $this->president);
        // 5 % retenus sur la cagnotte, au profit d'Afi.
        $this->actingAs($this->president)->put("/groupes/{$this->group->id}/commission", [
            'enabled' => '1', 'mode' => 'percent', 'value_percent' => '5', 'payer' => 'beneficiary',
            'beneficiary_membership_id' => $this->m['p']->id,
        ]);
    }

    private function pay(Membership $m, int $amount): Operation
    {
        $this->actingAs($this->president)->post("/groupes/{$this->group->id}/cotisations", [
            'membership_id' => $m->id, 'amount_fcfa' => $amount, 'method' => 'especes',
            'paid_on' => now()->toDateString(), 'client_uuid' => (string) Str::uuid(),
        ]);

        return Operation::latest('id')->where('type', OperationType::Cotisation)->first();
    }

    private function payOutCurrentTurn(): void
    {
        $this->actingAs($this->president)->post("/groupes/{$this->group->id}/versement", [
            'turn_id' => Turn::whereNull('paid_out_at')->orderBy('position')->value('id'),
            'method' => 'especes', 'paid_on' => now()->toDateString(),
        ]);
    }

    /** Une petite histoire : février payé par tous, tour 1 versé à Kossi ; en mars, Rose ne paie pas. */
    private function story(): void
    {
        $this->travelTo('2026-02-05');
        foreach ($this->m as $m) {
            $this->pay($m, 5000);
        }
        $this->payOutCurrentTurn();
        $this->travelTo('2026-03-06');
        $this->pay($this->m['k'], 5000);
        $this->pay($this->m['p'], 5000);
    }

    public function test_l_espace_membre_montre_solde_tour_et_recus(): void
    {
        $this->story();
        $url = app(MemberService::class)->issueAccessLink($this->m['k'], $this->president);
        $token = basename($url);

        $this->get($url)->assertOk()
            ->assertSee('Mon tour')
            ->assertSee('Tour 1 sur 3')
            ->assertSee('Cagnotte reçue le 5 février 2026 : 14 250 FCFA')
            ->assertSee('Tour en cours dans le groupe : n° 2')
            ->assertSee('À jour')
            ->assertSee('5 % de la cagnotte à chaque tour');

        // Ses reçus, avec le même texte que celui du trésorier.
        $mine = Operation::where('membership_id', $this->m['k']->id)->where('type', OperationType::Cotisation)->first();
        $this->get("/a/{$token}/recus/{$mine->id}")->assertOk()->assertSee('Kossi a payé 5 000 FCFA');
        $payout = Operation::where('type', OperationType::Versement)->sole();
        $this->get("/a/{$token}/recus/{$payout->id}")->assertOk()
            ->assertSee('Commission du responsable (5 %) : 750 FCFA')
            ->assertSee('Montant reçu par Kossi : 14 250 FCFA');

        // Le reçu d'un autre membre : introuvable, même en changeant le numéro.
        $rose = Operation::where('membership_id', $this->m['r']->id)->first();
        $this->get("/a/{$token}/recus/{$rose->id}")->assertNotFound();
        $this->get("/a/mauvais-jeton/recus/{$mine->id}")->assertNotFound();
    }

    public function test_les_autres_membres_sont_masques_sauf_si_le_groupe_l_autorise(): void
    {
        $url = app(MemberService::class)->issueAccessLink($this->m['k'], $this->president);
        $this->get($url)->assertDontSee('Les membres du groupe')->assertDontSee('Rose');

        $this->group->update(['rules' => array_merge($this->group->rules, ['balances_visible_to_members' => true])]);
        $this->get($url)->assertSee('Les membres du groupe')->assertSee('Rose');
    }

    public function test_le_bilan_detaille_chaque_membre(): void
    {
        $this->story();

        $this->actingAs($this->president)->get("/groupes/{$this->group->id}/bilan")->assertOk()
            ->assertSee('Rose')->assertSee('En retard de 5 000 FCFA')
            ->assertSee('25 000 FCFA');   // collecté

        $report = app(GroupReport::class)->build($this->group, null, CarbonImmutable::today());
        $kossi = $report['rows']->firstWhere('name', 'Kossi');
        $this->assertSame(10000, $kossi['cotisations']);
        $this->assertSame(14250, $kossi['versements']);
        $this->assertSame(750, $report['totals']['commissions']);
        $this->assertSame([['position' => 1, 'name' => 'Kossi', 'net' => 14250, 'commission' => 750]],
            $report['payouts']->map(fn ($p) => array_diff_key($p, ['paid_on' => 1]))->all());

        // Sur une période : seulement les opérations de mars.
        $march = app(GroupReport::class)->build($this->group, CarbonImmutable::parse('2026-03-01'), CarbonImmutable::today());
        $this->assertSame(10000, $march['totals']['cotisations']);
        $this->assertSame(0, $march['totals']['versements']);
    }

    public function test_les_totaux_du_bilan_sont_ceux_du_tableau_de_bord(): void
    {
        $this->story();

        $stats = app(ManagerStats::class)->for($this->president);
        $report = app(GroupReport::class)->build($this->group, null, CarbonImmutable::today());

        // US-06 / US-09 : mêmes chiffres partout.
        $this->assertSame($stats['collected_total'], $report['totals']['cotisations']);
        $this->assertSame($stats['late_amount'], $report['totals']['late']);
        $this->assertSame($stats['late_members'], $report['totals']['late_members']);
        $this->assertSame($stats['total_commission'], $report['totals']['commissions']);
    }

    public function test_le_pdf_se_telecharge_et_seuls_les_responsables_y_ont_acces(): void
    {
        $this->story();

        $response = $this->actingAs($this->president)->get("/groupes/{$this->group->id}/bilan.pdf?au=2026-03-06");
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('bilan-tontine-du-lundi-2026-03-06.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported']);

        $this->actingAs($this->m['k']->user)->get("/groupes/{$this->group->id}/bilan")->assertForbidden();
        $this->actingAs($this->m['k']->user)->get("/groupes/{$this->group->id}/bilan.pdf")->assertForbidden();
    }
}
