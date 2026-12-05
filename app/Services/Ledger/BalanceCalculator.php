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
 *
 * $amounts : ce qui est dû à chaque échéance. Un seul nombre si c'est toujours pareil,
 * ou une liste quand ça varie (supplément de commission qui change à partir d'un tour, RM-27).
 */
class BalanceCalculator
{
    /**
     * @param  int|list<int>  $amounts
     * @param  list<CarbonImmutable>  $dueDates  échéances dans l'ordre (assez nombreuses pour couvrir $paid)
     */
    public static function balance(int|array $amounts, array $dueDates, int $dueCount, int $paid): Balance
    {
        $amounts = self::amounts($amounts, max(count($dueDates), $dueCount));
        $cumul = self::cumul($amounts);

        // L'échéance n°k est réglée en entier quand le cumul versé atteint $cumul[k + 1].
        $next = 0;
        while ($next < count($amounts) && $cumul[$next + 1] <= $paid) {
            $next++;
        }

        return new Balance(
            perPeriod: $amounts[$next] ?? end($amounts) ?: 0,
            dueCount: $dueCount,
            paid: $paid,
            nextUnpaidDueOn: $dueDates[$next] ?? null,
            paidOnNext: isset($amounts[$next]) ? $paid - $cumul[$next] : 0,
            dueTotal: $cumul[min($dueCount, count($amounts))],
        );
    }

    /**
     * Ce qu'un paiement de $amount règle, sachant que $paidBefore avait déjà été versé.
     * Sert au reçu : "Périodes couvertes : janvier, février".
     *
     * @param  int|list<int>  $amounts
     * @param  list<CarbonImmutable>  $dueDates
     * @return array{completed: list<CarbonImmutable>, partial: ?array{due_on: CarbonImmutable, remaining: int}}
     */
    public static function allocate(int|array $amounts, array $dueDates, int $paidBefore, int $amount): array
    {
        $amounts = self::amounts($amounts, count($dueDates));
        $cumul = self::cumul($amounts);
        $after = $paidBefore + $amount;
        $completed = [];
        $partial = null;

        foreach ($dueDates as $k => $dueOn) {
            $end = $cumul[$k + 1];
            // Échéance complétée PAR ce paiement : sa fin tombe entre l'avant et l'après.
            if ($end > $paidBefore && $end <= $after) {
                $completed[] = $dueOn;
            }
            // Échéance commencée mais pas finie après ce paiement.
            if ($cumul[$k] < $after && $after < $end) {
                $partial = ['due_on' => $dueOn, 'remaining' => $end - $after];
            }
        }

        return ['completed' => $completed, 'partial' => $partial];
    }

    /**
     * Découpe un paiement entre cotisation et supplément de commission, échéance par échéance (RM-24).
     * Dans chaque échéance, le supplément est réglé en premier, puis la cotisation.
     * Ce qui dépasse les échéances connues est compté comme cotisation (avance).
     *
     * @param  list<int>  $cotisations  part cotisation de chaque échéance
     * @param  list<int>  $supplements  part supplément de chaque échéance
     * @return array{cotisation: int, supplements: array<int, int>} supplements : [index d'échéance => montant]
     */
    public static function split(array $cotisations, array $supplements, int $paidBefore, int $amount): array
    {
        $after = $paidBefore + $amount;
        $start = 0;
        $cotisation = 0;
        $parts = [];

        foreach ($cotisations as $k => $cot) {
            $supp = $supplements[$k] ?? 0;
            $suppEnd = $start + $supp;
            $end = $suppEnd + $cot;

            $parts[$k] = self::overlap($paidBefore, $after, $start, $suppEnd);
            $cotisation += self::overlap($paidBefore, $after, $suppEnd, $end);
            $start = $end;
        }

        // Au-delà des échéances connues : de l'avance sur la cotisation.
        $cotisation += self::overlap($paidBefore, $after, $start, PHP_INT_MAX);

        return ['cotisation' => $cotisation, 'supplements' => array_filter($parts)];
    }

    /** Longueur commune des intervalles [a, b[ et [c, d[. */
    private static function overlap(int $a, int $b, int $c, int $d): int
    {
        return max(0, min($b, $d) - max($a, $c));
    }

    /** @return list<int> */
    private static function amounts(int|array $amounts, int $count): array
    {
        if (is_int($amounts)) {
            return array_fill(0, max(1, $count), $amounts);
        }

        // Liste trop courte : on prolonge avec la dernière valeur.
        $last = end($amounts) ?: 0;
        while (count($amounts) < $count) {
            $amounts[] = $last;
        }

        return array_values($amounts);
    }

    /** $cumul[k] = total dû AVANT l'échéance n°k ; $cumul[0] = 0. */
    private static function cumul(array $amounts): array
    {
        $cumul = [0];
        foreach ($amounts as $k => $a) {
            $cumul[$k + 1] = $cumul[$k] + $a;
        }

        return $cumul;
    }
}
