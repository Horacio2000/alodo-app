<?php

namespace Tests\Feature;

use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Page Guides : des guides pas à pas, écrits avec les vrais boutons de l'application. */
class GuidesTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_guides_presente_six_guides_pas_a_pas(): void
    {
        $html = $this->get('/guides')->assertOk()->getContent();

        foreach (['creer-son-groupe', 'ajouter-les-membres', 'noter-une-cotisation', 'ordre-des-tours', 'caisse-sociale', 'sans-connexion'] as $id) {
            // Chaque guide a son ancre (lien direct depuis WhatsApp) et apparaît dans le sommaire.
            $this->assertStringContainsString('id="'.$id.'"', $html);
            $this->assertStringContainsString('href="#'.$id.'"', $html);
        }
        $this->assertSame(6, preg_match_all('/<ol class="guide-etapes/', $html));
    }

    public function test_les_guides_reprennent_les_vrais_boutons_de_l_application(): void
    {
        // Si un bouton est renommé dans l'application, ce test rappelle de mettre le guide à jour.
        $this->get('/guides')
            ->assertSee('Recevoir mon code')
            ->assertSee('Créer le groupe')
            ->assertSee('+ Membre')
            ->assertSee('Envoyer sur WhatsApp')
            ->assertSee('Enregistrer une cotisation')
            ->assertSee('Envoyer le reçu sur WhatsApp')
            ->assertSee('Tirer au sort')
            ->assertSee('Activer la caisse sociale')
            ->assertSee('Enregistrer la sortie')
            ->assertSee("Garder pour l'envoi");

        foreach ([
            'auth/register' => 'Recevoir mon code',
            'groups/create' => 'Créer le groupe',
            'groups/show' => '+ Membre',
            'members/show' => 'Envoyer sur WhatsApp',
            'contributions/create' => 'Enregistrer une cotisation',
            'contributions/receipt' => 'Envoyer le reçu sur WhatsApp',
            'turns/edit' => 'Tirer au sort',
            'groups/rules' => 'Activer la caisse sociale',
            'social-fund/show' => 'Enregistrer la sortie',
            'offline' => "Garder pour l'envoi",
        ] as $view => $label) {
            $this->assertStringContainsString($label, file_get_contents(resource_path("views/{$view}.blade.php")), "Le bouton « {$label} » n'existe plus dans {$view}");
        }
    }

    public function test_le_pied_de_page_mene_aux_guides(): void
    {
        $html = $this->get(Site::url('accueil', 'fr'))->getContent();
        $this->assertStringContainsString('href="'.Site::url('guides', 'fr').'"', $html);
        $this->assertDoesNotMatchRegularExpression('/Guides <span class="text-xs">\(bientôt\)/', $html);
    }
}
