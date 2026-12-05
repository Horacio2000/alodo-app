<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Fabrique de faux utilisateurs pour les tests : User::factory()->create().
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            // Numéro béninois valide et unique : +22901 suivi de 8 chiffres.
            'phone' => '+22901'.fake()->unique()->numerify('9#######'),
            'phone_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }
}
