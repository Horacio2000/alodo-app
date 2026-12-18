<?php

namespace Tests\Feature\Auth;

use App\Mail\LoginCodeMail;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Sms\SmsSender;
use App\Services\WhatsApp\CloudWhatsAppSender;
use App\Services\WhatsApp\WhatsAppSender;
use App\Services\WhatsApp\WhatsAppUnavailable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

/** Lot 11 : code de connexion par WhatsApp ou par e-mail (avec lien magique), SMS en secours plafonné. */
class LoginChannelsTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsSender $sms;

    /** Faux WhatsApp : garde le dernier code envoyé en mémoire. */
    private object $whatsapp;

    protected function setUp(): void
    {
        parent::setUp();
        config(['alodo.login.channels' => ['whatsapp', 'email', 'sms']]);

        $this->sms = new FakeSmsSender;
        $this->app->instance(SmsSender::class, $this->sms);

        $this->whatsapp = new class implements WhatsAppSender
        {
            public array $sent = [];

            public bool $broken = false;

            public function sendLoginCode(string $phone, string $code): void
            {
                if ($this->broken) {
                    throw new WhatsAppUnavailable('panne');
                }
                $this->sent[] = compact('phone', 'code');
            }
        };
        $this->app->instance(WhatsAppSender::class, $this->whatsapp);

        Mail::fake();
    }

    public function test_whatsapp_est_le_canal_par_defaut_et_aucun_sms_ne_part(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('WhatsApp')->assertSee('value="whatsapp"', false);

        $this->post('/inscription', ['name' => 'Afi Dossou', 'phone' => '01 97 00 00 00'])
            ->assertRedirect(route('verify.show'))
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'sur WhatsApp'));

        $this->assertCount(1, $this->whatsapp->sent);
        $this->assertSame('+2290197000000', $this->whatsapp->sent[0]['phone']);
        $this->assertEmpty($this->sms->sent);

        $this->post(route('verify.store'), ['code' => $this->whatsapp->sent[0]['code']])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_inscription_par_e_mail_enregistre_l_adresse(): void
    {
        $this->post('/inscription', ['name' => 'Afi', 'phone' => '0197000000', 'email' => 'afi@example.com', 'channel' => 'email'])
            ->assertRedirect(route('verify.show'));

        $code = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code) {
            $code = $mail->code;

            // Pas encore de compte : pas de lien magique, seulement le code.
            return $mail->hasTo('afi@example.com') && $mail->link === null;
        });

        $this->post(route('verify.store'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertSame('afi@example.com', User::firstWhere('phone', '+2290197000000')->email);
    }

    public function test_l_e_mail_est_obligatoire_pour_recevoir_le_code_par_e_mail(): void
    {
        $this->from('/inscription')
            ->post('/inscription', ['name' => 'Afi', 'phone' => '0197000000', 'channel' => 'email'])
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_connexion_par_lien_magique_a_usage_unique(): void
    {
        $user = User::factory()->create(['phone' => '+2290197000000', 'email' => 'afi@example.com']);

        $this->post('/connexion', ['phone' => '0197000000', 'channel' => 'email'])->assertRedirect(route('verify.show'));

        $link = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$link) {
            $link = $mail->link;

            return true;
        });
        $this->assertNotNull($link);

        // Ouvrir le lien affiche un bouton, mais ne connecte pas encore (les robots des messageries ouvrent les liens).
        $page = $this->get($link)->assertOk()->assertSee('Me connecter');
        $this->assertGuest();

        preg_match('/name="otp" value="(\d+)"/', $page->getContent(), $otp);
        preg_match('/name="token" value="([^"]+)"/', $page->getContent(), $token);

        $this->post(route('login.link.consume'), ['otp' => $otp[1], 'token' => $token[1]])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        // Le lien ne marche qu'une fois.
        auth()->logout();
        $this->post(route('login.link.consume'), ['otp' => $otp[1], 'token' => $token[1]])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_un_lien_magique_modifie_est_refuse(): void
    {
        User::factory()->create(['phone' => '+2290197000000', 'email' => 'afi@example.com']);
        $this->post('/connexion', ['phone' => '0197000000', 'channel' => 'email']);

        $link = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$link) {
            $link = $mail->link;

            return true;
        });

        // Changer l'identifiant casse la signature : Laravel répond 403.
        $this->get(preg_replace('#/lien/\d+#', '/lien/999', $link))->assertForbidden();
    }

    public function test_connexion_par_e_mail_impossible_sans_adresse_enregistree(): void
    {
        User::factory()->create(['phone' => '+2290197000000', 'email' => null]);

        $this->from('/connexion')
            ->post('/connexion', ['phone' => '0197000000', 'channel' => 'email'])
            ->assertSessionHasErrors('channel');

        Mail::assertNothingSent();
    }

    public function test_si_whatsapp_echoue_on_propose_un_autre_moyen(): void
    {
        User::factory()->create(['phone' => '+2290197000000']);
        $this->whatsapp->broken = true;

        $this->from('/connexion')
            ->post('/connexion', ['phone' => '0197000000', 'channel' => 'whatsapp'])
            ->assertSessionHasErrors(['channel' => 'WhatsApp n\'a pas pu envoyer le code. Choisissez l\'e-mail ou réessayez dans un instant.']);
    }

    public function test_recevoir_le_code_autrement_depuis_la_page_du_code(): void
    {
        User::factory()->create(['phone' => '+2290197000000', 'email' => 'afi@example.com']);
        $this->post('/connexion', ['phone' => '0197000000', 'channel' => 'whatsapp']);

        $this->get(route('verify.show'))->assertOk()->assertSee('Recevoir le code autrement')->assertSee('E-mail');

        $this->post(route('verify.resend'), ['channel' => 'email'])->assertRedirect(route('verify.show'));
        Mail::assertSent(LoginCodeMail::class);
    }

    public function test_le_sms_de_secours_est_compte_et_plafonne(): void
    {
        config(['alodo.sms.platform_monthly_cap' => 1]);
        User::factory()->create(['phone' => '+2290197000000']);
        User::factory()->create(['phone' => '+2290197000001']);

        $this->post('/connexion', ['phone' => '0197000000', 'channel' => 'sms'])->assertRedirect(route('verify.show'));
        $this->assertCount(1, $this->sms->sent);
        $this->assertSame(1, SmsMessage::where('source', SmsMessage::SOURCE_PLATFORM)->count());

        // Plafond atteint : on refuse, avec un message qui oriente vers WhatsApp ou l'e-mail.
        $this->from('/connexion')
            ->post('/connexion', ['phone' => '0197000001', 'channel' => 'sms'])
            ->assertSessionHasErrors('channel');
        $this->assertCount(1, $this->sms->sent);
    }

    public function test_un_canal_desactive_est_refuse(): void
    {
        config(['alodo.login.channels' => ['email', 'sms']]);
        User::factory()->create(['phone' => '+2290197000000']);

        $this->get('/connexion')->assertDontSee('value="whatsapp"', false);
        $this->from('/connexion')
            ->post('/connexion', ['phone' => '0197000000', 'channel' => 'whatsapp'])
            ->assertSessionHasErrors('channel');
    }

    public function test_le_profil_permet_d_ajouter_son_e_mail(): void
    {
        $user = User::factory()->create(['email' => null]);

        $this->actingAs($user)->put(route('profile.update'), ['name' => $user->name, 'email' => 'kossi@example.com'])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('kossi@example.com', $user->fresh()->email);
    }

    public function test_l_api_whatsapp_de_meta_recoit_le_modele_d_authentification(): void
    {
        config(['services.whatsapp' => [
            'token' => 'jeton-test', 'phone_number_id' => '123456', 'graph_version' => 'v23.0',
            'template' => 'alodo_code_connexion', 'language' => 'fr',
        ]]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

        (new CloudWhatsAppSender)->sendLoginCode('+2290197000000', '123456');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://graph.facebook.com/v23.0/123456/messages'
                && $request->hasHeader('Authorization', 'Bearer jeton-test')
                && $request['to'] === '2290197000000'
                && $request['template']['name'] === 'alodo_code_connexion'
                && $request['template']['components'][0]['parameters'][0]['text'] === '123456';
        });
    }

    public function test_une_erreur_de_meta_devient_whatsapp_indisponible(): void
    {
        config(['services.whatsapp.token' => 'jeton-test', 'services.whatsapp.phone_number_id' => '123456']);
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid token']], 401)]);

        $this->expectException(WhatsAppUnavailable::class);
        (new CloudWhatsAppSender)->sendLoginCode('+2290197000000', '123456');
    }
}
