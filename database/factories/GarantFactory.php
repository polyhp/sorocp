<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Garant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Garant>
 */
class GarantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'telephone' => fake()->numerify('+229 01 ## ## ## ##'),
            'cip' => fake()->unique()->numerify('CIP##########'),
        ];
    }
}
