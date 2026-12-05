<?php

namespace App\Services\Stats;

use App\Enums\OperationType;
use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Models\User;
use App\Services\Ledger\MemberLedger;
use App\Services\Ledger\Punctuality;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Statistiques du responsable (F-28, RM-34, specs 4.5).
 *
 * Tout est calculé à partir du journal d'opérations, sur les seuls groupes où la personne
 * est présidente ou trésorière, sans les opérations annulées.
 * Résultat gardé 10 minutes en cache ; la clé contient le numéro de la dernière opération,
 * donc toute nouvelle opération donne une nouvelle clé (le cache est « invalidé » tout seul).
 */
class ManagerStats
{
    public function __construct(private MemberLedger $ledger) {}

    /** @return Collection<int, Group> */
    public function managedGroups(User $user): Collection
    {
        return Group::whereHas('memberships', fn ($q) => $q
            ->where('user_id', $user->id)
            ->where('active', true)
            ->whereIn('role', [Role::President, Role::Tresorier]))
            ->with('mutuelle')
            ->orderBy('name')
            ->get();
    }

    public function for(User $user): ?array
    {
        $groups = $this->managedGroups($user);
        if ($groups->isEmpty()) {
            return null;
        }

        $lastOperation = (int) Operation::whereIn('group_id', $groups->pluck('id'))->max('id');
        $key = "manager-stats:{$user->id}:{$lastOperation}:".today()->toDateString();

        return Cache::remember($key, now()->addMinutes(10), fn () => $this->compute($user, $groups));
    }

    private function compute(User $user, Collection $groups): array
    {
        $today = CarbonImmutable::today();
        $groupIds = $groups->pluck('id');

        // Gains : les commissions perçues par CETTE personne (RM-28, RM-34).
        $commissions = Operation::whereIn('group_id', $groupIds)
            ->where('type', OperationType::Commission)
            ->notCancelled()
            ->whereHas('membership', fn ($q) => $q->where('user_id', $user->id))
            ->get(['group_id', 'turn_id', 'amount_fcfa', 'paid_on']);

        $months = collect(range(5, 0))->map(fn ($i) => $today->startOfMonth()->subMonthsNoOverflow($i));
        $byMonth = $months->map(fn ($m) => [
            'label' => $m->translatedFormat('M Y'),
            'amount' => (int) $commissions->filter(fn ($op) => $op->paid_on->isSameMonth($m))->sum('amount_fcfa'),
        ])->all();

        $byGroup = $groups->map(function (Group $group) use ($commissions) {
            $mine = $commissions->where('group_id', $group->id);
            $cycleTurns = $group->currentCycle()?->turns()->pluck('id') ?? collect();

            return [
                'name' => $group->name,
                'mutuelle' => $group->mutuelle?->name,
                'cycle' => (int) $mine->whereIn('turn_id', $cycleTurns)->sum('amount_fcfa'),
                'total' => (int) $mine->sum('amount_fcfa'),
            ];
        })->values()->all();

        $byMutuelle = collect($byGroup)
            ->groupBy(fn ($row) => $row['mutuelle'] ?? 'Sans Mutuelle')
            ->map(fn ($rows, $name) => ['name' => $name, 'total' => (int) $rows->sum('total')])
            ->sortByDesc('total')
            ->values()
            ->all();

        // Ponctualité et retards : membre par membre, avec le même calcul que les soldes.
        $onTime = 0;
        $counted = 0;
        $lateMembers = 0;
        $lateAmount = 0;
        $memberships = Membership::whereIn('group_id', $groupIds)->where('active', true)->with('group')->get();

        foreach ($memberships as $membership) {
            $balance = $this->ledger->balance($membership);
            if ($balance->isLate()) {
                $lateMembers++;
                $lateAmount += $balance->late();
            }

            $dates = $this->ledger->dueDates($membership, $balance->paid);
            $payments = $membership->validPayments()->get(['paid_on', 'amount_fcfa'])
                ->map(fn ($op) => [CarbonImmutable::parse($op->paid_on), $op->amount_fcfa])->all();
            $result = Punctuality::count(
                $this->ledger->periodAmounts($membership, count($dates)),
                $dates,
                $payments,
                (int) $membership->group->rule('grace_days', 0),
                $today,
            );
            $onTime += $result['on_time'];
            $counted += $result['counted'];
        }

        $collected = Operation::whereIn('group_id', $groupIds)->where('type', OperationType::Cotisation)->notCancelled();

        return [
            'by_month' => $byMonth,
            'by_group' => $byGroup,
            'by_mutuelle' => $byMutuelle,
            'total_commission' => (int) $commissions->sum('amount_fcfa'),
            'on_time_rate' => $counted > 0 ? (int) round($onTime * 100 / $counted) : null,
            'on_time_counted' => $counted,
            'late_members' => $lateMembers,
            'late_amount' => $lateAmount,
            'collected_total' => (int) (clone $collected)->sum('amount_fcfa'),
            'collected_month' => (int) (clone $collected)->whereDate('paid_on', '>=', $today->startOfMonth()->toDateString())->whereDate('paid_on', '<=', $today->endOfMonth()->toDateString())->sum('amount_fcfa'),
        ];
    }
}
