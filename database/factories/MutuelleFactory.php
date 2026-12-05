<?php

namespace Database\Factories;

use App\Models\Mutuelle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Mutuelle> */
class MutuelleFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Mutuelle '.fake()->unique()->lastName();

        return [
            'owner_user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(12),
            'rules_text' => "1. Chacun cotise à l'heure.\n2. Les retards sont pénalisés.",
        ];
    }
}
