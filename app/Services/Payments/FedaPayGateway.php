<?php

namespace App\Services\Payments;

use App\Models\Subscription;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use LogicException;
use RuntimeException;

/**
 * FedaPay, l'agrégateur béninois (https://docs.fedapay.com) : il encaisse MTN et Moov pour nous.
 *
 * Parcours d'un paiement :
 * 1. POST /transactions              → FedaPay crée la transaction et nous donne son id ;
 * 2. POST /transactions/{id}/token   → FedaPay nous donne l'adresse de SA page de paiement ;
 * 3. le président paie sur cette page, puis FedaPay le renvoie sur notre callback_url ;
 * 4. GET /transactions/{id}          → on redemande le statut à FedaPay (jamais l'adresse de retour) ;
 * 5. en plus, FedaPay nous envoie un webhook signé (utile si le président ferme la page trop tôt).
 *
 * On appelle l'API directement avec le client HTTP de Laravel : pas de paquet en plus,
 * et Http::fake() permet de tout tester sans Internet.
 */
class FedaPayGateway implements PaymentGateway
{
    private const URLS = [
        'sandbox' => 'https://sandbox-api.fedapay.com/v1',
        'live' => 'https://api.fedapay.com/v1',
    ];

    // Un webhook plus vieux que 5 minutes est refusé (même valeur que le kit officiel de FedaPay) :
    // quelqu'un qui aurait intercepté un ancien message ne peut pas le « rejouer ».
    private const WEBHOOK_TOLERANCE = 300;

    public function name(): string
    {
        return 'fedapay';
    }

    public function createTransaction(Subscription $subscription): Checkout
    {
        $subscription->loadMissing('group');

        $created = $this->api()->post('/transactions', [
            'description' => "Abonnement Alodo · {$subscription->group->name} · {$subscription->months} mois",
            'amount' => $subscription->amount_fcfa,
            'currency' => ['iso' => 'XOF'], // le franc CFA d'Afrique de l'Ouest
            'callback_url' => route('subscription.return', $subscription->reference),
            'custom_metadata' => ['alodo_reference' => $subscription->reference],
        ])->throw()->json();

        $id = (string) data_get($this->unwrap($created), 'id');
        if ($id === '') {
            throw new RuntimeException('FedaPay n\'a pas renvoyé d\'identifiant de transaction.');
        }

        $token = $this->api()->post("/transactions/{$id}/token")->throw()->json();
        if (empty($token['url'])) {
            throw new RuntimeException('FedaPay n\'a pas renvoyé de page de paiement.');
        }

        return new Checkout($token['url'], $id);
    }

    public function fetchStatus(Subscription $subscription): string
    {
        if ($subscription->provider_transaction_id === null) {
            return 'pending';
        }

        $transaction = $this->unwrap($this->api()->get("/transactions/{$subscription->provider_transaction_id}")->throw()->json());

        // Garde-fou : la transaction doit bien être la nôtre, et du bon montant.
        if ((int) data_get($transaction, 'amount') !== $subscription->amount_fcfa) {
            return 'declined';
        }

        // Statuts FedaPay : pending, approved, declined, canceled, refunded, transferred, expired.
        // « transferred » = payé, puis versé sur notre compte : c'est aussi un paiement réussi.
        return match (data_get($transaction, 'status')) {
            'approved', 'transferred' => 'approved',
            'declined', 'canceled', 'expired', 'refunded' => 'declined',
            default => 'pending',
        };
    }

    /**
     * L'en-tête X-FEDAPAY-SIGNATURE ressemble à « t=1733580000,s=5f3a… ».
     * FedaPay calcule s = HMAC-SHA256( t + "." + corps brut du message, secret du webhook ).
     * On refait le même calcul : seul quelqu'un qui connaît le secret peut obtenir la même valeur.
     */
    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) config('services.fedapay.webhook_secret');
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signature) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 's') {
                $signatures[] = $value;
            }
        }

        if (! ctype_digit((string) $timestamp) || abs(time() - (int) $timestamp) > self::WEBHOOK_TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        foreach ($signatures as $candidate) {
            // hash_equals compare en temps constant : on ne laisse pas deviner la signature caractère par caractère.
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }

    public function webhookTransactionId(array $payload): ?string
    {
        // Le webhook porte l'objet concerné dans « entity ». On ne s'intéresse qu'aux transactions.
        if (! str_starts_with((string) ($payload['name'] ?? $payload['type'] ?? ''), 'transaction.')) {
            return null;
        }
        $id = data_get($payload, 'entity.id') ?? data_get($payload, 'object_id');

        return $id === null ? null : (string) $id;
    }

    private function api(): PendingRequest
    {
        $key = (string) config('services.fedapay.secret_key');
        $environment = (string) config('services.fedapay.environment');

        if ($key === '' || ! isset(self::URLS[$environment])) {
            throw new LogicException('FedaPay n\'est pas configuré : renseignez FEDAPAY_SECRET_KEY et FEDAPAY_ENVIRONMENT dans .env.');
        }
        // Le mode test ne doit jamais activer de vrais abonnements : il est refusé en production.
        if ($environment === 'sandbox' && app()->isProduction()) {
            throw new LogicException('FedaPay en mode test (sandbox) est interdit en production.');
        }

        return Http::baseUrl(self::URLS[$environment])
            ->withToken($key) // en-tête « Authorization: Bearer <clé secrète> »
            ->acceptJson()
            ->asJson()
            // Pas de nouvel essai automatique : renvoyer un POST pourrait créer deux transactions.
            ->timeout(20);
    }

    /** Selon la version de l'API, l'objet arrive seul ou dans une enveloppe « v1/transaction ». */
    private function unwrap(?array $json): array
    {
        return $json['v1/transaction'] ?? $json['transaction'] ?? $json ?? [];
    }
}
