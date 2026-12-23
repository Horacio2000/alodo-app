<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Mutuelle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SEO étape 3 : la page publique d'une Mutuelle n'apparaît sur Google que si son créateur le choisit.
 * Privée par défaut : le lien marche toujours, mais la page porte « noindex » et reste hors du sitemap.
 */
class MutuelleVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_mutuelle_est_privee_par_defaut(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/mutuelles', ['name' => 'Les Battantes'])->assertRedirect();

        $mutuelle = Mutuelle::firstOrFail();
        $this->assertFalse($mutuelle->is_public);

        // Le lien partagé sur WhatsApp marche toujours…
        $this->get(route('mutuelles.public', $mutuelle))->assertOk()
            // … mais Google ne l'affiche pas.
            ->assertSee('<meta name="robots" content="noindex">', false);
        $this->get(route('site.sitemap'))->assertDontSee(route('mutuelles.public', $mutuelle), false);
    }

    public function test_le_createur_peut_rendre_sa_page_publique(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/mutuelles', ['name' => 'Les Battantes', 'is_public' => '1']);
        $mutuelle = Mutuelle::firstOrFail();

        $this->assertTrue($mutuelle->is_public);
        $page = $this->get(route('mutuelles.public', $mutuelle))->assertOk();
        $page->assertDontSee('content="noindex"', false)
            ->assertSee('<link rel="canonical" href="'.route('mutuelles.public', $mutuelle).'">', false)
            ->assertSee('<meta property="og:image"', false)
            ->assertSee('Créer mon groupe gratuitement');
        $this->get(route('site.sitemap'))->assertSee(route('mutuelles.public', $mutuelle), false);
    }

    public function test_le_changement_est_inscrit_au_journal_et_se_defait(): void
    {
        $owner = User::factory()->create();
        $mutuelle = Mutuelle::factory()->for($owner, 'owner')->create(['is_public' => true]);

        // Décocher la case : le formulaire n'envoie rien pour une case décochée, la page redevient privée.
        $this->actingAs($owner)->put(route('mutuelles.update', $mutuelle), ['name' => $mutuelle->name])->assertRedirect();

        $this->assertFalse($mutuelle->fresh()->is_public);
        $log = AuditLog::where('action', 'mutuelle.updated')->latest('id')->firstOrFail();
        $this->assertContains('is_public', $log->details['changed']);
    }

    public function test_seul_le_createur_peut_changer_la_visibilite(): void
    {
        $mutuelle = Mutuelle::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('mutuelles.update', $mutuelle), ['name' => $mutuelle->name, 'is_public' => '1'])
            ->assertForbidden();
        $this->assertFalse($mutuelle->fresh()->is_public);
    }

    public function test_le_formulaire_explique_ce_que_la_case_rend_public(): void
    {
        $this->actingAs(User::factory()->create())->get(route('mutuelles.create'))
            ->assertOk()
            ->assertSee('Afficher la page de ma Mutuelle sur Google')
            ->assertSee('Les montants collectés et les noms des membres ne sont jamais affichés.');
    }
}
