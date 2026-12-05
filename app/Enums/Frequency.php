<?php

namespace App\Enums;

/** Fréquence des cotisations d'un groupe (F-03). */
enum Frequency: string
{
    case Quotidienne = 'quotidienne';
    case Hebdomadaire = 'hebdomadaire';
    case Mensuelle = 'mensuelle';

    public function label(): string
    {
        return match ($this) {
            self::Quotidienne => 'Chaque jour',
            self::Hebdomadaire => 'Chaque semaine',
            self::Mensuelle => 'Chaque mois',
        };
    }
}
