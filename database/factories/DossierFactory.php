<?php

namespace Database\Factories;

use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\MotoThermiq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dossier>
 */
class DossierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'numero' => sprintf('SP-%s-%04d', now()->format('Y'), fake()->unique()->numberBetween(1, 9999)),
            'client_id' => Client::factory(),
            'garant_id' => Garant::factory(),
            'moto_thermiq_id' => MotoThermiq::factory(),
            'possede_moto_thermiq' => true,
            'a_droit_taxi' => true,
            'statut' => DossierStatut::Soumis,
            'soumis_at' => now(),
        ];
    }
}
