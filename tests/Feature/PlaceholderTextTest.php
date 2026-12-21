<?php

namespace Tests\Feature;

use App\Support\Site;
use Tests\TestCase;

/**
 * QA-01 : le site public n'affiche plus aucun texte provisoire « [à remplir] ».
 *
 * Décision d'Horacio (21/12/2026) : on ouvre un premier pilote sans attendre toutes les informations
 * légales. Les informations qui manquent s'affichent « En cours » (composant x-site.en-cours,
 * classe CSS en-cours) ; les notes de rédaction entre crochets ont disparu.
 */
class PlaceholderTextTest extends TestCase
{
    /** @return array<string, string> page => adresse */
    private function publicPages(): array
    {
        $urls = [];
        foreach (array_keys(Site::PAGES) as $page) {
            $urls[$page] = $page === 'accueil' ? route('home') : route("site.{$page}");
            $urls["fon/{$page}"] = route("site.fon.{$page}");
        }

        return $urls;
    }

    public function test_aucun_texte_a_remplir_ni_crochet_sur_le_site_public(): void
    {
        foreach ($this->publicPages() as $page => $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('a-remplir', $html, $page);

            // Le texte visible, sans balises, scripts ni styles : aucun « [quelque chose] » à compléter.
            $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));
            $this->assertDoesNotMatchRegularExpression('/\[[^\]\n]{1,80}\]/u', html_entity_decode($text), $page);
        }
    }

    public function test_les_informations_qui_manquent_sont_affichees_en_cours(): void
    {
        $this->get(route('site.mentions-legales'))->assertOk()->assertSee('En cours')->assertSee('class="en-cours"', false);
    }
}
