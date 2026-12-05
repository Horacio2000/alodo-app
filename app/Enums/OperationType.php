<?php

namespace App\Enums;

/** Types d'opérations du journal (specs, section 4). */
enum OperationType: string
{
    case Cotisation = 'cotisation';
    // Supplément payé par chaque main quand les membres supportent la commission (RM-24).
    case SupplementCommission = 'supplement_commission';
    // La cagnotte remise au bénéficiaire du tour (F-13).
    case Versement = 'versement';
    // La commission du responsable (RM-28), au bénéfice d'un membre du groupe.
    case Commission = 'commission';
    case Annulation = 'annulation';

    public function label(): string
    {
        return match ($this) {
            self::Cotisation => 'Cotisation',
            self::SupplementCommission => 'Supplément commission',
            self::Versement => 'Versement',
            self::Commission => 'Commission',
            self::Annulation => 'Annulation',
        };
    }

    /** Ce qu'un membre paie pour ses échéances : la cotisation et, s'il y en a, le supplément. */
    public static function payments(): array
    {
        return [self::Cotisation, self::SupplementCommission];
    }
}
