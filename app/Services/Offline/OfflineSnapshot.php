<?php

namespace App\Services\Offline;

use App\Models\Group;
use App\Models\Membership;
use App\Services\Ledger\Balance;
use App\Services\Ledger\MemberLedger;
use Illuminate\Support\Collection;

/**
 * Les « dernières données connues » d'un groupe (NF-05) : ce que le téléphone du trésorier
 * garde dans IndexedDB pour pouvoir encaisser sans réseau.
 *
 * On ne garde que le strict nécessaire : le nom des membres, le montant proposé et la phrase
 * de situation. Pas de numéro de téléphone, pas d'historique.
 */
class OfflineSnapshot
{
    public function __construct(private MemberLedger $ledger) {}

    /**
     * @param  Collection<int, array{membership: Membership, balance: Balance}>|null  $rows
     *                                                                                       soldes déjà calculés par la page (évite de tout recalculer)
     */
    public function for(Group $group, ?Collection $rows = null): array
    {
        $rows ??= $group->activeMemberships()->with('user')->get()
            ->map(fn ($m) => ['membership' => $m, 'balance' => $this->ledger->balance($m)]);

        return [
            'groupId' => $group->id,
            'name' => $group->name,
            'amount' => $group->amount_fcfa,
            'savedAt' => now()->toIso8601String(),
            'members' => $rows
                ->filter(fn ($row) => $row['membership']->active)
                ->sortBy(fn ($row) => $row['membership']->user->name)
                ->map(fn ($row) => [
                    'id' => $row['membership']->id,
                    'name' => $row['membership']->user->name,
                    'suggested' => self::suggested($row['balance']),
                    'summary' => $row['balance']->summary(),
                ])->values()->all(),
        ];
    }

    /** Le montant proposé à l'encaissement : retard (ou reste de la prochaine échéance) + pénalités. */
    public static function suggested(Balance $balance): int
    {
        $cotisation = $balance->late() > 0 ? $balance->late() : $balance->perPeriod - $balance->paidOnNext;

        return $cotisation + $balance->penalties;
    }
}
