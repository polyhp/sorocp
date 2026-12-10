<?php

namespace Database\Factories;

use App\Models\Localisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Localisation>
 */
class LocalisationFactory extends Factory
{
    /**
     * Real coordinates from Cotonou, Abomey-Calavi, and Porto-Novo.
     *
     * @var list<array{lat: float, lng: float, quartier: string, commune: string, departement: string, repere: string}>
     */
    private const BENIN_SPOTS = [
        ['lat' => 6.3556200, 'lng' => 2.4041800, 'quartier' => 'Cadjèhoun', 'commune' => 'Cotonou', 'departement' => 'Littoral', 'repere' => 'Derrière l\'hôtel Bénin Marina, portail vert'],
        ['lat' => 6.3694500, 'lng' => 2.4417200, 'quartier' => 'Akpakpa Dodomè', 'commune' => 'Cotonou', 'departement' => 'Littoral', 'repere' => 'À 150 m du carrefour Sacré-Cœur'],
        ['lat' => 6.3578900, 'lng' => 2.3642100, 'quartier' => 'Fidjrossè Kpota', 'commune' => 'Cotonou', 'departement' => 'Littoral', 'repere' => 'En face de la pharmacie Fidjrossè'],
        ['lat' => 6.4018400, 'lng' => 2.3456100, 'quartier' => 'Godomey Togoudo', 'commune' => 'Abomey-Calavi', 'departement' => 'Atlantique', 'repere' => 'Derrière le marché de Godomey'],
        ['lat' => 6.4472100, 'lng' => 2.3531400, 'quartier' => 'Tankpè', 'commune' => 'Abomey-Calavi', 'departement' => 'Atlantique', 'repere' => 'Près du carrefour IITA, maison à étage blanc'],
        ['lat' => 6.4968500, 'lng' => 2.6035900, 'quartier' => 'Ouando', 'commune' => 'Porto-Novo', 'departement' => 'Ouémé', 'repere' => 'À côté du marché Ouando, rue pavée'],
        ['lat' => 6.4793200, 'lng' => 2.6214800, 'quartier' => 'Djassin', 'commune' => 'Porto-Novo', 'departement' => 'Ouémé', 'repere' => 'Face à l\'école primaire publique Djassin'],
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $spot = fake()->randomElement(self::BENIN_SPOTS);

        return [
            'latitude' => $spot['lat'] + (fake()->numberBetween(-50, 50) / 100000),
            'longitude' => $spot['lng'] + (fake()->numberBetween(-50, 50) / 100000),
            'precision_metres' => fake()->numberBetween(5, 25),
            'quartier' => $spot['quartier'],
            'commune' => $spot['commune'],
            'departement' => $spot['departement'],
            'point_de_repere' => $spot['repere'],
            'adresse_libre' => "{$spot['quartier']}, {$spot['commune']}",
            'source' => 'GPS',
            'captured_at' => now(),
        ];
    }
}
