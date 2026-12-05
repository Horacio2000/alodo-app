<?php

namespace App\Policies;

use App\Models\Mutuelle;
use App\Models\User;

/**
 * Qui a le droit de faire quoi sur une Mutuelle (specs 4.4).
 *
 * Une "policy" Laravel regroupe les règles d'autorisation d'un modèle.
 * Laravel la trouve tout seul grâce à son nom : Mutuelle -> MutuellePolicy.
 * Dans un contrôleur : Gate::authorize('update', $mutuelle);
 *
 * La page publique /m/{slug} n'utilise pas cette policy : elle est ouverte à tous.
 */
class MutuellePolicy
{
    public function create(User $user): bool
    {
        return true; // tout responsable connecté peut créer une ou plusieurs Mutuelles (RM-29)
    }

    public function view(User $user, Mutuelle $mutuelle): bool
    {
        return $user->owns($mutuelle);
    }

    public function update(User $user, Mutuelle $mutuelle): bool
    {
        return $user->owns($mutuelle);
    }

    public function delete(User $user, Mutuelle $mutuelle): bool
    {
        return $user->owns($mutuelle);
    }
}
