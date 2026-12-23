<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\Auth\OtpResult;
use App\Services\Auth\OtpService;
use App\Services\Auth\PinService;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakeWhatsAppSender;
use Tests\TestCase;

/** Revue de sécurité, points faibles F-1 à F-6 : un test par correction. */
class SecurityHardeningTest extends TestCase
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

    /** Ce que voit un visiteur après « Recevoir un code » : message de la page suivante + erreurs. */
    private function answerFor(string $phone, string $channel): string
    {
        $response = $this->post('/connexion/code', ['phone' => $phone, 'channel' => $channel]);
        $page = $this->followRedirects($response)->getContent();
        session()->flush();

        // On retire le numéro lui-même, qui change d'un essai à l'autre.
        return preg_replace('/\+229[\d ]+|01 ?97[\d ]+/', '#', strip_tags($page));
    }

    public function test_f1_recevoir_un_code_ne_revele_pas_si_le_numero_est_inscrit(): void
    {
        User::factory()->create(['phone' => '+2290197000001', 'email' => 'afi@example.com']);
        User::factory()->create(['phone' => '+2290197000002', 'email' => null]);

        // Compte avec e-mail, compte sans e-mail, numéro inconnu : la même réponse.
        $withEmail = $this->answerFor('0197000001', 'email');
        $this->assertSame($withEmail, $this->answerFor('0197000002', 'email'));
        $this->assertSame($withEmail, $this->answerFor('0197000003', 'email'));
        $this->assertStringNotContainsString('afi@example.com', $withEmail, 'l\'adresse e-mail du compte ne s\'affiche pas');

        // Par WhatsApp aussi.
        $this->assertSame($this->answerFor('0197000001', 'whatsapp'), $this->answerFor('0197000003', 'whatsapp'));
        // Et on n'envoie rien à un numéro qui n'a pas de compte.
        $this->assertCount(1, $this->whatsapp->sent);
    }

    public function test_f1_le_message_d_erreur_du_pin_ne_compte_pas_les_essais(): void
    {
        User::factory()->create(['phone' => '+2290197000001']);
        app(PinService::class)->set(User::first(), '135790');

        // Numéro inscrit avec un mauvais PIN, ou numéro inconnu : exactement la même phrase.
        foreach (['0197000001', '0197000009'] as $phone) {
            $this->from('/connexion')->post('/connexion', ['phone' => $phone, 'pin' => '246802'])
                ->assertSessionHasErrors(['pin' => 'Numéro ou code PIN incorrect.']);
        }
        $this->get('/connexion')->assertSee('Après 5 erreurs, le code PIN est bloqué 15 minutes.');
    }

    public function test_f2_une_image_aux_dimensions_enormes_est_refusee_avant_d_etre_decodee(): void
    {
        $user = User::factory()->create();

        // Un fichier léger peut annoncer une image géante : la décoder saturerait la mémoire du serveur.
        $this->actingAs($user)->from(route('profile.edit'))
            ->put(route('profile.update'), ['name' => $user->name, 'photo' => UploadedFile::fake()->image('geante.png', 4500, 10)])
            ->assertSessionHasErrors(['photo' => "L'image photo est trop grande : 4 000 pixels de côté au maximum."]);

        $this->actingAs($user)->from(route('profile.edit'))
            ->put(route('profile.update'), ['name' => $user->name, 'photo' => UploadedFile::fake()->image('normale.png', 800, 800)])
            ->assertSessionHasNoErrors();
    }

    public function test_f3_les_notifications_ne_partent_que_vers_les_services_de_notification_connus(): void
    {
        $user = User::factory()->create();
        $keys = ['p256dh' => str_repeat('a', 87), 'auth' => str_repeat('b', 22)];

        // Une adresse interne ou inconnue : le serveur ne doit jamais aller l'appeler.
        foreach (['https://127.0.0.1/piege', 'https://intranet.example.com/x', 'https://fcm.googleapis.com.example.com/x'] as $endpoint) {
            $this->actingAs($user)->postJson(route('notifications.push.subscribe'), ['endpoint' => $endpoint, 'keys' => $keys])
                ->assertUnprocessable();
        }

        // Les vrais services des navigateurs (Chrome, Firefox, Safari, Edge) restent acceptés.
        foreach (['https://fcm.googleapis.com/fcm/send/abc', 'https://updates.push.services.mozilla.com/wpush/v2/abc',
            'https://web.push.apple.com/abc', 'https://wns2-par02p.notify.windows.com/w/?token=abc'] as $endpoint) {
            $this->actingAs($user)->postJson(route('notifications.push.subscribe'), ['endpoint' => $endpoint, 'keys' => $keys])
                ->assertNoContent();
        }
        $this->assertSame(4, $user->pushSubscriptions()->count());
    }

    public function test_f4_l_essai_d_un_code_est_compte_en_une_seule_operation_atomique(): void
    {
        $code = app(OtpService::class)->send('+2290197000001');

        // Deux essais envoyés en même temps ne doivent pas pouvoir dépasser la limite : le compteur
        // est augmenté par UNE requête qui vérifie la limite elle-même (« … where attempts < 5 »).
        $updates = [];
        DB::listen(function ($query) use (&$updates) {
            if (str_starts_with(strtolower($query->sql), 'update "otp_codes"') && str_contains($query->sql, 'attempts')) {
                $updates[] = $query->sql;
            }
        });
        app(OtpService::class)->verify('+2290197000001', $code === '000000' ? '111111' : '000000');

        $this->assertNotEmpty($updates);
        $this->assertMatchesRegularExpression('/"attempts" < \?/', $updates[0]);

        // Le code a atteint la limite : même le bon code est refusé.
        OtpCode::query()->update(['attempts' => config('alodo.otp.max_attempts')]);
        $this->assertSame(OtpResult::TooManyAttempts, app(OtpService::class)->verify('+2290197000001', $code));
    }

    public function test_f5_une_content_security_policy_interdit_les_scripts_venus_d_ailleurs(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        $this->assertMatchesRegularExpression("/script-src 'self'( [^;]*)?;/", $csp);
        $this->assertStringNotContainsString('unsafe', explode(';', explode('script-src', $csp)[1])[0], 'pas de script en ligne autorisé');
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_f5_aucune_vue_ne_contient_de_script_en_ligne(): void
    {
        // Avec la CSP, un « onclick="…" » ou un <script> sans src ne marcherait plus : tout est dans resources/js.
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php') || str_contains($file->getPathname(), 'mail')) {
                continue;
            }
            $html = file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $html, $file->getFilename().' contient un gestionnaire en ligne');
            // Exceptions : un script servi par Alodo (src=), ou un bloc de données jamais exécuté (JSON, JSON-LD du SEO).
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(src=|type="application\/(ld\+)?json"))[^>]*>/', $html, $file->getFilename().' contient un script en ligne');
        }
    }
}
