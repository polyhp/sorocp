<?php

namespace Database\Seeders;

use App\Enums\MotoElectriqueStatut;
use App\Models\MotoElectrique;
use Illuminate\Database\Seeder;

class DemoBeninSeeder extends Seeder
{
    /**
     * Seed realistic initial SPIRO electric motorcycle stock for Cotonou / Calavi / Porto-Novo operations.
     */
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $stock = [
            ['marque' => 'SPIRO', 'modele' => 'SPIRO Commando', 'numero_chassis' => 'SP-BJ-2026-001', 'numero_moteur' => 'MOT-EL-001', 'immatriculation' => 'EL-1001-RB', 'statut' => MotoElectriqueStatut::Disponible],
            ['marque' => 'SPIRO', 'modele' => 'SPIRO Ekon', 'numero_chassis' => 'SP-BJ-2026-002', 'numero_moteur' => 'MOT-EL-002', 'immatriculation' => 'EL-1002-RB', 'statut' => MotoElectriqueStatut::Disponible],
            ['marque' => 'SPIRO', 'modele' => 'SPIRO Gen-2', 'numero_chassis' => 'SP-BJ-2026-003', 'numero_moteur' => 'MOT-EL-003', 'immatriculation' => 'EL-1003-RB', 'statut' => MotoElectriqueStatut::Disponible],
        ];

        foreach ($stock as $item) {
            MotoElectrique::firstOrCreate(
                ['numero_chassis' => $item['numero_chassis']],
                $item
            );
        }
    }
}
