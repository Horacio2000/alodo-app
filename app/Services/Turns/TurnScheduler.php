<?php

namespace App\Services\Turns;

use App\Enums\GroupType;
use App\Models\Cycle;
use App\Models\Group;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Ledger\PeriodSchedule;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Ordre des tours et calendrier d'une tontine rotative (F-07, RM-05, RM-07).
 *
 * Chaque MAIN reçoit un tour : un membre à 2 mains apparaît 2 fois dans l'ordre.
 * Le tour n°1 tombe à la date de début du groupe, puis un tour par période.
 */
class TurnScheduler
{
    /**
     * @param  list<int>|null  $order  ids d'adhésions dans l'ordre voulu (ordre manuel),
     *                                 ou null pour un tirage au sort.
     */
    public function generate(Group $group, ?array $order, User $actor): Cycle
    {
        if ($group->type !== GroupType::Rotative) {
            throw new DomainException('Les tours ne concernent que les tontines rotatives.');
        }

        // Une "main" = un emplacement. [12, 12, 15] = l'adhésion 12 a 2 mains, la 15 en a 1.
        $slots = $group->activeMemberships()->orderBy('id')->get()
            ->flatMap(fn ($m) => array_fill(0, $m->shares, $m->id))
            ->values()
            ->all();

        if (count($slots) < 2) {
            throw new DomainException('Il faut au moins deux mains pour tirer les tours.');
        }

        $mode = $order === null ? 'tirage' : 'manuel';

        if ($order === null) {
            $order = $this->shuffle($slots);
        } elseif (! $this->sameSlots($order, $slots)) {
            throw new DomainException('Chaque membre doit apparaître autant de fois qu\'il a de mains.');
        }

        return DB::transaction(function () use ($group, $order, $actor, $mode) {
            $this->deleteDraftCycle($group);

            $dates = PeriodSchedule::dueDates($group->starts_on, $group->frequency, count($order));
            $cycle = $group->cycles()->create([
                'number' => ((int) $group->cycles()->max('number')) + 1,
                'starts_on' => $dates[0],
                'ends_on' => end($dates),
            ]);

            foreach ($order as $i => $membershipId) {
                $cycle->turns()->create([
                    'membership_id' => $membershipId,
                    'position' => $i + 1,
                    'due_on' => $dates[$i],
                ]);
            }

            AuditLogger::record('turns.generated', $actor, $group->id, [
                'cycle_id' => $cycle->id,
                'mode' => $mode,
                'order' => $order,
            ]);

            return $cycle;
        });
    }

    /**
     * RM-07 : l'ordre est fixé avant le premier tour. On peut donc refaire le tirage
     * tant que le cycle n'a pas commencé et qu'aucune cagnotte n'a été versée.
     */
    public function canRegenerate(Group $group): bool
    {
        $cycle = $group->currentCycle();

        return $cycle === null
            || ($cycle->starts_on->isFuture() && ! $cycle->turns()->whereNotNull('paid_out_at')->exists());
    }

    private function deleteDraftCycle(Group $group): void
    {
        $cycle = $group->currentCycle();
        if ($cycle === null) {
            return;
        }
        if (! $this->canRegenerate($group)) {
            throw new DomainException('Le cycle a commencé : l\'ordre des tours ne peut plus être changé (RM-07).');
        }
        $cycle->turns()->delete();
        $cycle->delete();
    }

    /** Mélange de Fisher-Yates avec random_int (générateur sûr) : un tirage vraiment équitable. */
    private function shuffle(array $items): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    private function sameSlots(array $order, array $slots): bool
    {
        $order = array_map('intval', $order);
        sort($order);
        sort($slots);

        return $order === $slots;
    }
}
