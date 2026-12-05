<?php

namespace App\Services\Commission;

use App\Models\Cycle;
use App\Models\Group;
use App\Models\RuleChange;
use Illuminate\Support\Collection;

/**
 * Quelle commission vaut pour quel tour (RM-27) ?
 *
 * Chaque modification est rangée dans rule_changes avec le tour à partir duquel elle compte.
 * Pour un tour donné, on prend la dernière modification déjà entrée en vigueur ;
 * s'il n'y en a pas, l'ancienne valeur de la toute première modification ;
 * et s'il n'y a jamais eu de modification, la règle du groupe.
 */
class CommissionSchedule
{
    /** @var array<int, Collection<int, RuleChange>> petit cache par groupe, le temps d'une requête */
    private array $changes = [];

    public function ruleFor(Group $group, int $cycleNumber, int $position): CommissionRule
    {
        $key = RuleChange::turnKey($cycleNumber, $position);
        $changes = $this->changes($group);

        $applied = $changes->filter(fn (RuleChange $c) => $c->effectiveKey() <= $key)->last();
        if ($applied !== null) {
            return CommissionRule::fromArray($applied->new_rules['commission'] ?? null);
        }
        if ($changes->isNotEmpty()) {
            return CommissionRule::fromArray($changes->first()->old_rules['commission'] ?? null);
        }

        return CommissionRule::fromArray($group->rule('commission'));
    }

    /** La commission du tour en cours (celle qui s'applique en ce moment). */
    public function current(Group $group): CommissionRule
    {
        ['cycle' => $cycle, 'turn' => $turn] = $this->currentTurn($group);

        return $this->ruleFor($group, $cycle, $turn);
    }

    /**
     * Le tour « en cours » : le premier dont la cagnotte n'est pas encore versée.
     * Avant le début du cycle (ou sans tours tirés), c'est le tour n°1.
     *
     * @return array{cycle: int, turn: int}
     */
    public function currentTurn(Group $group): array
    {
        $cycle = $group->currentCycle();
        if ($cycle === null) {
            return ['cycle' => ((int) $group->cycles()->max('number')) + 1, 'turn' => 1];
        }

        $open = $cycle->turns()->whereNull('paid_out_at')->orderBy('position')->first();

        return $open === null
            ? ['cycle' => $cycle->number + 1, 'turn' => 1]
            : ['cycle' => $cycle->number, 'turn' => $open->position];
    }

    /**
     * Une modification faite maintenant s'applique à partir de quel tour ?
     * Jamais au tour en cours (RM-20, RM-27) : au suivant. Exception : si le cycle
     * n'a pas commencé, aucun tour n'est en cours, donc elle s'applique dès le tour n°1.
     *
     * @return array{cycle: int, turn: int}
     */
    public function nextEffectiveTurn(Group $group): array
    {
        $cycle = $group->currentCycle();
        if ($cycle === null || $this->notStarted($cycle)) {
            return $this->currentTurn($group);
        }

        $current = $this->currentTurn($group);

        return ['cycle' => $current['cycle'], 'turn' => $current['turn'] + 1];
    }

    /** Une modification décidée mais pas encore en vigueur, s'il y en a une. */
    public function pending(Group $group): ?RuleChange
    {
        ['cycle' => $cycle, 'turn' => $turn] = $this->currentTurn($group);
        $now = RuleChange::turnKey($cycle, $turn);

        return $this->changes($group)->filter(fn (RuleChange $c) => $c->effectiveKey() > $now)->last();
    }

    /** @return Collection<int, RuleChange> */
    public function history(Group $group): Collection
    {
        return $this->changes($group);
    }

    public function forget(Group $group): void
    {
        unset($this->changes[$group->id]);
    }

    private function notStarted(Cycle $cycle): bool
    {
        return $cycle->starts_on->isFuture() && ! $cycle->turns()->whereNotNull('paid_out_at')->exists();
    }

    /** @return Collection<int, RuleChange> */
    private function changes(Group $group): Collection
    {
        return $this->changes[$group->id] ??= RuleChange::where('group_id', $group->id)
            ->where('rule', 'commission')
            ->with('author')
            ->orderBy('id')
            ->get();
    }
}
