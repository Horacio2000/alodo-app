<?php

namespace Tests\Feature;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Hors ligne et PWA : NF-05, NF-06, specs section 7. */
class OfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $tresorier;

    private Group $group;

    private Membership $kossi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10');
        $this->group = Group::factory()->create(['name' => 'Tontine du lundi', 'amount_fcfa' => 5000, 'starts_on' => '2026-01-05']);
        $this->joinGroup(User::factory()->create(), $this->group, Role::President);
        $this->tresorier = User::factory()->create();
        $this->joinGroup($this->tresorier, $this->group, Role::Tresorier);
        $this->kossi = $this->joinGroup(User::factory()->create(['name' => 'Kossi']), $this->group);
    }

    private function op(array $extra = []): array
    {
        return array_merge([
            'client_uuid' => (string) Str::uuid(),
            'group_id' => $this->group->id,
            'membership_id' => $this->kossi->id,
            'amount_fcfa' => 5000,
            'method' => 'especes',
            'paid_on' => '2026-03-09',
        ], $extra);
    }

    private function sync(array $operations, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->tresorier)->postJson(route('sync.operations'), ['operations' => $operations]);
    }

    public function test_les_fichiers_de_l_application_installable_existent(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('Alodo', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
        $this->assertFileExists(public_path('sw.js'));

        // La page hors ligne est la même pour tout le monde : aucune donnée, même connecté.
        $this->actingAs($this->tresorier)->get('/hors-ligne')
            ->assertOk()->assertSee('Encaisser sans réseau')->assertDontSee('Kossi')->assertDontSee('csrf-token');
    }

    public function test_les_pages_du_tresorier_donnent_les_dernieres_donnees_connues(): void
    {
        $this->actingAs($this->tresorier)->get(route('groups.show', $this->group))
            ->assertSee('data-alodo-snapshot', false)
            ->assertSee('"suggested":15000', false)
            ->assertSee('<meta name="alodo-user" content="'.$this->tresorier->id.'">', false);

        // Un simple membre n'emporte pas la liste du groupe dans son téléphone.
        $this->actingAs($this->kossi->user)->get(route('groups.show', $this->group))->assertDontSee('data-alodo-snapshot', false);
    }

    public function test_cinq_saisies_hors_ligne_puis_reconnexion_sans_doublon(): void
    {
        // NF-06 : « 5 saisies en mode avion puis reconnexion ».
        $operations = collect(range(1, 5))->map(fn ($i) => $this->op(['amount_fcfa' => 1000 * $i, 'paid_on' => '2026-03-0'.$i]))->all();

        $this->sync($operations)->assertOk()->assertJsonCount(5, 'results')->assertJsonPath('results.0.status', 'ok');
        $this->assertSame(5, Operation::where('type', OperationType::Cotisation)->count());

        // Le réseau coupe pendant la réponse : le téléphone renvoie tout. Rien n'est créé en double.
        $this->sync($operations)->assertOk()->assertJsonPath('results.4.status', 'deja_recu');
        $this->assertSame(5, Operation::where('type', OperationType::Cotisation)->count());
    }

    public function test_la_reponse_donne_la_nouvelle_situation_du_membre(): void
    {
        $this->sync([$this->op(['amount_fcfa' => 15000])])
            ->assertJsonPath('results.0.summary', 'À jour')
            ->assertJsonPath('results.0.member', 'Kossi')
            ->assertJsonPath('results.0.duplicate', false);
    }

    public function test_deux_saisies_de_la_meme_cotisation_sont_gardees_et_signalees(): void
    {
        $this->sync([$this->op()]);
        $this->sync([$this->op()])->assertJsonPath('results.0.status', 'ok')->assertJsonPath('results.0.duplicate', true);

        $this->assertSame(2, Operation::where('type', OperationType::Cotisation)->count());
        $this->actingAs($this->tresorier)->get(route('members.show', [$this->group, $this->kossi]))->assertSee('Doublon probable');
    }

    public function test_une_saisie_refusee_n_empeche_pas_les_autres(): void
    {
        $other = Group::factory()->create();
        $stranger = $this->joinGroup(User::factory()->create(), $other);

        $response = $this->sync([
            $this->op(),
            $this->op(['group_id' => $other->id, 'membership_id' => $stranger->id]), // pas trésorier là-bas
            $this->op(['membership_id' => $stranger->id]), // membre d'un autre groupe
            $this->op(['amount_fcfa' => -5]),
        ]);

        $response->assertJsonPath('results.0.status', 'ok')
            ->assertJsonPath('results.1.status', 'refuse')
            ->assertJsonPath('results.2.status', 'refuse')
            ->assertJsonPath('results.3.status', 'refuse');
        $this->assertSame(1, Operation::where('type', OperationType::Cotisation)->count());
    }

    public function test_un_simple_membre_ne_peut_pas_synchroniser(): void
    {
        $this->sync([$this->op()], $this->kossi->user)->assertJsonPath('results.0.status', 'refuse');
        $this->assertSame(0, Operation::count());
    }

    public function test_il_faut_etre_connecte_pour_synchroniser(): void
    {
        // 401 : le téléphone garde sa file et demande de se reconnecter.
        $this->postJson(route('sync.operations'), ['operations' => [$this->op()]])->assertUnauthorized();
        $this->assertSame(0, Operation::count());
    }

    public function test_f6_un_identifiant_d_un_autre_groupe_ne_revele_rien(): void
    {
        // Revue de sécurité F-6 : un trésorier d'un AUTRE groupe renvoie le client_uuid d'une cotisation d'ici.
        $operation = $this->op();
        $this->sync([$operation])->assertJsonPath('results.0.status', 'ok');

        $other = Group::factory()->create(['starts_on' => '2026-01-05']);
        $outsider = User::factory()->create();
        $this->joinGroup($outsider, $other, Role::Tresorier);

        $this->sync([array_merge($operation, ['group_id' => $other->id])], $outsider)
            ->assertJsonPath('results.0.status', 'refuse')
            ->assertJsonMissingPath('results.0.operation_id');
    }
}
