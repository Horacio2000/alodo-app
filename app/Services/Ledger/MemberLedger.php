<?php

namespace App\Services\Ledger;

use App\Enums\GroupType;
use App\Models\Membership;
use App\Models\Operation;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Fait le lien entre la base de données et les calculs purs (PeriodSchedule, BalanceCalculator)
 * pour UN membre : son solde, ses échéances, ce qu'a réglé un paiement.
 */
class MemberLedger
{
    public function balance(Membership $membership, ?CarbonInterface $today = null): Balance
    {
        $today ??= now();
        $paid = (int) $membership->validContributions()->sum('amount_fcfa');
        $perPeriod = $membership->amountPerPeriod();
        $limit = $this->periodLimit($membership);

        $dueCount = PeriodSchedule::dueCountAt($membership->group->starts_on, $membership->group->frequency, $today, $limit);

        return BalanceCalculator::balance($perPeriod, $this->dueDates($membership, $paid), $dueCount, $paid);
    }

    /**
     * Ce qu'a réglé une cotisation donnée (pour son reçu), en tenant compte
     * uniquement des cotisations valides enregistrées AVANT elle.
     */
    public function allocation(Operation $contribution): array
    {
        $membership = $contribution->membership;
        $paidBefore = (int) $membership->validContributions()->where('id', '<', $contribution->id)->sum('amount_fcfa');

        return BalanceCalculator::allocate(
            $membership->amountPerPeriod(),
            $this->dueDates($membership, $paidBefore + $contribution->amount_fcfa),
            $paidBefore,
            $contribution->amount_fcfa,
        );
    }

    /** @return list<CarbonImmutable> assez d'échéances pour couvrir le montant $paid, et au moins jusqu'à aujourd'hui */
    public function dueDates(Membership $membership, int $paid): array
    {
        $group = $membership->group;
        $perPeriod = max(1, $membership->amountPerPeriod());
        $needed = max(
            intdiv($paid, $perPeriod) + 2,
            PeriodSchedule::dueCountAt($group->starts_on, $group->frequency, now()) + 1,
        );

        $limit = $this->periodLimit($membership);
        if ($limit !== null) {
            $needed = min($needed, $limit);
        }

        return PeriodSchedule::dueDates($group->starts_on, $group->frequency, $needed);
    }

    /**
     * Tontine rotative : le cycle compte autant de périodes que de tours (RM-05).
     * Les autres types n'ont pas de fin fixée à l'avance.
     */
    private function periodLimit(Membership $membership): ?int
    {
        if ($membership->group->type !== GroupType::Rotative) {
            return null;
        }

        $cycle = $membership->group->currentCycle();

        return $cycle?->turns()->count() ?: null;
    }
}
