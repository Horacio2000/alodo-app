<?php

namespace Database\Factories;

use App\Enums\Frequency;
use App\Enums\GroupType;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Group> */
class GroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Tontine '.fake()->unique()->word(),
            'type' => GroupType::Rotative,
            'amount_fcfa' => 5000,
            'frequency' => Frequency::Mensuelle,
            'starts_on' => now()->addWeek()->toDateString(),
            'rules' => GroupType::Rotative->defaultRules(),
        ];
    }
}
