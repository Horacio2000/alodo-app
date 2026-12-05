<?php

namespace App\Services\Ledger;

use Carbon\CarbonImmutable;

/**
 * Paiements à temps (RM-34). Classe pure.
 *
 * Une échéance est « payée à temps » si le cumul des paiements, rangés par date,
 * l'a couverte en entier au plus tard à l'échéance + le délai de grâce.
 * On ne compte que les échéances dont ce délai est déjà passé à la date $today.
 */
class Punctuality
{
    /**
     * @param  list<int>  $amounts  dû à chaque échéance
     * @param  list<CarbonImmutable>  $dueDates
     * @param  list<array{0: CarbonImmutable, 1: int}>  $payments  [date, montant], dans n'importe quel ordre
     * @return array{on_time: int, counted: int}
     */
    public static function count(array $amounts, array $dueDates, array $payments, int $graceDays, CarbonImmutable $today): array
    {
        usort($payments, fn ($a, $b) => $a[0] <=> $b[0]);

        $onTime = 0;
        $counted = 0;
        $needed = 0;  // cumul à atteindre pour régler l'échéance en cours
        $paid = 0;    // cumul des paiements déjà parcourus
        $i = 0;       // prochain paiement à parcourir

        foreach ($dueDates as $k => $dueOn) {
            $deadline = $dueOn->addDays($graceDays);
            if ($deadline->greaterThanOrEqualTo($today->startOfDay())) {
                break; // délai pas encore passé : on ne juge pas cette échéance
            }

            $needed += $amounts[$k] ?? 0;
            $counted++;

            // On avance dans les paiements jusqu'à couvrir l'échéance.
            $settledOn = $paid >= $needed ? ($payments[$i - 1][0] ?? $dueOn) : null;
            while ($settledOn === null && $i < count($payments)) {
                $paid += $payments[$i][1];
                if ($paid >= $needed) {
                    $settledOn = $payments[$i][0];
                }
                $i++;
            }

            if ($settledOn !== null && $settledOn->lessThanOrEqualTo($deadline)) {
                $onTime++;
            }
        }

        return ['on_time' => $onTime, 'counted' => $counted];
    }
}
