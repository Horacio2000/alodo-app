<?php

namespace App\Enums;

/**
 * Moyen de paiement (specs, section 4). Au MVP, le trésorier saisit lui-même
 * les paiements reçus en espèces ou par Mobile Money hors de l'application.
 * "momo_app" (paiement dans l'application) arrivera en V2.
 */
enum PaymentMethod: string
{
    case Especes = 'especes';
    case MomoHorsApp = 'momo_hors_app';

    public function label(): string
    {
        return match ($this) {
            self::Especes => 'Espèces',
            self::MomoHorsApp => 'Mobile Money',
        };
    }
}
