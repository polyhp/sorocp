<?php

namespace Database\Seeders;

use App\Models\ContractType;
use App\Models\ContractTypePriceHistory;
use Illuminate\Database\Seeder;

class ContractTypeSeeder extends Seeder
{
    /**
     * Seed the 3 leasing contract durations (9, 12, 15 months).
     * NOTE: Daily prices and paying days below are TEST VALUES to be configured by an admin
     * under Paramètres > Types de contrat before production use.
     */
    public function run(): void
    {
        $testDefaults = [
            [
                'code' => '9_MOIS',
                'libelle' => 'Contrat 9 mois',
                'duree_mois' => 9,
                'jours_payants' => 234, // Valeur de test (9 x 26 jours payants hors dimanches)
                'prix_journalier_actuel' => 3500, // VALEUR DE TEST uniquement (FCFA/jour)
            ],
            [
                'code' => '12_MOIS',
                'libelle' => 'Contrat 12 mois',
                'duree_mois' => 12,
                'jours_payants' => 312, // Valeur de test (12 x 26 jours payants hors dimanches)
                'prix_journalier_actuel' => 3000, // VALEUR DE TEST uniquement (FCFA/jour)
            ],
            [
                'code' => '15_MOIS',
                'libelle' => 'Contrat 15 mois',
                'duree_mois' => 15,
                'jours_payants' => 390, // Valeur de test (15 x 26 jours payants hors dimanches)
                'prix_journalier_actuel' => 2500, // VALEUR DE TEST uniquement (FCFA/jour)
            ],
        ];

        foreach ($testDefaults as $data) {
            $contractType = ContractType::firstOrCreate(
                ['code' => $data['code']],
                [...$data, 'est_actif' => true]
            );

            if ($contractType->wasRecentlyCreated) {
                ContractTypePriceHistory::create([
                    'contract_type_id' => $contractType->id,
                    'ancien_prix_journalier' => null,
                    'nouveau_prix_journalier' => $contractType->prix_journalier_actuel,
                    'date_effet' => now()->toDateString(),
                    'commentaire' => 'Initialisation valeur de test (à ajuster en paramétrage)',
                ]);
            }
        }
    }
}
