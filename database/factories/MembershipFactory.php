<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Membership> */
class MembershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'user_id' => User::factory(),
            'role' => Role::Membre,
            'shares' => 1,
            'active' => true,
        ];
    }

    public function president(): static
    {
        return $this->state(['role' => Role::President]);
    }

    public function tresorier(): static
    {
        return $this->state(['role' => Role::Tresorier]);
    }
}
