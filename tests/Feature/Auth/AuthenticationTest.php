<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeWhatsAppSender;
use Tests\TestCase;

/**
 * Inscription et connexion du responsable par numéro + code reçu sur WhatsApp (F-01, F-02).
 * La connexion par code PIN (lot 12) est testée dans PinTest.
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private FakeWhatsAppSender $whatsapp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->whatsapp = new FakeWhatsAppSender;
        $this->app->instance(WhatsAppSender::class, $this->whatsapp);
        config(['alodo.login.channels' => ['whatsapp', 'email']]);
    }

    public function test_les_pages_s_affichent(): void
    {
        $this->get('/inscription')->assertOk()->assertSee('Créer mon compte');
        $this->get('/connexion')->assertOk()->assertSee('Se connecter')->assertSee('Code PIN');
        $this->get('/connexion/code')->assertOk()->assertSee('Recevoir un code');
    }

    public function test_inscription_complete(): void
    {
        $this->post('/inscription', ['name' => 'Afi Dossou', 'phone' => '01 97 00 00 00'])
            ->assertRedirect(route('verify.show'));

        // Le compte n'existe pas tant que le code n'est pas saisi.
        $this->assertDatabaseCount('users', 0);

        $this->get(route('verify.show'))->assertOk()->assertSee('01 97 00 00 00');

        // Lot 12 : juste après l'inscription, on demande de choisir son code PIN.
        $this->post(route('verify.store'), ['code' => $this->whatsapp->lastCode()])
            ->assertRedirect(route('pin.edit'));

        $user = User::firstWhere('phone', '+2290197000000');
        $this->assertNotNull($user);
        $this->assertSame('Afi Dossou', $user->name);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_numero_invalide_refuse(): void
    {
        $this->from('/inscription')
            ->post('/inscription', ['name' => 'Afi', 'phone' => '97000000'])
            ->assertRedirect('/inscription')
            ->assertSessionHasErrors('phone');

        $this->assertEmpty($this->whatsapp->sent);
    }

    public function test_mauvais_code_refuse(): void
    {
        $this->post('/inscription', ['name' => 'Afi', 'phone' => '0197000000']);
        $wrong = $this->whatsapp->lastCode() === '000000' ? '111111' : '000000';

        $this->from(route('verify.show'))
            ->post(route('verify.store'), ['code' => $wrong])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_connexion_d_un_compte_existant(): void
    {
        $user = User::factory()->create(['phone' => '+2290197000000']);

        $this->post('/connexion/code', ['phone' => '0197000000'])->assertRedirect(route('verify.show'));
        $this->post(route('verify.store'), ['code' => $this->whatsapp->lastCode()])->assertRedirect(route('pin.edit'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_connexion_avec_numero_inconnu_ne_revele_rien_et_n_envoie_rien(): void
    {
        // F-1 : la même réponse que pour un numéro inscrit ; la page rappelle qu'on peut créer un compte.
        $this->post('/connexion/code', ['phone' => '0197000000'])
            ->assertRedirect(route('verify.show'))
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'créez un compte'));
        $this->assertEmpty($this->whatsapp->sent, 'pas de message envoyé pour rien');
    }

    public function test_s_inscrire_avec_un_numero_deja_inscrit_renvoie_vers_la_connexion_par_code(): void
    {
        // C-1 : l'inscription n'envoie plus de code pour un numéro déjà inscrit. On passe par
        // « Recevoir un code », qui écrit seulement au numéro ou à l'e-mail enregistrés du compte.
        $user = User::factory()->create(['phone' => '+2290197000000', 'name' => 'Afi Dossou']);

        $this->post('/inscription', ['name' => 'Quelqu\'un d\'autre', 'phone' => '0197000000'])
            ->assertRedirect(route('login.code'));
        $this->assertNull($this->whatsapp->lastCode());

        $this->post('/connexion/code', ['phone' => '0197000000']);
        $this->post(route('verify.store'), ['code' => $this->whatsapp->lastCode()]);

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Afi Dossou', $user->fresh()->name);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_la_verification_sans_numero_en_attente_renvoie_a_la_connexion(): void
    {
        $this->get(route('verify.show'))->assertRedirect(route('login'));
    }

    public function test_deconnexion(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/deconnexion')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_les_pages_privees_demandent_une_connexion(): void
    {
        $this->get('/tableau-de-bord')->assertRedirect(route('login'));
        $this->get('/profil')->assertRedirect(route('login'));
        $this->get('/mutuelles/nouvelle')->assertRedirect(route('login'));
    }
}
