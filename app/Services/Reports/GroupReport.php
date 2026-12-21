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
            ->whereIn('type', [
                OperationType::Cotisation, OperationType::SupplementCommission, OperationType::Versement, OperationType::Commission,
                OperationType::Penalite, OperationType::PaiementPenalite, OperationType::CaisseEntree, OperationType::CaisseSortie,
            ])
            ->when($from, fn ($q) => $q->whereDate('paid_on', '>=', $from->toDateString()))
            ->whereDate('paid_on', '<=', $to->toDateString())
            ->with('turn')
            ->get();

        $sum = fn ($ops, OperationType $type) => (int) $ops->where('type', $type)->sum('amount_fcfa');

        $memberships = $group->memberships()->with('user', 'group')->get()
            // Un membre désactivé n'apparaît que s'il a des opérations sur la période.
            ->filter(fn ($m) => $m->active || $operations->contains('membership_id', $m->id))
            ->sortBy('user.name');

        $balances = $this->ledger->balances($memberships->where('active', true), $to);

        $rows = $memberships->map(function ($m) use ($operations, $sum, $balances) {
            $mine = $operations->where('membership_id', $m->id);
            $balance = $balances[$m->id] ?? null;

            return [
                'name' => $m->user->name,
                'shares' => $m->shares,
                'active' => $m->active,
                'cotisations' => $sum($mine, OperationType::Cotisation),
                'supplements' => $sum($mine, OperationType::SupplementCommission),
                // Pénalités appliquées sur la période (automatiques et manuelles, hors annulées).
                'penalites' => $sum($mine, OperationType::Penalite),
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
            // Caisse sociale (F-14) : ce qui est entré et sorti pendant la période.
            'social_fund' => $group->rule('social_fund_enabled') ? [
                'in' => $sum($operations, OperationType::CaisseEntree),
                'out' => $sum($operations, OperationType::CaisseSortie),
            ] : null,
            'totals' => [
                'cotisations' => (int) $rows->sum('cotisations'),
                'supplements' => (int) $rows->sum('supplements'),
                'penalites' => (int) $rows->sum('penalites'),
                'penalites_payees' => $sum($operations, OperationType::PaiementPenalite),
                'versements' => (int) $rows->sum('versements'),
                'commissions' => (int) $rows->sum('commissions'),
                'late' => (int) $rows->sum('late'),
                'late_members' => $rows->where('late', '>', 0)->count(),
            ],
        ];
    }
}
