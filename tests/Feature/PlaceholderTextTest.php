<?php

namespace Tests\Feature;

use App\Support\Site;
use Tests\TestCase;

/**
 * QA-01 : avant la mise en ligne, plus AUCUN texte « à remplir » (classe CSS a-remplir) sur le site
 * public : adresse, numéro IFU, RCCM, responsable de publication, hébergeur, numéro WhatsApp…
 *
 * Tant que ces informations légales manquent, le test est marqué « incomplet » (un I jaune dans
 * php artisan test) et donne la liste des pages à compléter, sans bloquer la CI.
 * Pour la mise en ligne, on le rend bloquant :  ALODO_LAUNCH_CHECK=1 php artisan test --filter=PlaceholderText
 */
class PlaceholderTextTest extends TestCase
{
    public function test_aucun_texte_a_remplir_sur_le_site_public(): void
    {
        $pages = [];
        foreach (array_keys(Site::PAGES) as $page) {
            $url = $page === 'accueil' ? route('home') : route("site.{$page}");
            $count = substr_count($this->get($url)->assertOk()->getContent(), 'a-remplir');
            if ($count > 0) {
                $pages[] = "{$url} ({$count})";
            }
        }

        if ($pages !== [] && ! getenv('ALODO_LAUNCH_CHECK')) {
            $this->markTestIncomplete('QA-01, informations légales à compléter : '.implode(', ', $pages));
        }

        $this->assertSame([], $pages, 'Textes « à remplir » encore présents');
    }
}
