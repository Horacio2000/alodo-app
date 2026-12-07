<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Mutuelle;
use App\Models\User;

/**
 * Droits dans un groupe (NF-11) : on vérifie toujours l'appartenance ET le rôle.
 */
class GroupPolicy
{
    /** RM-19 : on ne voit que les groupes dont on est membre actif. */
    public function view(User $user, Group $group): bool
    {
        return $user->roleIn($group) !== null;
    }

    /**
     * RM-30 : rattacher ou détacher un groupe d'une Mutuelle.
     * Il faut être président du groupe, ET responsable de la Mutuelle concernée :
     * - de l'ancienne Mutuelle, si le groupe en quitte une ;
     * - de la nouvelle, si le groupe en rejoint une.
     */
    public function changeMutuelle(User $user, Group $group, ?Mutuelle $target = null): bool
    {
        if (! $user->isPresidentOf($group)) {
            return false;
        }

        if ($group->mutuelle_id !== null && $group->mutuelle?->owner_user_id !== $user->id) {
            return false;
        }

        return $target === null || $user->owns($target);
    }

    /** F-05 : ajouter, modifier, désactiver des membres (président et trésorier). */
    public function manageMembers(User $user, Group $group): bool
    {
        return in_array($user->roleIn($group), [Role::President, Role::Tresorier], true);
    }

    /** F-06 : attribuer un rôle (président seulement). */
    public function assignRoles(User $user, Group $group): bool
    {
        return $user->isPresidentOf($group);
    }

    /** F-07 : tirer l'ordre des tours (président seulement). */
    public function manageTurns(User $user, Group $group): bool
    {
        return $user->isPresidentOf($group);
    }

    /**
     * F-25, RM-23 : saisir ou modifier la commission. Le président décide seul, sans vote ;
     * il peut la faire percevoir par un trésorier qu'il désigne.
     */
    public function updateCommission(User $user, Group $group): bool
    {
        return $user->isPresidentOf($group);
    }

    /** F-19 : exporter le bilan (président et trésorier). */
    public function exportReport(User $user, Group $group): bool
    {
        return in_array($user->roleIn($group), [Role::President, Role::Tresorier], true);
    }

    /** F-09 à F-11 : saisir et annuler des cotisations (trésorier, et président qui a ses droits). */
    public function recordOperations(User $user, Group $group): bool
    {
        return in_array($user->roleIn($group), [Role::President, Role::Tresorier], true);
    }

    /**
     * RM-32 / US-05 : la liste des membres et leurs soldes. Les gestionnaires la voient toujours ;
     * un simple membre seulement si le groupe l'a autorisé (règle balances_visible_to_members).
     */
    public function viewMembers(User $user, Group $group): bool
    {
        return $this->manageMembers($user, $group)
            || ($this->view($user, $group) && $group->rule('balances_visible_to_members', false));
    }

    /** Modifier les règles du groupe : pénalités, délai de grâce, caisse sociale (président). */
    public function updateRules(User $user, Group $group): bool
    {
        return $user->isPresidentOf($group);
    }

    /** F-21 : consulter et payer l'abonnement du groupe (président, cahier des charges section 4). */
    public function manageSubscription(User $user, Group $group): bool
    {
        return $user->isPresidentOf($group);
    }

    /** F-20 : le journal des actions est consultable par le président. */
    public function viewJournal(User $user, Group $group): bool
    {
        return $user->isPresidentOf($group);
    }
}
