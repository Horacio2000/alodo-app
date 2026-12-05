<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use App\Services\Ledger\MemberLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

/** Cotisations : F-09 à F-11, F-17, RM-01 à RM-04, NF-13. */
class ContributionTest extends TestCase
{
    use RefreshDatabase;

    private User $tresorier;

    private Group $group;

    private Membership $kossi;

    protected function setUp(): void
    {
        parent::setUp();
        // Groupe de 5 000 FCFA par mois, commencé le 5 janvier. Le 10 mars, 3 échéances sont arrivées.
        $this->travelTo('2026-03-10');
        $this->group = Group::factory()->create(['amount_fcfa' => 5000, 'starts_on' => '2026-01-05']);
        $this->joinGroup(User::factory()->create(), $this->group, Role::President);
        $this->tresorier = User::factory()->create();
        $this->joinGroup($this->tresorier, $this->group, Role::Tresorier);
        $this->kossi = $this->joinGroup(User::factory()->create(['name' => 'Kossi', 'phone' => '+2290196000001']), $this->group);
    }

    private function pay(int $amount, array $extra = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->tresorier)->post("/groupes/{$this->group->id}/cotisations", array_merge([
            'membership_id' => $this->kossi->id,
            'amount_fcfa' => $amount,
            'method' => 'especes',
            'paid_on' => '2026-03-10',
            'client_uuid' => (string) Str::uuid(),
        ], $extra));
    }

    private function balance()
    {
        return app(MemberLedger::class)->balance($this->kossi->fresh());
    }

    public function test_sans_paiement_le_membre_est_en_retard_de_trois_echeances(): void
    {
        $this->assertSame(15000, $this->balance()->late());
    }

    public function test_paiement_complet_puis_reçu(): void
    {
        $response = $this->pay(15000);

        $operation = Operation::firstOrFail();
        $response->assertRedirect(route('operations.receipt', [$this->group, $operation]));
        $this->assertSame('À jour', $this->balance()->summary());
        $this->assertSame('2026-01-05', $operation->period_due_on->toDateString()); // la plus ancienne (RM-02)

        $this->actingAs($this->tresorier)->get(route('operations.receipt', [$this->group, $operation]))
            ->assertOk()
            ->assertSee('Kossi a payé 15 000 FCFA le 10/03/2026')
            ->assertSee('05/01/2026, 05/02/2026, 05/03/2026')
            ->assertSee('https://wa.me/2290196000001?text=', false);
    }

    public function test_paiement_partiel_le_reste_du_est_affiche(): void
    {
        $this->pay(7000);

        $balance = $this->balance();
        $this->assertSame(8000, $balance->late());
        $this->assertSame('2026-02-05', $balance->nextUnpaidDueOn->toDateString());
        $this->assertSame(2000, $balance->paidOnNext);

        $this->actingAs($this->tresorier)->get(route('operations.receipt', [$this->group, Operation::first()]))
            ->assertSee('Échéance du 05/02/2026 : reste 3 000 FCFA');
    }

    public function test_avance_sur_les_periodes_suivantes(): void
    {
        $this->pay(25000); // 3 échéances dues + 2 d'avance (RM-02)

        $this->assertSame(10000, $this->balance()->advance());
        $this->assertSame('2026-06-05', $this->balance()->nextUnpaidDueOn->toDateString());
    }

    public function test_un_membre_a_deux_mains_doit_le_double(): void
    {
        $this->kossi->update(['shares' => 2]);
        $this->pay(15000);

        $this->assertSame(15000, $this->balance()->late()); // 3 x 10 000 - 15 000 (RM-01)
    }

    public function test_le_meme_formulaire_envoye_deux_fois_ne_cree_qu_un_paiement(): void
    {
        $uuid = (string) Str::uuid();
        $this->pay(5000, ['client_uuid' => $uuid]);
        $this->pay(5000, ['client_uuid' => $uuid]);

        $this->assertSame(1, Operation::count()); // NF-06
    }

    public function test_montant_entier_positif_obligatoire(): void
    {
        $this->pay(0)->assertSessionHasErrors('amount_fcfa');
        $this->pay(0, ['amount_fcfa' => '5000.5'])->assertSessionHasErrors('amount_fcfa'); // RM-03
        $this->assertSame(0, Operation::count());
    }

    public function test_annulation_avec_motif_sans_suppression(): void
    {
        $this->pay(15000);
        $operation = Operation::firstOrFail();
        $url = route('operations.cancel', [$this->group, $operation]);

        $this->actingAs($this->tresorier)->post($url, ['note' => ''])->assertSessionHasErrors('note');

        $this->actingAs($this->tresorier)->post($url, ['note' => 'Mauvais membre'])->assertRedirect();

        // L'erreur et sa correction restent dans le journal (RM-04).
        $this->assertModelExists($operation);
        $reversal = Operation::where('type', OperationType::Annulation)->firstOrFail();
        $this->assertSame($operation->id, $reversal->reverses_id);
        $this->assertSame(15000, $this->balance()->late(), 'le solde ne compte plus la cotisation annulée');

        // Une seconde annulation est refusée.
        $this->actingAs($this->tresorier)->post($url, ['note' => 'Encore'])->assertSessionHasErrors('note');
        $this->assertSame(2, Operation::count());
    }

    public function test_une_operation_ne_peut_etre_ni_modifiee_ni_supprimee(): void
    {
        $this->pay(5000);
        $operation = Operation::firstOrFail();

        try {
            $operation->update(['amount_fcfa' => 1]);
            $this->fail('La modification aurait dû être refusée.');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $operation->delete(); // NF-13
    }

    public function test_un_simple_membre_ne_peut_pas_encaisser(): void
    {
        $membre = User::factory()->create();
        $this->joinGroup($membre, $this->group);

        $this->pay(5000, [], $membre)->assertForbidden();
    }

    public function test_impossible_d_encaisser_pour_le_membre_d_un_autre_groupe(): void
    {
        $etranger = $this->joinGroup(User::factory()->create(), Group::factory()->create());

        $this->pay(5000, ['membership_id' => $etranger->id])->assertSessionHasErrors('membership_id');
        $this->assertSame(0, Operation::count());
    }

    public function test_le_recu_d_un_autre_groupe_renvoie_404(): void
    {
        $this->pay(5000);
        $autreGroupe = Group::factory()->create();
        $this->joinGroup($this->tresorier, $autreGroupe, Role::Tresorier);

        $this->actingAs($this->tresorier)
            ->get("/groupes/{$autreGroupe->id}/operations/".Operation::first()->id.'/recu')
            ->assertNotFound();
    }

    public function test_le_formulaire_preremplit_le_montant_du(): void
    {
        $this->pay(7000);

        $this->actingAs($this->tresorier)
            ->get(route('contributions.create', [$this->group, 'membre' => $this->kossi->id]))
            ->assertOk()
            ->assertSee('value="8000"', false);
    }

    public function test_le_tableau_de_bord_du_groupe_montre_les_soldes(): void
    {
        $this->pay(5000);

        $this->actingAs($this->tresorier)->get(route('groups.show', $this->group))
            ->assertOk()
            ->assertSee('Kossi')
            ->assertSee('En retard de 10 000 FCFA');
    }

    public function test_un_simple_membre_ne_voit_pas_les_soldes_des_autres_par_defaut(): void
    {
        $membre = User::factory()->create();
        $this->joinGroup($membre, $this->group);

        $this->actingAs($membre)->get(route('groups.show', $this->group))
            ->assertOk()
            ->assertDontSee('Kossi')
            ->assertSee('Voir mon solde');
    }

    public function test_tontine_rotative_pas_d_echeance_apres_la_fin_du_cycle(): void
    {
        $this->travelTo('2026-01-01');
        $this->group->update(['starts_on' => '2026-01-05']);
        $president = $this->group->president();
        $this->actingAs($president)->post("/groupes/{$this->group->id}/tours", ['mode' => 'tirage']); // 3 mains = 3 tours

        $this->travelTo('2026-12-01');

        $this->assertSame(15000, $this->balance()->due(), '3 tours seulement, pas 12 mois');
    }
}
