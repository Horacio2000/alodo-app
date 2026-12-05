<?php

namespace App\Services\Reports;

use App\Enums\OperationType;
use App\Models\Group;
use App\Models\Operation;
use App\Services\Ledger\MemberLedger;
use Carbon\CarbonImmutable;

/**
 * Le bilan d'un groupe (F-19, US-06), pour une période.
 *
 * Il lit le MÊME journal d'opérations et utilise le MÊME calcul de solde (MemberLedger)
 * que le tableau de bord : c'est ce qui garantit des totaux identiques (US-06, US-09).
 * Rien n'est recopié ni stocké : le bilan est recalculé à chaque export.
 */
class GroupReport
{
    public function __construct(private MemberLedger $ledger) {}

    /**
     * @param  CarbonImmutable|null  $from  null = depuis le début du groupe
     * @param  CarbonImmutable  $to  date de fin (incluse) ; les soldes sont calculés à cette date
     */
    public function build(Group $group, ?CarbonImmutable $from, CarbonImmutable $to): array
    {
        $operations = Operation::where('group_id', $group->id)
            ->notCancelled()
            ->whereIn('type', [OperationType::Cotisation, OperationType::SupplementCommission, OperationType::Versement, OperationType::Commission])
            ->when($from, fn ($q) => $q->whereDate('paid_on', '>=', $from->toDateString()))
            ->whereDate('paid_on', '<=', $to->toDateString())
            ->with('turn')
            ->get();

        $sum = fn ($ops, OperationType $type) => (int) $ops->where('type', $type)->sum('amount_fcfa');

        $memberships = $group->memberships()->with('user', 'group')->get()
            // Un membre désactivé n'apparaît que s'il a des opérations sur la période.
            ->filter(fn ($m) => $m->active || $operations->contains('membership_id', $m->id))
            ->sortBy('user.name');

        $rows = $memberships->map(function ($m) use ($operations, $sum, $to) {
            $mine = $operations->where('membership_id', $m->id);
            $balance = $m->active ? $this->ledger->balance($m, $to) : null;

            return [
                'name' => $m->user->name,
                'shares' => $m->shares,
                'active' => $m->active,
                'cotisations' => $sum($mine, OperationType::Cotisation),
                'supplements' => $sum($mine, OperationType::SupplementCommission),
                // Les pénalités automatiques arrivent avec le calcul de nuit (F-12) : 0 pour l'instant.
                'penalites' => 0,
                'versements' => $sum($mine, OperationType::Versement),
                'commissions' => $sum($mine, OperationType::Commission),
                'late' => $balance?->late() ?? 0,
                'summary' => $balance?->summary() ?? 'Désactivé',
            ];
        })->values();

        $payouts = $operations->where('type', OperationType::Versement)->sortBy(fn ($op) => $op->turn?->position)
            ->map(fn ($op) => [
                'position' => $op->turn?->position,
                'name' => $memberships->firstWhere('id', $op->membership_id)?->user->name,
                'paid_on' => $op->paid_on,
                'net' => $op->amount_fcfa,
                'commission' => (int) $operations->where('type', OperationType::Commission)->where('related_id', $op->id)->sum('amount_fcfa'),
            ])->values();

        return [
            'group' => $group,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'payouts' => $payouts,
            'totals' => [
                'cotisations' => (int) $rows->sum('cotisations'),
                'supplements' => (int) $rows->sum('supplements'),
                'penalites' => 0,
                'versements' => (int) $rows->sum('versements'),
                'commissions' => (int) $rows->sum('commissions'),
                'late' => (int) $rows->sum('late'),
                'late_members' => $rows->where('late', '>', 0)->count(),
            ],
        ];
    }
}
