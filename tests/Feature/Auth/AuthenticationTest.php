<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

/** Inscription et connexion du responsable par numéro + code SMS (F-01, F-02). */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new FakeSmsSender;
        $this->app->instance(SmsSender::class, $this->sms);
        // Ce fichier teste le parcours SMS : on le met en premier (canal par défaut).
        // Les parcours WhatsApp et e-mail du lot 11 sont dans LoginChannelsTest.
        config(['alodo.login.channels' => ['sms', 'whatsapp', 'email']]);
    }

    public function test_les_pages_s_affichent(): void
    {
        $this->get('/inscription')->assertOk()->assertSee('Créer mon compte');
        $this->get('/connexion')->assertOk()->assertSee('Se connecter');
    }

    public function test_inscription_complete(): void
    {
        $this->post('/inscription', ['name' => 'Afi Dossou', 'phone' => '01 97 00 00 00'])
            ->assertRedirect(route('verify.show'));

        // Le compte n'existe pas tant que le code n'est pas saisi.
        $this->assertDatabaseCount('users', 0);

        $this->get(route('verify.show'))->assertOk()->assertSee('01 97 00 00 00');

        $this->post(route('verify.store'), ['code' => $this->sms->lastCode()])
            ->assertRedirect(route('dashboard'));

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

        $this->assertEmpty($this->sms->sent);
    }

    public function test_mauvais_code_refuse(): void
    {
        $this->post('/inscription', ['name' => 'Afi', 'phone' => '0197000000']);
        $wrong = $this->sms->lastCode() === '000000' ? '111111' : '000000';

        $this->from(route('verify.show'))
            ->post(route('verify.store'), ['code' => $wrong])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_connexion_d_un_compte_existant(): void
    {
        $user = User::factory()->create(['phone' => '+2290197000000']);

        $this->post('/connexion', ['phone' => '0197000000'])->assertRedirect(route('verify.show'));
        $this->post(route('verify.store'), ['code' => $this->sms->lastCode()])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_connexion_avec_numero_inconnu_renvoie_vers_l_inscription(): void
    {
        $this->post('/connexion', ['phone' => '0197000000'])->assertRedirect(route('register'));
        $this->assertEmpty($this->sms->sent, 'pas de SMS payé pour rien');
    }

    public function test_s_inscrire_avec_un_numero_deja_inscrit_connecte_sans_changer_le_nom(): void
    {
        $user = User::factory()->create(['phone' => '+2290197000000', 'name' => 'Afi Dossou']);

        $this->post('/inscription', ['name' => 'Quelqu\'un d\'autre', 'phone' => '0197000000']);
        $this->post(route('verify.store'), ['code' => $this->sms->lastCode()]);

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
