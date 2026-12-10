<?php

namespace App\Services;

use App\Contracts\GeocoderInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NominatimGeocoder implements GeocoderInterface
{
    private const BASE_URL = 'https://nominatim.openstreetmap.org';

    public function search(string $query, ?string $countryCode = 'bj'): array
    {
        $clean = mb_strtolower(trim($query));
        if (mb_strlen($clean) < 2) {
            return [];
        }

        $cacheKey = 'soroc:geo:search:'.md5($clean.'|'.($countryCode ?? ''));

        try {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable) {
        }

        $response = Http::timeout(5)
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => 'SOROC-P/1.0 (https://soroc.bj)',
                'Accept-Language' => 'fr',
            ])
            ->get(self::BASE_URL.'/search', array_filter([
                'q' => $query,
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'limit' => 6,
                'countrycodes' => $countryCode,
            ]));

        if (! $response->successful()) {
            return [];
        }

        $results = collect($response->json() ?? [])
            ->map(function (array $item): array {
                $address = $item['address'] ?? [];

                return [
                    'label' => (string) ($item['display_name'] ?? ''),
                    'latitude' => round((float) ($item['lat'] ?? 0), 7),
                    'longitude' => round((float) ($item['lon'] ?? 0), 7),
                    'quartier' => $this->extractQuartier($address),
                    'commune' => $this->extractCommune($address),
                    'departement' => isset($address['state']) ? (string) $address['state'] : null,
                ];
            })
            ->values()
            ->all();

        try {
            Cache::put($cacheKey, $results, now()->addHours(24));
        } catch (\Throwable) {
        }

        return $results;
    }

    public function reverse(float $latitude, float $longitude): ?array
    {
        $latRounded = round($latitude, 5);
        $lngRounded = round($longitude, 5);
        $cacheKey = "soroc:geo:reverse:{$latRounded}:{$lngRounded}";

        try {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable) {
        }

        $response = Http::timeout(5)
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => 'SOROC-P/1.0 (https://soroc.bj)',
                'Accept-Language' => 'fr',
            ])
            ->get(self::BASE_URL.'/reverse', [
                'lat' => $latitude,
                'lon' => $longitude,
                'format' => 'jsonv2',
                'addressdetails' => 1,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();
        if (! is_array($data) || empty($data['address'])) {
            return null;
        }

        $address = $data['address'];
        $resolved = [
            'label' => (string) ($data['display_name'] ?? ''),
            'quartier' => $this->extractQuartier($address),
            'commune' => $this->extractCommune($address),
            'departement' => isset($address['state']) ? (string) $address['state'] : null,
        ];

        try {
            Cache::put($cacheKey, $resolved, now()->addHours(24));
        } catch (\Throwable) {
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function extractQuartier(array $address): ?string
    {
        foreach (['suburb', 'neighbourhood', 'quarter', 'city_district', 'village', 'hamlet'] as $key) {
            if (! empty($address[$key])) {
                return (string) $address[$key];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function extractCommune(array $address): ?string
    {
        foreach (['city', 'town', 'municipality', 'county'] as $key) {
            if (! empty($address[$key])) {
                return (string) $address[$key];
            }
        }

        return null;
    }
}
