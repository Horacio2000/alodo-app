<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\PinService;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Fakes\FakeWhatsAppSender;
use Tests\TestCase;

/** Lot 12 : le code PIN à 6 chiffres (connexion, création, oubli, changement, blocage). */
class PinTest extends TestCase
{
    use RefreshDatabase;

    private const PIN = '482915';

    private FakeWhatsAppSender $whatsapp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->whatsapp = new FakeWhatsAppSender;
        $this->app->instance(WhatsAppSender::class, $this->whatsapp);
        config(['alodo.login.channels' => ['whatsapp', 'email']]);
    }

    private function userWithPin(string $pin = self::PIN): User
    {
        $user = User::factory()->create(['phone' => '+2290197000000']);
        app(PinService::class)->set($user, $pin);

        return $user->fresh();
    }

    public function test_connexion_avec_le_bon_pin_sans_aucun_message(): void
    {
        $user = $this->userWithPin();

        $this->post('/connexion', ['phone' => '01 97 00 00 00', 'pin' => self::PIN])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertEmpty($this->whatsapp->sent, 'le PIN ne coûte aucun message');
    }

    public function test_le_pin_est_stocke_hache(): void
    {
        $user = $this->userWithPin();

        $this->assertNotSame(self::PIN, $user->pin_hash);
        $this->assertTrue(Hash::check(self::PIN, $user->pin_hash));
        $this->assertArrayNotHasKey('pin_hash', $user->toArray(), 'jamais renvoyé en JSON');
    }

    public function test_mauvais_pin_refuse(): void
    {
        $this->userWithPin();

        // F-1 : plus de compte des essais restants (il révélait qu'un compte existe) ; le compteur tourne toujours.
        $this->from('/connexion')->post('/connexion', ['phone' => '0197000000', 'pin' => '000001'])
            ->assertSessionHasErrors(['pin' => 'Numéro ou code PIN incorrect.']);
        $this->assertSame(1, User::first()->pin_failed_attempts);

        $this->assertGuest();
    }

    public function test_numero_inconnu_meme_message_que_mauvais_pin(): void
    {
        // Même message : on ne révèle pas si un numéro a un compte.
        $this->from('/connexion')->post('/connexion', ['phone' => '0197000009', 'pin' => self::PIN])
            ->assertSessionHasErrors(['pin' => 'Numéro ou code PIN incorrect.']);
    }

    public function test_cinq_erreurs_bloquent_le_pin_15_minutes(): void
    {
        $user = $this->userWithPin();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/connexion', ['phone' => '0197000000', 'pin' => '000001']);
        }

        // Même le bon PIN est refusé pendant le blocage.
        $this->from('/connexion')->post('/connexion', ['phone' => '0197000000', 'pin' => self::PIN])
            ->assertSessionHasErrors('pin');
        $this->assertGuest();
        $this->assertNotNull($user->fresh()->pin_locked_until);

        // 15 minutes plus tard, c'est reparti.
        $this->travel(16)->minutes();
        $this->post('/connexion', ['phone' => '0197000000', 'pin' => self::PIN])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_un_bon_pin_remet_le_compteur_a_zero(): void
    {
        $user = $this->userWithPin();
        $pins = app(PinService::class);

        $pins->attempt($user, '000001');
        $pins->attempt($user, '000001');
        $pins->attempt($user, self::PIN);

        $this->assertSame(0, $user->fresh()->pin_failed_attempts);
    }

    public function test_sans_pin_on_est_invite_a_recevoir_un_code(): void
    {
        User::factory()->create(['phone' => '+2290197000000']);

        // QA-18 : même message qu'un numéro inconnu (on ne révèle pas que le numéro est inscrit)…
        $this->from('/connexion')->post('/connexion', ['phone' => '0197000000', 'pin' => self::PIN])
            ->assertSessionHasErrors(['pin' => 'Numéro ou code PIN incorrect.']);
        // … et la page de connexion propose toujours de recevoir un code.
        $this->get('/connexion')->assertSee('pas encore de code PIN ?')->assertSee(route('login.code'), false);
    }

    public function test_premiere_connexion_par_code_puis_creation_du_pin(): void
    {
        $user = User::factory()->create(['phone' => '+2290197000000']);

        $this->post('/connexion/code', ['phone' => '0197000000'])->assertRedirect(route('verify.show'));
        $this->post(route('verify.store'), ['code' => $this->whatsapp->lastCode()])->assertRedirect(route('pin.edit'));

        $this->get(route('pin.edit'))->assertOk()->assertSee('Créer mon code PIN')->assertDontSee('Code PIN actuel');

        $this->put(route('pin.update'), ['pin' => self::PIN, 'pin_confirmation' => self::PIN])->assertRedirect(route('dashboard'));

        $this->assertTrue(Hash::check(self::PIN, $user->fresh()->pin_hash));
        $this->assertTrue(AuditLog::where('action', 'pin.created')->where('user_id', $user->id)->exists());
    }

    public function test_les_deux_saisies_doivent_etre_identiques(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('pin.edit'))
            ->put(route('pin.update'), ['pin' => self::PIN, 'pin_confirmation' => '482916'])
            ->assertSessionHasErrors('pin');

        $this->assertNull($user->fresh()->pin_hash);
    }

    public function test_les_pin_trop_faciles_sont_refuses(): void
    {
        $user = User::factory()->create(['phone' => '+2290197482915']);

        foreach (['111111', '123456', '987654', '121212', '123123', '482915'] as $weak) {
            $this->actingAs($user)->from(route('pin.edit'))
                ->put(route('pin.update'), ['pin' => $weak, 'pin_confirmation' => $weak])
                ->assertSessionHasErrors('pin');
        }

        $this->assertNull($user->fresh()->pin_hash);
    }

    public function test_seulement_6_chiffres(): void
    {
        $user = User::factory()->create();

        foreach (['48291', '4829150', 'abcdef'] as $bad) {
            $this->actingAs($user)->from(route('pin.edit'))
                ->put(route('pin.update'), ['pin' => $bad, 'pin_confirmation' => $bad])
                ->assertSessionHasErrors('pin');
        }
    }

    public function test_changer_son_pin_demande_l_ancien(): void
    {
        $user = $this->userWithPin();

        $this->actingAs($user)->get(route('pin.edit'))->assertOk()->assertSee('Code PIN actuel');

        $this->from(route('pin.edit'))
            ->put(route('pin.update'), ['current_pin' => '000001', 'pin' => '730264', 'pin_confirmation' => '730264'])
            ->assertSessionHasErrors('current_pin');

        $this->put(route('pin.update'), ['current_pin' => self::PIN, 'pin' => '730264', 'pin_confirmation' => '730264'])
            ->assertRedirect(route('dashboard'));

        $this->assertTrue(Hash::check('730264', $user->fresh()->pin_hash));
        $this->assertTrue(AuditLog::where('action', 'pin.changed')->exists());
    }

    public function test_pin_oublie_code_recu_puis_nouveau_pin_sans_l_ancien(): void
    {
        $user = $this->userWithPin();

        $this->get('/connexion/code?oubli=1')->assertOk()->assertSee('Code PIN oublié');
        $this->post('/connexion/code', ['phone' => '0197000000', 'oubli' => 1])->assertRedirect(route('verify.show'));
        $this->post(route('verify.store'), ['code' => $this->whatsapp->lastCode()])->assertRedirect(route('pin.edit'));

        // Le code reçu a prouvé l'identité : pas besoin de l'ancien PIN.
        $this->get(route('pin.edit'))->assertOk()->assertDontSee('Code PIN actuel');
        $this->put(route('pin.update'), ['pin' => '730264', 'pin_confirmation' => '730264'])->assertRedirect(route('dashboard'));

        auth()->logout();
        $this->post('/connexion', ['phone' => '0197000000', 'pin' => '730264'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_avec_un_pin_la_connexion_par_code_va_au_tableau_de_bord(): void
    {
        $this->userWithPin();

        $this->post('/connexion/code', ['phone' => '0197000000']);
        $this->post(route('verify.store'), ['code' => $this->whatsapp->lastCode()])->assertRedirect(route('dashboard'));
    }

    public function test_le_profil_propose_de_creer_ou_changer_le_pin(): void
    {
        $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertSee('Code PIN')->assertSee('Créer');
        $this->actingAs($this->userWithPin())->get(route('profile.edit'))->assertSee('Changer');
    }
}
