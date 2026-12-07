<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Payments\FedaPayGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Paiement de l'abonnement par FedaPay (lot 9). Http::fake() remplace les vrais appels :
 * les tests tournent sans Internet et sans compte FedaPay.
 */
class FedaPayTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://sandbox-api.fedapay.com/v1';

    private User $president;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 10:00:00');
        config([
            'alodo.subscription.monthly_fcfa' => 2000,
            'alodo.subscription.gateway' => 'fedapay',
            'services.fedapay' => ['environment' => 'sandbox', 'secret_key' => 'sk_sandbox_test', 'webhook_secret' => 'wh_sandbox_test'],
        ]);
        $this->group = Group::factory()->create(['name' => 'Tontine du lundi']);
        $this->president = User::factory()->create();
        $this->joinGroup($this->president, $this->group, Role::President);
    }

    /** FedaPay répond : transaction 4242 créée, page de paiement, puis le statut demandé. */
    private function fakeFedaPay(string $status = 'approved', int $amount = 6000): void
    {
        Http::fake([
            self::API.'/transactions/4242/token' => Http::response(['token' => 'tok_123', 'url' => 'https://sandbox-process.fedapay.com/tok_123']),
            self::API.'/transactions/4242' => Http::response(['v1/transaction' => ['id' => 4242, 'amount' => $amount, 'status' => $status]]),
            self::API.'/transactions' => Http::response(['v1/transaction' => ['id' => 4242, 'status' => 'pending']], 201),
        ]);
    }

    private function startPayment(int $months = 3): Subscription
    {
        $this->actingAs($this->president)
            ->post(route('subscription.store', $this->group), ['months' => $months, 'phone' => '01 97 00 00 09'])
            ->assertRedirect('https://sandbox-process.fedapay.com/tok_123');

        return Subscription::latest('id')->firstOrFail();
    }

    private function signedWebhook(array $payload, ?int $time = null, string $secret = 'wh_sandbox_test')
    {
        $body = json_encode($payload);
        $time ??= time();
        $signature = 't='.$time.',s='.hash_hmac('sha256', $time.'.'.$body, $secret);

        return $this->call('POST', '/api/webhooks/mobile-money/fedapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FEDAPAY_SIGNATURE' => $signature,
        ], $body);
    }

    public function test_le_president_est_envoye_sur_la_page_fedapay(): void
    {
        $this->fakeFedaPay();

        $subscription = $this->startPayment();

        $this->assertSame('fedapay', $subscription->provider);
        $this->assertSame('4242', $subscription->provider_transaction_id);
        $this->assertSame(Subscription::PENDING, $subscription->status);

        Http::assertSent(fn (Request $request) => $request->url() === self::API.'/transactions'
            && $request->hasHeader('Authorization', 'Bearer sk_sandbox_test')
            && $request['amount'] === 6000
            && $request['currency'] === ['iso' => 'XOF']
            && $request['callback_url'] === route('subscription.return', $subscription->reference));
    }

    public function test_au_retour_on_redemande_le_statut_a_fedapay_sans_croire_l_adresse(): void
    {
        $this->fakeFedaPay('declined');
        $subscription = $this->startPayment();

        // Même si l'adresse dit « approved », c'est FedaPay qui a le dernier mot : ici, refusé.
        $this->actingAs($this->president)
            ->get(route('subscription.return', $subscription->reference).'?id=4242&status=approved')
            ->assertRedirect(route('subscription.show', $this->group))
            ->assertSessionHas('status', "Le paiement n'a pas abouti (refusé ou annulé). Vous pouvez réessayer.");

        $this->assertSame(Subscription::FAILED, $subscription->fresh()->status);
    }

    public function test_paiement_approuve_au_retour_active_l_abonnement(): void
    {
        $this->fakeFedaPay('approved');
        $subscription = $this->startPayment();

        $this->actingAs($this->president)->get(route('subscription.return', $subscription->reference))
            ->assertSessionHas('status', "Paiement reçu. Abonnement actif jusqu'au 09/06/2026.");

        $this->assertSame(Subscription::PAID, $subscription->fresh()->status);
    }

    public function test_un_montant_different_chez_fedapay_n_active_rien(): void
    {
        $this->fakeFedaPay('approved', amount: 100);
        $subscription = $this->startPayment();

        $this->actingAs($this->president)->get(route('subscription.return', $subscription->reference));

        $this->assertNotSame(Subscription::PAID, $subscription->fresh()->status);
    }

    public function test_le_webhook_signe_active_l_abonnement_une_seule_fois(): void
    {
        $this->fakeFedaPay('approved');
        $subscription = $this->startPayment();
        $payload = ['name' => 'transaction.approved', 'entity' => ['id' => 4242, 'status' => 'approved']];

        $this->signedWebhook($payload)->assertOk()->assertJson(['status' => Subscription::PAID]);
        $this->signedWebhook($payload)->assertOk(); // FedaPay renvoie parfois le même message

        $subscription->refresh();
        $this->assertSame(Subscription::PAID, $subscription->status);
        $this->assertSame('2026-06-09', $subscription->ends_on->toDateString()); // prolongé une seule fois
        $this->assertSame(1, AuditLog::where('action', 'subscription.paid')->count());
    }

    public function test_un_webhook_mal_signe_ou_trop_vieux_est_refuse(): void
    {
        $this->fakeFedaPay('approved');
        $subscription = $this->startPayment();
        $payload = ['name' => 'transaction.approved', 'entity' => ['id' => 4242]];

        $this->signedWebhook($payload, secret: 'mauvais-secret')->assertStatus(400);
        $this->signedWebhook($payload, time: time() - 600)->assertStatus(400);
        $this->postJson('/api/webhooks/mobile-money/fedapay', $payload)->assertStatus(400); // sans signature

        $this->assertSame(Subscription::PENDING, $subscription->fresh()->status);
    }

    public function test_un_webhook_inconnu_est_ignore_poliment(): void
    {
        $this->signedWebhook(['name' => 'customer.created', 'entity' => ['id' => 7]])->assertOk()->assertJson(['message' => 'Ignoré.']);
        $this->signedWebhook(['name' => 'transaction.approved', 'entity' => ['id' => 999]])->assertOk()->assertJson(['message' => 'Ignoré.']);
    }

    public function test_fedapay_injoignable_message_simple_et_rien_d_active(): void
    {
        Http::fake([self::API.'/*' => Http::response(['message' => 'Erreur'], 500)]);

        $this->actingAs($this->president)
            ->from(route('subscription.show', $this->group))
            ->post(route('subscription.store', $this->group), ['months' => 1, 'phone' => '01 97 00 00 09'])
            ->assertRedirect(route('subscription.show', $this->group))
            ->assertSessionHasErrors('months');
    }

    public function test_le_mode_test_est_refuse_en_production(): void
    {
        $this->fakeFedaPay();
        $subscription = Subscription::create([
            'group_id' => $this->group->id, 'months' => 1, 'amount_fcfa' => 2000, 'phone' => '+2290197000009',
            'status' => Subscription::PENDING, 'reference' => 'ABO-TEST', 'provider' => 'fedapay', 'created_by' => $this->president->id,
        ]);
        $this->app['env'] = 'production';

        try {
            app(FedaPayGateway::class)->createTransaction($subscription);
            $this->fail('Le mode test aurait dû être refusé.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('interdit en production', $e->getMessage());
        }
        Http::assertNothingSent();
    }
}
