<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Mutuelle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Mutuelles : F-26, RM-29 à RM-33. */
class MutuelleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_creer_une_mutuelle_avec_banniere_et_reglement_pdf(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post('/mutuelles', [
            'name' => 'Tontines de Dantokpa',
            'description' => 'Depuis 2015 au marché Dantokpa.',
            'rules_text' => 'Chacun cotise le 5 du mois.',
            'banner' => UploadedFile::fake()->image('banniere.jpg', 2400, 1000),
            'rules_pdf' => UploadedFile::fake()->create('reglement.pdf', 300, 'application/pdf'),
        ])->assertRedirect();

        $mutuelle = Mutuelle::firstOrFail();
        $this->assertSame($owner->id, $mutuelle->owner_user_id); // RM-29
        $this->assertSame('tontines-de-dantokpa', $mutuelle->slug);

        // Bannière : WebP 1 200 x 400, 150 Ko au plus (specs 4.4).
        $banner = Storage::disk('public')->get($mutuelle->banner_path);
        $this->assertSame([1200, 400], array_slice(getimagesizefromstring($banner), 0, 2));
        $this->assertLessThanOrEqual(150 * 1024, strlen($banner));

        Storage::disk('local')->assertExists($mutuelle->rules_pdf_path);
        $this->assertTrue(AuditLog::where('action', 'mutuelle.created')->exists()); // RM-33
    }

    public function test_un_responsable_peut_avoir_plusieurs_mutuelles_et_les_adresses_restent_uniques(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post('/mutuelles', ['name' => 'Les Battantes']);
        $this->actingAs($owner)->post('/mutuelles', ['name' => 'Les Battantes']);

        $this->assertSame(2, $owner->mutuelles()->count());
        $this->assertEqualsCanonicalizing(['les-battantes', 'les-battantes-2'], Mutuelle::pluck('slug')->all());
    }

    public function test_le_reglement_pdf_est_limite_a_2_mo(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/mutuelles', [
                'name' => 'Trop lourde',
                'rules_pdf' => UploadedFile::fake()->create('gros.pdf', 3000, 'application/pdf'),
            ])
            ->assertSessionHasErrors('rules_pdf');

        $this->assertDatabaseCount('mutuelles', 0);
    }

    public function test_seul_le_responsable_peut_modifier_ou_voir_la_gestion(): void
    {
        $mutuelle = Mutuelle::factory()->create();
        $intrus = User::factory()->create();

        $this->actingAs($intrus)->get("/mutuelles/{$mutuelle->id}")->assertForbidden();
        $this->actingAs($intrus)->get("/mutuelles/{$mutuelle->id}/modifier")->assertForbidden();
        $this->actingAs($intrus)->put("/mutuelles/{$mutuelle->id}", ['name' => 'Piratée'])->assertForbidden();
        $this->actingAs($intrus)->delete("/mutuelles/{$mutuelle->id}")->assertForbidden();

        $this->assertNotSame('Piratée', $mutuelle->fresh()->name);
    }

    public function test_modifier_garde_l_adresse_publique_et_journalise(): void
    {
        $mutuelle = Mutuelle::factory()->create(['name' => 'Ancien nom', 'slug' => 'ancien-nom']);

        $this->actingAs($mutuelle->owner)
            ->put("/mutuelles/{$mutuelle->id}", ['name' => 'Nouveau nom'])
            ->assertRedirect(route('mutuelles.show', $mutuelle));

        $mutuelle->refresh();
        $this->assertSame('Nouveau nom', $mutuelle->name);
        $this->assertSame('ancien-nom', $mutuelle->slug, 'le lien déjà partagé doit continuer à marcher');

        $log = AuditLog::where('action', 'mutuelle.updated')->firstOrFail();
        $this->assertSame('Ancien nom', $log->details['before']['name']);
    }

    public function test_suppression_refusee_tant_que_des_groupes_sont_rattaches(): void
    {
        $mutuelle = Mutuelle::factory()->create();
        Group::factory()->create(['mutuelle_id' => $mutuelle->id]);

        $this->actingAs($mutuelle->owner)
            ->delete("/mutuelles/{$mutuelle->id}")
            ->assertSessionHasErrors('mutuelle');

        $this->assertModelExists($mutuelle); // RM-33
    }

    public function test_suppression_possible_sans_groupe(): void
    {
        $mutuelle = Mutuelle::factory()->create();

        $this->actingAs($mutuelle->owner)
            ->delete("/mutuelles/{$mutuelle->id}")
            ->assertRedirect(route('dashboard'));

        $this->assertModelMissing($mutuelle);
        $this->assertTrue(AuditLog::where('action', 'mutuelle.deleted')->exists());
    }

    public function test_page_publique_sans_donnee_financiere_ni_nom_de_membre(): void
    {
        $owner = User::factory()->create(['name' => 'Maman Afi']);
        $mutuelle = Mutuelle::factory()->create(['owner_user_id' => $owner->id, 'slug' => 'les-battantes', 'name' => 'Les Battantes']);
        $group = Group::factory()->create(['mutuelle_id' => $mutuelle->id, 'name' => 'Tontine du marché', 'amount_fcfa' => 5000]);
        $this->joinGroup($owner, $group, Role::President);
        $this->joinGroup(User::factory()->create(['name' => 'Membre Secret']), $group);

        // Pas besoin d'être connecté : c'est le lien envoyé sur WhatsApp (RM-32).
        $this->get('/m/les-battantes')
            ->assertOk()
            ->assertSee('Les Battantes')
            ->assertSee('Maman Afi')            // nom du responsable
            ->assertSee('Tontine du marché')    // groupe et ses règles
            ->assertSee('5 000 FCFA')
            ->assertSee('Commission du responsable')
            ->assertDontSee('Membre Secret');   // aucun nom de membre
    }

    public function test_le_reglement_pdf_se_telecharge_depuis_la_page_publique(): void
    {
        $mutuelle = Mutuelle::factory()->create(['slug' => 'avec-pdf']);
        $this->actingAs($mutuelle->owner)->put("/mutuelles/{$mutuelle->id}", [
            'name' => $mutuelle->name,
            'rules_pdf' => UploadedFile::fake()->create('r.pdf', 100, 'application/pdf'),
        ]);
        auth()->logout();

        $this->get('/m/avec-pdf/reglement.pdf')
            ->assertOk()
            ->assertDownload('reglement-avec-pdf.pdf');
    }

    public function test_page_publique_inconnue(): void
    {
        $this->get('/m/n-existe-pas')->assertNotFound();
    }
}
