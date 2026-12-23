<?php

namespace App\Services\Ledger;

use App\Enums\GroupType;
use App\Enums\OperationType;
use App\Models\Cycle;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Operation;
use App\Services\Commission\CommissionSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Fait le lien entre la base de données et les calculs purs (PeriodSchedule, BalanceCalculator)
 * pour UN membre : son solde, ses échéances, ce qu'a réglé un paiement.
 */
class MemberLedger
{
    /**
     * QA-09 : ce qui est commun à tous les membres d'un groupe (cycle en cours, nombre de tours),
     * gardé le temps d'un calcul groupé par balances(). Vide le reste du temps, pour ne jamais
     * servir une valeur périmée après un enregistrement.
     *
     * @var array<int, array{cycle: ?Cycle, turns: int}>
     */
    private array $groupContext = [];

    private bool $batching = false;

    public function __construct(private CommissionSchedule $commissions) {}

    /**
     * Les soldes de PLUSIEURS membres en un petit nombre de requêtes (QA-09).
     * Avant, chaque solde faisait 6 à 8 requêtes : 40 membres = plus de 300 requêtes.
     * Ici : une requête pour tous les paiements, une pour toutes les pénalités, une pour le cycle.
     *
     * @param  Collection<int, Membership>  $memberships
     * @return Collection<int, Balance> les soldes, rangés par id de membre (membership)
     */
    public function balances(Collection $memberships, ?CarbonInterface $today = null): Collection
    {
        if ($memberships->isEmpty()) {
            return collect();
        }

        $memberships->loadMissing('group');
        $ids = $memberships->pluck('id');
        $until = $today;

        // Les sommes par membre et par type, en UNE requête (GROUP BY au lieu d'une requête par membre).
        $sums = Operation::whereIn('membership_id', $ids)
            ->whereIn('type', [...OperationType::payments(), OperationType::Penalite, OperationType::PaiementPenalite])
            ->notCancelled()
            ->when($until, fn ($q) => $q->whereDate('paid_on', '<=', $until->toDateString()))
            ->selectRaw('membership_id, type, SUM(amount_fcfa) as total')
            ->groupBy('membership_id', 'type')
            ->get()
            ->groupBy('membership_id');

        return $this->batch(fn () => $memberships->mapWithKeys(function (Membership $m) use ($sums, $today) {
            $byType = ($sums[$m->id] ?? collect())->mapWithKeys(fn ($row) => [$row->type->value => (int) $row->total]);
            $paid = collect(OperationType::payments())->sum(fn ($type) => $byType[$type->value] ?? 0);
            $penalties = max(0, ($byType[OperationType::Penalite->value] ?? 0) - ($byType[OperationType::PaiementPenalite->value] ?? 0));

            return [$m->id => $this->compute($m, $today, $paid, $penalties)];
        }));
    }

    /**
     * Lance $work en gardant le cycle de chaque groupe en mémoire (une seule lecture par groupe).
     * À utiliser pour une boucle sur beaucoup de membres SANS enregistrement au milieu.
     *
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    public function batch(callable $work): mixed
    {
        if ($this->batching) {
            return $work();
        }

        $this->batching = true;
        try {
            return $work();
        } finally {
            $this->batching = false;
            $this->groupContext = [];
        }
    }

    /**
     * La forme utilisée par les listes des pages : [['membership' => …, 'balance' => …], …],
     * dans l'ordre reçu.
     *
     * @param  Collection<int, Membership>  $memberships
     * @return Collection<int, array{membership: Membership, balance: Balance}>
     */
    public function rows(Collection $memberships, ?CarbonInterface $today = null): Collection
    {
        $balances = $this->balances($memberships, $today);

        return $memberships->values()->map(fn (Membership $m) => ['membership' => $m, 'balance' => $balances[$m->id]]);
    }

    public function balance(Membership $membership, ?CarbonInterface $today = null): Balance
    {
        // Avec une date passée (bilan d'une période), on ne compte que les paiements faits jusqu'à elle.
        return $this->compute($membership, $today, $this->paid($membership, until: $today), $this->penaltyDue($membership, $today));
    }

    private function compute(Membership $membership, ?CarbonInterface $until, int $paid, int $penalties): Balance
    {
        $today = $until ?? now();
        $limit = $this->periodLimit($membership);
        $dates = $this->dueDates($membership, $paid);

        $dueCount = PeriodSchedule::dueCountAt($membership->group->starts_on, $membership->group->frequency, $today, $limit);

        $amounts = $this->periodAmounts($membership, count($dates));

        return BalanceCalculator::balance($amounts, $dates, $dueCount, $paid)
            ->withPenalties($penalties)
            ->withDueBeforeJoining($this->dueBeforeJoining($membership, $dates, $amounts, $dueCount))
            ->withDueOnToday($this->dueOnDay($dates, $amounts, $dueCount, $today));
    }

    /**
     * QA-21 : le montant de l'échéance qui tombe le jour $day (0 s'il n'y en a pas).
     *
     * @param  list<CarbonInterface>  $dates
     * @param  list<int>  $amounts
     */
    private function dueOnDay(array $dates, array $amounts, int $dueCount, CarbonInterface $day): int
    {
        $total = 0;
        foreach (array_slice($dates, 0, $dueCount) as $k => $dueOn) {
            if ($dueOn->isSameDay($day)) {
                $total += $amounts[$k] ?? 0;
            }
        }

        return $total;
    }

    /**
     * QA-07 : total des échéances arrivées qui tombaient AVANT l'arrivée du membre.
     *
     * @param  list<CarbonInterface>  $dates
     * @param  list<int>  $amounts
     */
    private function dueBeforeJoining(Membership $membership, array $dates, array $amounts, int $dueCount): int
    {
        if ($membership->joined_on === null) {
            return 0;
        }

        $total = 0;
        foreach (array_slice($dates, 0, $dueCount) as $k => $dueOn) {
            if ($dueOn->lt($membership->joined_on)) {
                $total += $amounts[$k] ?? 0;
            }
        }

        return $total;
    }

    /**
     * Pénalités restant à payer (F-12) : pénalités non annulées moins ce qui a déjà été payé
     * pour elles. Comme le reste, c'est CALCULÉ à partir du journal (RM-04).
     */
    public function penaltyDue(Membership $membership, ?CarbonInterface $until = null): int
    {
        $sum = fn (OperationType $type) => (int) $membership->operations()
            ->where('type', $type)
            ->notCancelled()
            ->when($until, fn ($q) => $q->whereDate('paid_on', '<=', $until->toDateString()))
            ->sum('amount_fcfa');

        return max(0, $sum(OperationType::Penalite) - $sum(OperationType::PaiementPenalite));
    }

    /** La part d'une cotisation qui a servi à payer des pénalités. */
    public function penaltyPaidOf(Operation $contribution): int
    {
        return (int) $contribution->related()
            ->where('type', OperationType::PaiementPenalite)
            ->notCancelled()
            ->sum('amount_fcfa');
    }

    /** Total payé pour les échéances (cotisations + suppléments), hors opérations annulées. */
    public function paid(Membership $membership, ?int $beforeOperationId = null, ?CarbonInterface $until = null): int
    {
        return (int) $membership->validPayments()
            ->when($beforeOperationId, fn ($q) => $q->where('id', '<', $beforeOperationId))
            ->when($until, fn ($q) => $q->whereDate('paid_on', '<=', $until->toDateString()))
            ->sum('amount_fcfa');
    }

    /**
     * Ce qu'a réglé une cotisation donnée (pour son reçu), en tenant compte
     * uniquement des paiements valides enregistrés AVANT elle.
     */
    public function allocation(Operation $contribution): array
    {
        $membership = $contribution->membership;
        $paidBefore = $this->paid($membership, $contribution->id);
        $amount = $contribution->amount_fcfa + $this->supplementOf($contribution);
        $dates = $this->dueDates($membership, $paidBefore + $amount);

        return BalanceCalculator::allocate($this->periodAmounts($membership, count($dates)), $dates, $paidBefore, $amount);
    }

    /** Le supplément de commission payé avec cette cotisation (RM-26). */
    public function supplementOf(Operation $contribution): int
    {
        return (int) $contribution->related()
            ->where('type', OperationType::SupplementCommission)
            ->notCancelled()
            ->sum('amount_fcfa');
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

    /** Ce que demande chaque échéance : cotisation + supplément de commission. @return list<int> */
    public function periodAmounts(Membership $membership, int $count): array
    {
        $parts = $this->periodParts($membership, $count);

        return array_map(fn ($c, $s) => $c + $s, $parts['cotisations'], $parts['supplements']);
    }

    /**
     * Pour chaque échéance n°k : la part cotisation (montant x mains, RM-01)
     * et la part supplément quand les membres supportent la commission (RM-24).
     * L'échéance n°k d'une tontine rotative correspond au tour n°k+1 du cycle.
     *
     * @return array{cotisations: list<int>, supplements: list<int>}
     */
    public function periodParts(Membership $membership, int $count): array
    {
        $group = $membership->group;
        $cotisation = $membership->amountPerPeriod();
        ['cycle' => $cycle, 'turns' => $totalShares] = $this->cycleOf($group);

        $cotisations = array_fill(0, $count, $cotisation);
        $supplements = array_fill(0, $count, 0);

        if ($cycle !== null && $totalShares > 0) {
            for ($k = 0; $k < $count; $k++) {
                $rule = $this->commissions->ruleFor($group, $cycle->number, $k + 1);
                if ($rule->paidByMembers()) {
                    $supplements[$k] = $rule->breakdown($group->amount_fcfa, $totalShares)->supplementPerShare * $membership->shares;
                }
            }
        }

        return ['cotisations' => $cotisations, 'supplements' => $supplements];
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

        return $this->cycleOf($membership->group)['turns'] ?: null;
    }

    /**
     * Le cycle en cours d'une tontine rotative et son nombre de tours (= de mains).
     * Gardé pendant un calcul groupé (balances), relu sinon.
     *
     * @return array{cycle: ?Cycle, turns: int}
     */
    private function cycleOf(Group $group): array
    {
        if (isset($this->groupContext[$group->id])) {
            return $this->groupContext[$group->id];
        }

        $cycle = $group->type === GroupType::Rotative ? $group->currentCycle() : null;
        $context = ['cycle' => $cycle, 'turns' => $cycle ? $cycle->turns()->count() : 0];

        if ($this->batching) {
            $this->groupContext[$group->id] = $context;
        }

        return $context;
    }
}
