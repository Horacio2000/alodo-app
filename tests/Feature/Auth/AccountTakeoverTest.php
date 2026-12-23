<?php

namespace Tests\Feature\Auth;

use App\Enums\LoginChannel;
use App\Mail\LoginCodeMail;
use App\Models\Group;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakeWhatsAppSender;
use Tests\TestCase;

/**
 * Revue de sécurité, faille C-1 : s'inscrire avec le numéro de quelqu'un d'autre et SA PROPRE adresse
 * e-mail ne doit jamais donner accès au compte de cette personne, ni « réserver » son numéro.
 */
class AccountTakeoverTest extends TestCase
{
    use RefreshDatabase;

    private FakeWhatsAppSender $whatsapp;

    protected function setUp(): void
    {
        parent::setUp();
        config(['alodo.login.channels' => ['whatsapp', 'email']]);
        $this->whatsapp = new FakeWhatsAppSender;
        $this->app->instance(WhatsAppSender::class, $this->whatsapp);
        Mail::fake();
    }

    public function test_s_inscrire_avec_le_numero_d_un_compte_existant_n_envoie_aucun_code_a_l_adresse_tapee(): void
    {
        User::factory()->create(['phone' => '+2290197000000', 'email' => null]);

        $this->post('/inscription', ['name' => 'Pirate', 'phone' => '0197000000', 'email' => 'pirate@example.com', 'channel' => 'email'])
            ->assertRedirect(route('login.code'))
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'déjà un compte'));

        Mail::assertNothingSent();
        $this->assertNull(session('otp'));
        $this->assertGuest();
    }

    public function test_un_code_d_inscription_ne_connecte_jamais_a_un_compte_existant(): void
    {
        // Le compte apparaît pendant l'inscription (ou la session a été fabriquée) : on ne s'y connecte pas.
        $victim = User::factory()->create(['phone' => '+2290197000000', 'email' => null]);
        $code = app(OtpService::class)->send('+2290197000000', LoginChannel::Email, 'pirate@example.com');

        $this->withSession(['otp' => ['phone' => '+2290197000000', 'name' => 'Pirate', 'email' => 'pirate@example.com', 'channel' => 'email', 'register' => true]])
            ->post(route('verify.store'), ['code' => $code])
            ->assertRedirect(route('login.code'));

        $this->assertGuest();
        $this->assertNull($victim->fresh()->email);
    }

    public function test_une_inscription_par_e_mail_ne_marque_pas_le_numero_comme_verifie(): void
    {
        $this->post('/inscription', ['name' => 'Afi', 'phone' => '0197000000', 'email' => 'afi@example.com', 'channel' => 'email']);
        $code = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $m) use (&$code) {
            $code = $m->code;

            return true;
        });
        $this->post(route('verify.store'), ['code' => $code]);

        $this->assertAuthenticated();
        $this->assertNull(User::firstWhere('phone', '+2290197000000')->phone_verified_at);
    }

    public function test_une_inscription_par_whatsapp_verifie_le_numero(): void
    {
        $this->post('/inscription', ['name' => 'Afi', 'phone' => '0197000000', 'channel' => 'whatsapp']);
        $this->post(route('verify.store'), ['code' => $this->whatsapp->lastCode()]);

        $this->assertNotNull(User::firstWhere('phone', '+2290197000000')->phone_verified_at);
    }

    public function test_le_tresorier_est_prevenu_quand_le_numero_a_deja_un_compte_a_un_autre_nom(): void
    {
        $president = User::factory()->create();
        $group = Group::factory()->create();
        $group->memberships()->create(['user_id' => $president->id, 'role' => 'president', 'shares' => 1]);
        User::factory()->create(['phone' => '+2290197000000', 'name' => 'Inconnu']);

        $this->actingAs($president)
            ->post(route('members.store', $group), ['name' => 'Kossi Agbo', 'phone' => '0197000000', 'shares' => 1])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'déjà un compte Alodo au nom de « Inconnu »'));
    }
}
