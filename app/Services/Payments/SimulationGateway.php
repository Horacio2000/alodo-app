<?php

namespace App\Services\Payments;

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

    public function createTransaction(string $reference, int $amountFcfa, string $phone): string
    {
        $this->guard();

        return route('subscription.simulate', $reference);
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return false; // pas de webhook pour une simulation
    }

    public function fetchStatus(string $reference): string
    {
        $this->guard();

        return 'approved';
    }

    public function guard(): void
    {
        if (app()->isProduction()) {
            throw new LogicException('Le paiement simulé est interdit en production : configurez un vrai agrégateur (PAYMENT_GATEWAY).');
        }
    }
}
