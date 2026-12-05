<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Mutuelle;
use App\Models\Operation;
use App\Models\User;
use App\Services\Stats\ManagerStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Statistiques du responsable (F-28, RM-34). */
class ManagerStatsTest extends TestCase
{
    use RefreshDatabase;

    private User $afi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15');
        $this->afi = User::factory()->create(['name' => 'Afi']);
    }

    private function op(Membership $m, OperationType $type, int $amount, string $paidOn): Operation
    {
        return Operation::create([
            'group_id' => $m->group_id, 'membership_id' => $m->id, 'type' => $type, 'amount_fcfa' => $amount,
            'paid_on' => $paidOn, 'client_uuid' => (string) Str::uuid(), 'created_by' => $this->afi->id,
        ]);
    }

    public function test_gains_par_mois_par_groupe_et_par_mutuelle(): void
    {
        $mutuelle = Mutuelle::factory()->create(['owner_user_id' => $this->afi->id, 'name' => 'Les Battantes']);
        $g1 = Group::factory()->create(['name' => 'Lundi', 'mutuelle_id' => $mutuelle->id, 'starts_on' => '2026-06-01']);
        $g2 = Group::factory()->create(['name' => 'Jeudi', 'starts_on' => '2026-06-01']);
        $p1 = $this->joinGroup($this->afi, $g1, Role::President);
        $t2 = $this->joinGroup($this->afi, $g2, Role::Tresorier);

        $this->op($p1, OperationType::Commission, 1000, '2026-05-10');
        $this->op($p1, OperationType::Commission, 1500, '2026-06-10');
        $this->op($t2, OperationType::Commission, 2000, '2026-06-12');
        // Annulée : exclue (RM-34).
        $cancelled = $this->op($p1, OperationType::Commission, 9999, '2026-06-01');
        Operation::create(['group_id' => $g1->id, 'type' => OperationType::Annulation, 'amount_fcfa' => 9999, 'paid_on' => '2026-06-02',
            'reverses_id' => $cancelled->id, 'client_uuid' => (string) Str::uuid(), 'created_by' => $this->afi->id]);

        // Un groupe où Afi est simple membre ne compte pas.
        $g3 = Group::factory()->create();
        $this->op($this->joinGroup($this->afi, $g3), OperationType::Commission, 7000, '2026-06-01');

        $stats = app(ManagerStats::class)->for($this->afi);

        $this->assertSame(4500, $stats['total_commission']);
        $this->assertSame([0, 0, 0, 0, 1000, 3500], array_column($stats['by_month'], 'amount'));
        $this->assertSame(['Jeudi', 'Lundi'], array_column($stats['by_group'], 'name'));
        $this->assertSame([2000, 2500], array_column($stats['by_group'], 'total'));
        $this->assertSame([['name' => 'Les Battantes', 'total' => 2500], ['name' => 'Sans Mutuelle', 'total' => 2000]], $stats['by_mutuelle']);
    }

    public function test_ponctualite_retards_et_total_collecte(): void
    {
        // 5 000 FCFA par mois depuis le 1er mai, 3 jours de grâce : 2 échéances jugées le 15 juin.
        $group = Group::factory()->create(['amount_fcfa' => 5000, 'starts_on' => '2026-05-01']);
        $this->joinGroup($this->afi, $group, Role::President);
        $kossi = $this->joinGroup(User::factory()->create(), $group);
        $rose = $this->joinGroup(User::factory()->create(), $group);

        $this->op($kossi, OperationType::Cotisation, 10000, '2026-05-02'); // mai et juin d'avance : 2 à temps
        $this->op($rose, OperationType::Cotisation, 5000, '2026-05-20');   // mai en retard, juin impayé

        $stats = app(ManagerStats::class)->for($this->afi);

        // Afi (présidente) n'a rien payé non plus : 6 échéances jugées, 2 à temps.
        $this->assertSame(6, $stats['on_time_counted']);
        $this->assertSame(33, $stats['on_time_rate']);
        $this->assertSame(2, $stats['late_members']);
        $this->assertSame(15000, $stats['late_amount']);
        $this->assertSame(15000, $stats['collected_total']);

        // Une nouvelle opération change la clé du cache : les chiffres suivent.
        $this->op($rose, OperationType::Cotisation, 5000, '2026-06-15');
        $this->assertSame(20000, app(ManagerStats::class)->for($this->afi)['collected_total']);
    }

    public function test_le_tableau_de_bord_affiche_les_stats_au_responsable_seulement(): void
    {
        $group = Group::factory()->create();
        $this->joinGroup($this->afi, $group, Role::President);
        $kossi = User::factory()->create();
        $this->joinGroup($kossi, $group);

        $this->actingAs($this->afi)->get('/tableau-de-bord')->assertSee('Mon activité de responsable')->assertSee('Mes commissions des 6 derniers mois');
        $this->actingAs($kossi)->get('/tableau-de-bord')->assertDontSee('Mon activité de responsable');
    }
}
