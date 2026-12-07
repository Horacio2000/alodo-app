<?php

namespace App\Services\Payments;

/**
 * Contrat que doit respecter chaque agrégateur Mobile Money (specs, section 5).
 *
 * Une interface, c'est une liste de méthodes sans leur code. Une classe FedaPayGateway ou
 * KkiaPayGateway l'« implémentera ». Le reste de l'application ne parle qu'à PaymentGateway :
 * changer d'agrégateur ne touchera donc qu'une seule classe.
 *
 * Au MVP, seule la classe SimulationGateway existe (développement). Le vrai agrégateur
 * sera écrit quand le compte marchand de la société sera ouvert.
 */
interface PaymentGateway
{
    /** Nom court enregistré avec le paiement (ex. "simulation", "fedapay"). */
    public function name(): string;

    /**
     * Demande à l'agrégateur de créer une transaction.
     * Renvoie l'adresse de la page où le payeur confirme le paiement sur son téléphone.
     */
    public function createTransaction(string $reference, int $amountFcfa, string $phone): string;

    /** Vérifie que le webhook vient bien de l'agrégateur (signature). */
    public function verifyWebhookSignature(string $payload, string $signature): bool;

    /** Interroge l'agrégateur pour connaître le statut réel d'une transaction : "approved", "pending" ou "declined". */
    public function fetchStatus(string $reference): string;
}
