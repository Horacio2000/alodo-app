<?php

namespace App\Services\Ledger;

use App\Enums\Frequency;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Calendrier des échéances d'un groupe : la 1re échéance tombe à la date de début,
 * puis une par jour, par semaine ou par mois.
 *
 * Classe "pure" : elle ne lit pas la base, on lui donne des valeurs, elle calcule.
 * Exemple : début le 31 janvier, mensuel -> 31 janv., 28 févr., 31 mars...
 * (addMonthsNoOverflow évite de sauter au 3 mars quand février est trop court).
 */
class PeriodSchedule
{
    /** La n-ième échéance (n commence à 0). */
    public static function dueDate(CarbonInterface $start, Frequency $frequency, int $n): CarbonImmutable
    {
        $start = CarbonImmutable::parse($start)->startOfDay();

        return match ($frequency) {
            Frequency::Quotidienne => $start->addDays($n),
            Frequency::Hebdomadaire => $start->addWeeks($n),
            Frequency::Mensuelle => $start->addMonthsNoOverflow($n),
        };
    }

    /** @return list<CarbonImmutable> les $count premières échéances */
    public static function dueDates(CarbonInterface $start, Frequency $frequency, int $count): array
    {
        $dates = [];
        for ($n = 0; $n < $count; $n++) {
            $dates[] = self::dueDate($start, $frequency, $n);
        }

        return $dates;
    }

    /**
     * Nombre d'échéances déjà arrivées à la date $today (échéance du jour comprise).
     * $limit : nombre maximum d'échéances (la durée d'un cycle de tontine rotative), ou null.
     */
    public static function dueCountAt(CarbonInterface $start, Frequency $frequency, CarbonInterface $today, ?int $limit = null): int
    {
        $today = CarbonImmutable::parse($today)->startOfDay();
        $count = 0;

        while (($limit === null || $count < $limit) && self::dueDate($start, $frequency, $count)->lessThanOrEqualTo($today)) {
            $count++;
        }

        return $count;
    }
}
