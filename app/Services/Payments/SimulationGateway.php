<?php

namespace App\Services\Payments;

use App\Models\Subscription;
use LogicException;

/**
 * Faux agrégateur pour le développement : aucun argent ne circule.
 * Il envoie le président sur une page « Simuler le paiement » de notre propre site.
 *
 * Garde-fou : il refuse de fonctionner en production, sinon n'importe qui
 * pourrait s'offrir un abonnement gratuit.
 */
class SimulationGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulation';
    }

    public function createTransaction(Subscription $subscription): Checkout
    {
        $this->guard();

        return new Checkout(route('subscription.simulate', $subscription->reference));
    }

    public function fetchStatus(Subscription $subscription): string
    {
        $this->guard();

        return 'approved';
    }

    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        return false; // pas de webhook pour une simulation
    }

    public function webhookTransactionId(array $payload): ?string
    {
        return null;
    }

    public function guard(): void
    {
        if (app()->isProduction()) {
            throw new LogicException('Le paiement simulé est interdit en production : configurez un vrai agrégateur (PAYMENT_GATEWAY).');
        }
    }
}
