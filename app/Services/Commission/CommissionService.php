<?php

namespace App\Services\Commission;

use App\Enums\GroupType;
use App\Enums\Role;
use App\Events\CommissionChanged;
use App\Models\Group;
use App\Models\RuleChange;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Saisir ou modifier la commission du responsable (F-25, RM-23, RM-27). */
class CommissionService
{
    public function __construct(private CommissionSchedule $schedule) {}

    public function update(Group $group, CommissionRule $new, User $actor): ?RuleChange
    {
        if ($group->type !== GroupType::Rotative) {
            throw new DomainException('La commission par tour concerne les tontines rotatives.');
        }

        if ($new->enabled) {
            // RM-28 / RM-22 : la commission va à un responsable, membre actif du groupe.
            $ok = $group->activeMemberships()
                ->whereKey($new->beneficiaryMembershipId)
                ->whereIn('role', [Role::President, Role::Tresorier])
                ->exists();
            if (! $ok) {
                throw new DomainException('La commission doit revenir au président ou à un trésorier du groupe.');
            }
        }

        $oldRules = $group->rules ?? [];
        if (CommissionRule::fromArray($oldRules['commission'] ?? null)->toArray() === $new->toArray()) {
            return null; // rien n'a changé : pas de ligne d'historique inutile
        }

        return DB::transaction(function () use ($group, $new, $actor, $oldRules) {
            $effective = $this->schedule->nextEffectiveTurn($group);
            $newRules = array_merge($oldRules, ['commission' => $new->toArray()]);

            $change = RuleChange::create([
                'group_id' => $group->id,
                'rule' => 'commission',
                'old_rules' => $oldRules,
                'new_rules' => $newRules,
                'effective_cycle' => $effective['cycle'],
                'effective_turn' => $effective['turn'],
                'changed_by' => $actor->id,
            ]);

            // groups.rules garde toujours la DERNIÈRE valeur décidée : c'est elle qu'on montre
            // aux futurs membres. Le calcul d'un tour, lui, passe par CommissionSchedule.
            $group->update(['rules' => $newRules]);
            $this->schedule->forget($group);

            AuditLogger::record('commission.updated', $actor, $group->id, [
                'rule_change_id' => $change->id,
                'old' => $oldRules['commission'] ?? null,
                'new' => $new->toArray(),
                'effective_turn' => $effective,
            ]);

            CommissionChanged::dispatch($group, $change);

            return $change;
        });
    }
}
