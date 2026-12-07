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
    // Pénalité de retard due par un membre (F-12, RM-10) : une dette, pas un paiement.
    case Penalite = 'penalite';
    // La part d'un paiement qui règle des pénalités (liée à la cotisation par related_id).
    case PaiementPenalite = 'paiement_penalite';
    // Caisse sociale (F-14) : argent qui entre, argent qui sort (avec motif, RM-15).
    case CaisseEntree = 'caisse_entree';
    case CaisseSortie = 'caisse_sortie';
    case Annulation = 'annulation';

    public function label(): string
    {
        return match ($this) {
            self::Cotisation => 'Cotisation',
            self::SupplementCommission => 'Supplément commission',
            self::Versement => 'Versement',
            self::Commission => 'Commission',
            self::Penalite => 'Pénalité',
            self::PaiementPenalite => 'Paiement de pénalité',
            self::CaisseEntree => 'Entrée caisse sociale',
            self::CaisseSortie => 'Sortie caisse sociale',
            self::Annulation => 'Annulation',
        };
    }

    /** Ce qu'un membre paie pour ses échéances : la cotisation et, s'il y en a, le supplément. */
    public static function payments(): array
    {
        return [self::Cotisation, self::SupplementCommission];
    }
}
