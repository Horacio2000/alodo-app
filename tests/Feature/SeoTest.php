<?php

namespace Tests\Feature;

use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO, étape 3 (docs/seo.md) : ce que les moteurs de recherche et les visiteurs lisent. */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    /** Le texte visible de toutes les pages publiques en français. */
    private function allFrenchText(): string
    {
        return collect(array_keys(Site::PAGES))
            ->map(fn (string $page) => strip_tags($this->get(Site::url($page, 'fr'))->getContent()))
            ->implode("\n");
    }

    public function test_la_page_tarifs_ne_presente_que_les_deux_offres_que_l_application_applique(): void
    {
        $this->get(Site::url('tarifs', 'fr'))
            ->assertOk()
            ->assertSee("Jusqu'à 15 membres actifs")
            ->assertSee('2 000 FCFA')
            ->assertDontSee('5 000 FCFA')
            ->assertDontSee('16 à 60 membres')
            ->assertDontSee("l'offre Tontine");
    }

    public function test_aucune_promesse_sur_le_site(): void
    {
        $text = $this->allFrenchText();

        foreach (['Promis', 'promettons', 'pour toujours', 'sans dispute', 'toujours justes', 'meilleur prix', 'Construit avec des trésoriers'] as $promise) {
            $this->assertStringNotContainsStringIgnoringCase($promise, $text, "« {$promise} » est une promesse : on décrit un fait à la place (docs/seo.md § 2.5).");
        }
    }
}
