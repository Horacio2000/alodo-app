<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les tests n'ont pas besoin des fichiers CSS/JS compilés par Vite.
        $this->withoutVite();
    }

    /** Petit raccourci : inscrit $user dans $group avec le rôle donné. */
    protected function joinGroup(User $user, Group $group, Role $role = Role::Membre): Membership
    {
        return Membership::factory()->create([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'role' => $role,
        ]);
    }
}
