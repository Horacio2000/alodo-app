<?php

namespace App\Services\Ledger;

use Carbon\CarbonImmutable;

/**
 * Calculs de solde et d'imputation des paiements (RM-01, RM-02, RM-04). Classe pure.
 *
 * Règle d'imputation (RM-02) : l'argent versé remplit les échéances dans l'ordre,
 * la plus ancienne d'abord. Exemple avec 5 000 FCFA par mois :
 *   - 3 000 versés      -> janvier payé à moitié (partiel), reste 2 000 ;
 *   - puis 7 000 versés -> janvier complété, février payé : c'est une avance si février n'est pas échu.
 * On n'a donc pas besoin de "ranger" chaque paiement dans un mois : le total suffit.
 */
class BalanceCalculator
{
    /**
     * @param  list<CarbonImmutable>  $dueDates  échéances dans l'ordre (assez nombreuses pour couvrir $paid)
     */
    public static function balance(int $perPeriod, array $dueDates, int $dueCount, int $paid): Balance
    {
        $fullyPaid = $perPeriod > 0 ? intdiv($paid, $perPeriod) : 0;

        return new Balance(
            perPeriod: $perPeriod,
            dueCount: $dueCount,
            paid: $paid,
            nextUnpaidDueOn: $dueDates[$fullyPaid] ?? null,
            paidOnNext: $perPeriod > 0 ? $paid % $perPeriod : 0,
        );
    }

    /**
     * Ce qu'un paiement de $amount règle, sachant que $paidBefore avait déjà été versé.
     * Sert au reçu : "Périodes couvertes : janvier, février".
     *
     * @param  list<CarbonImmutable>  $dueDates
     * @return array{completed: list<CarbonImmutable>, partial: ?array{due_on: CarbonImmutable, remaining: int}}
     */
    public static function allocate(int $perPeriod, array $dueDates, int $paidBefore, int $amount): array
    {
        $after = $paidBefore + $amount;
        $completed = [];

        // Une échéance n°k (k à partir de 0) est complète quand le cumul atteint (k + 1) x perPeriod.
        for ($k = intdiv($paidBefore, $perPeriod); ($k + 1) * $perPeriod <= $after; $k++) {
            if (isset($dueDates[$k])) {
                $completed[] = $dueDates[$k];
            }
        }

        $partial = null;
        $rest = $after % $perPeriod;
        $index = intdiv($after, $perPeriod);
        if ($rest > 0 && isset($dueDates[$index])) {
            $partial = ['due_on' => $dueDates[$index], 'remaining' => $perPeriod - $rest];
        }

        return ['completed' => $completed, 'partial' => $partial];
    }
}
