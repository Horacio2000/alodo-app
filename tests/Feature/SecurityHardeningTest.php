<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\PinService;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
