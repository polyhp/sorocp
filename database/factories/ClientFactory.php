<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'date_naissance' => fake()->dateTimeBetween('-55 years', '-20 years')->format('Y-m-d'),
            'telephone' => fake()->numerify('+229 01 ## ## ## ##'),
            'cip' => fake()->unique()->numerify('CIP##########'),
        ];
    }
}
