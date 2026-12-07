<?php

namespace App\Services\Payments;

/**
 * Ce que renvoie un agrégateur quand on crée un paiement :
 * l'adresse de sa page de paiement, et son propre identifiant de la transaction.
 */
final readonly class Checkout
{
    public function __construct(
        public string $url,
        public ?string $transactionId = null,
    ) {}
}
