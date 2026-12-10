<?php

namespace App\Data;

use InvalidArgumentException;

final readonly class LocationData
{
    public function __construct(
        public float $latitude,
        public float $longitude,
        public string $pointDeRepere,
        public ?int $precisionMetres = null,
        public ?string $quartier = null,
        public ?string $commune = null,
        public ?string $departement = null,
        public ?string $adresseLibre = null,
        public string $source = 'CARTE',
    ) {
        if ($latitude < -90 || $latitude > 90) {
            throw new InvalidArgumentException('La latitude doit être comprise entre -90 et 90.');
        }

        if ($longitude < -180 || $longitude > 180) {
            throw new InvalidArgumentException('La longitude doit être comprise entre -180 et 180.');
        }

        if (trim($pointDeRepere) === '') {
            throw new InvalidArgumentException('Le point de repère est obligatoire.');
        }

        if (! in_array($source, ['GPS', 'CARTE', 'RECHERCHE'], true)) {
            throw new InvalidArgumentException('Source de localisation invalide.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            latitude: (float) ($data['latitude'] ?? 0),
            longitude: (float) ($data['longitude'] ?? 0),
            pointDeRepere: trim((string) ($data['point_de_repere'] ?? '')),
            precisionMetres: isset($data['precision_metres']) && $data['precision_metres'] !== '' ? (int) $data['precision_metres'] : null,
            quartier: isset($data['quartier']) ? trim((string) $data['quartier']) ?: null : null,
            commune: isset($data['commune']) ? trim((string) $data['commune']) ?: null : null,
            departement: isset($data['departement']) ? trim((string) $data['departement']) ?: null : null,
            adresseLibre: isset($data['adresse_libre']) ? trim((string) $data['adresse_libre']) ?: null : null,
            source: strtoupper((string) ($data['source'] ?? 'CARTE')),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'precision_metres' => $this->precisionMetres,
            'quartier' => $this->quartier,
            'commune' => $this->commune,
            'departement' => $this->departement,
            'point_de_repere' => $this->pointDeRepere,
            'adresse_libre' => $this->adresseLibre,
            'source' => $this->source,
        ];
    }

    public function hasLowAccuracyWarning(): bool
    {
        return $this->precisionMetres !== null && $this->precisionMetres > 100;
    }

    public function googleMapsUrl(): string
    {
        return sprintf(
            'https://www.google.com/maps/dir/?api=1&destination=%.7F,%.7F',
            $this->latitude,
            $this->longitude
        );
    }

    public function whatsappShareUrl(?string $label = null): string
    {
        $title = $label ? "{$label} — " : '';
        $place = collect([$this->quartier, $this->commune])->filter()->implode(', ');
        $text = trim("{$title}Point de repère : {$this->pointDeRepere}".($place !== '' ? " ({$place})" : '').' '.$this->googleMapsUrl());

        return 'https://wa.me/?text='.rawurlencode($text);
    }
}
