<?php

namespace App\Services\Payments;

use App\Models\Subscription;

/**
 * Contrat que doit respecter chaque agrégateur Mobile Money (specs, section 5).
 *
 * Une interface, c'est une liste de méthodes sans leur code. FedaPayGateway et SimulationGateway
 * l'« implémentent ». Le reste de l'application ne parle qu'à PaymentGateway :
 * changer d'agrégateur (KkiaPay un jour) ne touchera donc qu'une seule classe.
 */
interface PaymentGateway
{
    /** Nom court enregistré avec le paiement (ex. "simulation", "fedapay"). */
    public function name(): string;

    /** Crée la transaction chez l'agrégateur et renvoie l'adresse de sa page de paiement. */
    public function createTransaction(Subscription $subscription): Checkout;

    /**
     * Demande à l'agrégateur le statut RÉEL de la transaction (on ne croit jamais l'adresse de retour) :
     * "approved" (payé), "pending" (en cours) ou "declined" (refusé, annulé ou expiré).
     */
    public function fetchStatus(Subscription $subscription): string;

    /** Vérifie que le webhook vient bien de l'agrégateur (signature). */
    public function verifyWebhookSignature(string $payload, ?string $signature): bool;

    /** Dans un webhook déjà vérifié, l'identifiant de la transaction concernée (ou null). */
    public function webhookTransactionId(array $payload): ?string;
}
