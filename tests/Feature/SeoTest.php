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

    /** Lit une balise de la page : title, meta, link… */
    private function tags(string $html): array
    {
        preg_match('/<title>(.*?)<\/title>/s', $html, $title);
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $description);
        preg_match_all('/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)"/', $html, $alternates, PREG_SET_ORDER);

        return [
            'title' => html_entity_decode($title[1] ?? '', ENT_QUOTES),
            'description' => html_entity_decode($description[1] ?? '', ENT_QUOTES),
            'noindex' => str_contains($html, '<meta name="robots" content="noindex'),
            'hreflang' => collect($alternates)->mapWithKeys(fn ($m) => [$m[1] => $m[2]])->all(),
            'h1' => preg_match_all('/<h1[\s>]/', $html),
        ];
    }

    public function test_chaque_page_francaise_a_un_title_et_une_description_aux_bonnes_longueurs(): void
    {
        $titles = [];
        foreach (array_keys(Site::PAGES) as $page) {
            $head = $this->tags($this->get(Site::url($page, 'fr'))->getContent());

            $this->assertLessThanOrEqual(60, mb_strlen($head['title']), "{$page} : title trop long");
            $this->assertStringEndsWith('Alodo', $head['title'], "{$page} : la marque à la fin");
            $this->assertGreaterThanOrEqual(70, mb_strlen($head['description']), "{$page} : description trop courte");
            $this->assertLessThanOrEqual(155, mb_strlen($head['description']), "{$page} : description trop longue");
            $this->assertSame(1, $head['h1'], "{$page} : un seul H1");
            $titles[] = $head['title'];
        }
        $this->assertSame(count($titles), count(array_unique($titles)), 'deux pages ont le même title');
    }

    public function test_les_pages_fon_pas_encore_traduites_restent_hors_de_google(): void
    {
        $fon = $this->tags($this->get(Site::url('tarifs', 'fon'))->getContent());
        $this->assertTrue($fon['noindex'], 'page fon encore en français : noindex');

        $fr = $this->tags($this->get(Site::url('tarifs', 'fr'))->getContent());
        $this->assertFalse($fr['noindex']);
        // Pas de hreflang fon tant que la page n'est pas traduite ; x-default = la page française.
        $this->assertSame(['fr' => Site::url('tarifs', 'fr'), 'x-default' => Site::url('tarifs', 'fr')], $fr['hreflang']);
        $this->assertStringContainsString('<meta property="og:locale" content="fr_BJ">', $this->get(Site::url('tarifs', 'fr'))->getContent());
    }

    public function test_les_pages_sans_interet_pour_google_ont_noindex(): void
    {
        foreach (['/inscription', '/connexion', '/connexion/code', '/hors-ligne', Site::url('rejoindre', 'fr')] as $url) {
            $this->assertTrue($this->tags($this->get($url)->getContent())['noindex'], "{$url} : noindex attendu");
        }
    }

    public function test_le_sitemap_ne_liste_que_des_pages_indexables(): void
    {
        $sitemap = $this->get(route('site.sitemap'))->assertOk()->getContent();
        preg_match_all('/<loc>([^<]+)<\/loc>/', $sitemap, $locs);

        $this->assertContains(Site::url('tarifs', 'fr'), $locs[1]);
        $this->assertNotContains(Site::url('tarifs', 'fon'), $locs[1], 'pas de page fon non traduite');
        $this->assertNotContains(Site::url('rejoindre', 'fr'), $locs[1]);
        $this->assertStringContainsString('<lastmod>', $sitemap);
        foreach ($locs[1] as $loc) {
            $this->assertFalse($this->tags($this->get($loc)->getContent())['noindex'], "{$loc} est dans le sitemap mais en noindex");
        }

        $robots = $this->get(route('site.robots'))->getContent();
        $this->assertStringContainsString('Disallow: /profil', $robots);
        $this->assertStringContainsString('Disallow: /notifications', $robots);
    }

    public function test_les_titres_decrivent_la_page(): void
    {
        $rejoindre = $this->get(Site::url('rejoindre', 'fr'))->getContent();
        $this->assertMatchesRegularExpression('/<h1[^>]*>.*Votre trésorier vous invite.*votre groupe sur Alodo\..*<\/h1>/s', $rejoindre);

        foreach (array_keys(Site::PAGES) as $page) {
            // Le bandeau rouge de fin de page n'est pas un titre de section : il ne doit pas être un H2.
            $this->assertDoesNotMatchRegularExpression('/<h2[^>]*>\s*On cotise, on s\'entraide/', $this->get(Site::url($page, 'fr'))->getContent(), $page);
        }
        $this->get(Site::url('tontine-rotative', 'fr'))->assertSee('Vos questions sur la tontine rotative');
        $this->get(Site::url('tarifs', 'fr'))->assertSee('<h2 class="sr-only">Les offres</h2>', false);
        $this->get(Site::url('accueil', 'fr'))->assertSee("L'application qui tient les comptes de votre tontine", false);
    }

    public function test_le_maillage_interne_relie_les_pages_entre_elles(): void
    {
        // Liens dans le contenu (hors en-tête et pied de page) : chaque page renvoie vers les pages proches.
        $expected = [
            'accueil' => ['tontine-rotative', 'securite', 'tarifs', 'faq'],
            'tarifs' => ['faq', 'securite', 'tontine-rotative'],
            'securite' => ['confidentialite', 'faq', 'tarifs'],
            'faq' => ['securite', 'tarifs', 'tontine-rotative'],
            'contact' => ['faq'],
            'tontine-rotative' => ['tarifs', 'faq'],
        ];

        foreach ($expected as $page => $targets) {
            $html = $this->get(Site::url($page, 'fr'))->getContent();
            $main = preg_replace('/<header.*?<\/header>|<footer.*?<\/footer>/s', '', $html);
            foreach ($targets as $target) {
                $this->assertTrue(str_contains($main, 'href="'.Site::url($target, 'fr').'"'), "{$page} doit renvoyer vers {$target}");
            }
        }
    }

    /** Les blocs de données structurées (JSON-LD) de la page, décodés. */
    private function jsonLd(string $html): array
    {
        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $blocks);

        return collect($blocks[1])->map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR))->keyBy('@type')->all();
    }

    public function test_l_accueil_decrit_alodo_aux_moteurs_de_recherche(): void
    {
        config(['alodo.site.whatsapp' => '22900000000']);
        $blocks = $this->jsonLd($this->get(Site::url('accueil', 'fr'))->getContent());

        $this->assertSame('Alodo', $blocks['Organization']['name']);
        $this->assertSame(url('/'), $blocks['Organization']['url']);
        $this->assertSame('SoftwareApplication', $blocks['SoftwareApplication']['@type']);
        $this->assertSame('0', $blocks['SoftwareApplication']['offers']['price']);
        $this->assertSame('XOF', $blocks['SoftwareApplication']['offers']['priceCurrency']);
        // Pas de fausse note ni de faux avis (règle des textes).
        $this->assertArrayNotHasKey('aggregateRating', $blocks['SoftwareApplication']);
    }

    public function test_la_faq_est_lisible_par_les_moteurs_de_recherche(): void
    {
        $html = $this->get(Site::url('faq', 'fr'))->getContent();
        $faq = $this->jsonLd($html)['FAQPage'];

        $questions = collect($faq['mainEntity']);
        $this->assertGreaterThanOrEqual(15, $questions->count());
        $money = $questions->firstWhere('name', "Où va l'argent des cotisations ?");
        $this->assertSame('Question', $money['@type']);
        // La réponse est du texte simple : les liens HTML de la page sont retirés.
        $this->assertStringStartsWith('Dans la caisse ou sur le compte du groupe.', $money['acceptedAnswer']['text']);
        $this->assertStringNotContainsString('<a', $money['acceptedAnswer']['text']);
        // Chaque question du bloc est bien visible sur la page (exigence de Google).
        $questions->each(fn ($q) => $this->assertStringContainsString(e($q['name']), $html));

        // Les autres pages n'ont pas ce bloc.
        $this->assertArrayNotHasKey('FAQPage', $this->jsonLd($this->get(Site::url('tarifs', 'fr'))->getContent()));
    }

    public function test_chaque_carte_type_de_groupe_mene_a_sa_page(): void
    {
        $home = $this->get(Site::url('accueil', 'fr'))->getContent();
        // Chaque carte est un lien : <a href="…" class="site-carte …"> … <h3>Titre</h3> …
        preg_match_all('/<a href="([^"]+)" class="site-carte[^"]*">.*?<h3[^>]*>([^<]+)<\/h3>/s', $home, $cards, PREG_SET_ORDER);
        $links = collect($cards)->mapWithKeys(fn ($m) => [html_entity_decode(trim($m[2]), ENT_QUOTES) => $m[1]]);

        $this->assertSame(Site::url('tontine-rotative', 'fr'), $links['Tontine rotative']);
        $this->assertSame(Site::url('tontine-epargne', 'fr'), $links["Tontine d'épargne"]);
        $this->assertSame(Site::url('association', 'fr'), $links['Association']);
    }

    public function test_les_pages_epargne_et_association_decrivent_ce_que_fait_l_application(): void
    {
        $this->get('/tontine-epargne')->assertOk()
            ->assertSee("Tontine d'épargne", false)
            ->assertSee('total épargné')
            ->assertSee('href="'.Site::url('tarifs', 'fr').'"', false);

        $this->get('/association-caisse-sociale')->assertOk()
            ->assertSee('Caisse sociale')
            ->assertSee('Décès')
            ->assertSee('href="'.Site::url('securite', 'fr').'"', false);

        // En fon : la page existe, mais reste hors de Google tant qu'elle n'est pas traduite.
        $this->get('/fon/tontine-epargne')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
    }
}
