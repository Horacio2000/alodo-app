<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/** Site vitrine (lot 10) : pages publiques, version fon, formulaire de contact, messages côté admin. */
class SiteVitrineTest extends TestCase
{
    use RefreshDatabase;

    /** Chaque page répond et montre son texte clé (tiré des maquettes Figma). */
    public function test_toutes_les_pages_du_site_repondent(): void
    {
        $pages = [
            '/' => 'Votre tontine, sans cahier ni calculs.',
            '/tarifs' => 'Abonnement',
            '/securite' => 'Sécurité',
            '/faq' => 'Le responsable peut-il prendre une commission ?',
            '/a-propos' => 'Alodo est né autour d',
            '/guides' => 'Gérer votre tontine, pas à pas.',
            '/contact' => 'Ou laissez-nous un message',
            '/tontine-rotative' => '60 000 F',
            '/tontine-epargne' => 'total épargné',
            '/association-caisse-sociale' => 'Motifs de sortie',
            '/rejoindre' => 'Rejoindre',
            '/mentions-legales' => 'Mentions légales',
            '/confidentialite' => 'Confidentialité',
            '/cgu' => 'Conditions générales',
        ];

        foreach ($pages as $url => $texte) {
            $this->get($url)->assertOk()->assertSee($texte, false);
        }
    }

    public function test_la_page_d_accueil_mene_vers_inscription_et_connexion(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('register'), false)
            ->assertSee(route('login'), false)
            ->assertSee('Créer mon groupe gratuitement');
    }

    public function test_la_page_tontine_rotative_a_ses_illustrations(): void
    {
        $page = $this->get('/tontine-rotative')->assertOk();
        // Plus d'emplacement « Photo à réaliser » : deux vraies illustrations, décrites pour les lecteurs d'écran.
        $page->assertDontSee('Photo à réaliser')
            ->assertSee('site/images/rotative-marche-960.webp', false)
            ->assertSee('site/images/rotative-afi-440.webp', false)
            ->assertSee('alt="Illustration : au marché, une vendeuse reçoit son tour de tontine', false)
            // L'image du haut de page se voit tout de suite : chargée en priorité, pas en différé.
            ->assertSee('fetchpriority="high"', false);

        foreach (['rotative-marche-480', 'rotative-marche-960', 'rotative-afi-220', 'rotative-afi-440'] as $nom) {
            $fichier = public_path("site/images/$nom.webp");
            $this->assertFileExists($fichier);
            $this->assertLessThan(200 * 1024, filesize($fichier));
        }
    }

    public function test_l_image_des_avantages_est_presente_et_legere(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('site/images/avantages-groupe-840.webp', false)
            ->assertSee('loading="lazy"', false);

        foreach ([420, 840] as $largeur) {
            $fichier = public_path("site/images/avantages-groupe-$largeur.webp");
            $this->assertFileExists($fichier);
            // Le site vise moins de 500 Ko par page : l'image doit rester petite.
            $this->assertLessThan(200 * 1024, filesize($fichier));
        }
    }

    public function test_les_pages_fon_existent_et_annoncent_la_traduction(): void
    {
        $this->get('/fon')->assertOk()
            ->assertSee('La version en fon arrive bientôt')
            ->assertSee('<html lang="fon"', false);
        $this->get('/fon/tarifs')->assertOk()->assertSee('La version en fon arrive bientôt');

        // La version française n'affiche pas ce bandeau et déclare les deux langues aux moteurs de recherche.
        $this->get('/tarifs')->assertOk()
            ->assertDontSee('La version en fon arrive bientôt')
            ->assertSee('hreflang="fon"', false);
    }

    public function test_le_bouton_whatsapp_ouvre_la_conversation_avec_le_message_prerempli(): void
    {
        config(['alodo.site.whatsapp' => '22990000000']);

        $this->assertSame(
            'https://wa.me/22990000000?text='.rawurlencode("Bonjour Alodo, je gère une tontine et j'ai une question."),
            Site::whatsapp(),
        );
        $this->get('/')->assertSee('https://wa.me/22990000000?text=', false);
    }

    public function test_le_compteur_de_places_fondateur_n_apparait_que_s_il_est_reel(): void
    {
        config(['alodo.site.founder_places_left' => null]);
        $this->get('/tarifs')->assertOk()->assertDontSee('places sur 30');

        config(['alodo.site.founder_places_left' => 12]);
        $this->get('/tarifs')->assertOk()->assertSee('Il reste 12 places sur 30');
    }

    public function test_le_formulaire_de_contact_enregistre_le_message(): void
    {
        $this->post(route('site.contact.store'), [
            'name' => 'Afi Houngbo',
            'phone' => '01 97 00 00 01',
            'group_size' => '16-60',
            'message' => 'Je gère une tontine de 20 personnes au marché.',
        ])->assertRedirect(Site::url('contact').'#formulaire')->assertSessionHas('contact_sent');

        $message = ContactMessage::sole();
        $this->assertSame('Afi Houngbo', $message->name);
        $this->assertSame('fr', $message->locale);
        $this->assertNull($message->handled_at);
        $this->assertStringStartsWith('+229', $message->phone);
    }

    public function test_le_formulaire_refuse_un_numero_invalide_et_les_champs_manquants(): void
    {
        $this->from('/contact')->post(route('site.contact.store'), [
            'name' => '',
            'phone' => '01 97 00 00 01',
            'group_size' => 'beaucoup',
            'message' => '',
        ])->assertSessionHasErrors(['name', 'group_size', 'message']);

        // Un numéro qui n'est pas béninois est refusé avec un message clair.
        $this->from('/contact')->post(route('site.contact.store'), [
            'name' => 'Afi',
            'phone' => '12',
            'group_size' => '16-60',
            'message' => 'Bonjour',
        ])->assertSessionHasErrors('phone');

        $this->assertSame(0, ContactMessage::count());
    }

    /** Le champ caché « site_web » piège les robots : s'il est rempli, on n'enregistre rien, sans le dire. */
    public function test_un_robot_qui_remplit_le_champ_piege_est_ignore(): void
    {
        $this->post(route('site.contact.store'), [
            'name' => 'Robot',
            'phone' => '01 97 00 00 01',
            'group_size' => '16-60',
            'message' => 'Spam',
            'site_web' => 'http://spam.example',
        ])->assertRedirect();

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_un_message_envoye_depuis_la_version_fon_garde_sa_langue(): void
    {
        $this->post(route('site.fon.contact.store'), [
            'name' => 'Kossi',
            'phone' => '01 97 00 00 02',
            'group_size' => 'moins-15',
            'message' => 'Bonjour',
        ])->assertRedirect(Site::url('contact', 'fon').'#formulaire');

        $this->assertSame('fon', ContactMessage::sole()->locale);
    }

    public function test_seul_l_admin_lit_les_messages_et_peut_les_marquer_traites(): void
    {
        $message = ContactMessage::create([
            'name' => 'Afi Houngbo', 'phone' => '+2290197000001', 'group_size' => '16-60',
            'message' => 'Une question sur les pénalités', 'locale' => 'fr',
        ]);

        $this->get(route('admin.messages'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.messages'))->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get(route('admin.messages'))
            ->assertOk()
            ->assertSee('Afi Houngbo')
            ->assertSee('Une question sur les pénalités');

        $this->actingAs($admin)->post(route('admin.messages.handled', $message))->assertRedirect();
        $this->assertNotNull($message->fresh()->handled_at);
    }

    public function test_le_plan_du_site_liste_les_pages_publiques(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee(url('/tarifs'), false)
            ->assertDontSee(url('/rejoindre'), false);
    }

    public function test_une_icone_au_nom_suspect_est_refusee(): void
    {
        $this->assertStringContainsString('<svg', Site::icon('check', 'size-5'));

        $this->expectException(InvalidArgumentException::class);
        Site::icon('../../.env');
    }

    public function test_le_pied_de_page_affiche_le_copyright(): void
    {
        $this->get('/')->assertOk()->assertSee('© '.now()->year.' Alodo. Tous droits réservés.');
    }

    public function test_plus_aucun_nom_de_startup_a_remplir(): void
    {
        foreach (['/', '/mentions-legales'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('[nom de la startup]');
        }
    }
}
