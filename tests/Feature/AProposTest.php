<?php

namespace Tests\Feature;

use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Page À propos : l'histoire d'Alodo, racontée et validée par Horacio. */
class AProposTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_raconte_l_histoire_et_appelle_a_l_action(): void
    {
        $this->get('/a-propos')->assertOk()
            ->assertSee('Lokossa')
            ->assertSee('Cotonou')
            ->assertSee('Mutuelle')
            ->assertSee('Horacio Sossou')
            ->assertSee('Créer mon groupe gratuitement')
            // Choix d'Horacio : pas de photo.
            ->assertDontSee('<img', false);
    }

    public function test_le_pied_de_page_mene_a_la_page_a_propos(): void
    {
        $html = $this->get(Site::url('accueil', 'fr'))->getContent();
        $this->assertStringContainsString('href="'.Site::url('a-propos', 'fr').'"', $html);
        $this->assertDoesNotMatchRegularExpression('/À propos <span class="text-xs">\(bientôt\)/', $html);
    }
}
