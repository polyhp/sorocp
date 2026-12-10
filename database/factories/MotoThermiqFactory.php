<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\MotoThermiq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MotoThermiq>
 */
class MotoThermiqFactory extends Factory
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
            'modele' => fake()->randomElement(['Thermiq Boxer BM 125', 'Thermiq Boxer BM 150']),
            'immatriculation' => fake()->unique()->bothify('BJ-####-RB'),
            'numero_chassis' => strtoupper(fake()->unique()->numerify('CH-BJ-########')),
            'etat_acquisition' => fake()->randomElement(['premiere_main', 'deuxieme_main']),
            'carte_grise_images' => ['cartes-grises/2026/sample.jpg'],
        ];
    }
}
