<?php

namespace App\Contracts;

interface GeocoderInterface
{
    /**
     * Search places/neighborhoods matching the given text query.
     *
     * @return array<int, array{
     *     label: string,
     *     latitude: float,
     *     longitude: float,
     *     quartier: string|null,
     *     commune: string|null,
     *     departement: string|null
     * }>
     */
    public function search(string $query, ?string $countryCode = 'bj'): array;

    /**
     * Reverse-geocode coordinates into structured neighborhood/city details.
     *
     * @return array{
     *     label: string,
     *     quartier: string|null,
     *     commune: string|null,
     *     departement: string|null
     * }|null
     */
    public function reverse(float $latitude, float $longitude): ?array;
}
