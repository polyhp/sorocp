<?php

namespace Database\Factories;

use App\Enums\MotoElectriqueStatut;
use App\Models\MotoElectrique;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MotoElectrique>
 */
class MotoElectriqueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'marque' => 'SPIRO',
            'modele' => fake()->randomElement(['SPIRO Commando', 'SPIRO Ekon', 'SPIRO Gen-2']),
            'numero_chassis' => strtoupper(fake()->unique()->bothify('SP-CH-######??')),
            'numero_moteur' => strtoupper(fake()->unique()->bothify('SP-MOT-#####')),
            'immatriculation' => strtoupper(fake()->unique()->bothify('EL-####-RB')),
            'statut' => MotoElectriqueStatut::Disponible,
        ];
    }
}
