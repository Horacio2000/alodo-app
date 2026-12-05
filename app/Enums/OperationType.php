<?php

namespace App\Enums;

/** Types d'opérations du journal (specs, section 4). Les autres arriveront aux lots suivants. */
enum OperationType: string
{
    case Cotisation = 'cotisation';
    case Annulation = 'annulation';

    public function label(): string
    {
        return match ($this) {
            self::Cotisation => 'Cotisation',
            self::Annulation => 'Annulation',
        };
    }
}
