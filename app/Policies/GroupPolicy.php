<?php

namespace App\Policies;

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
}
