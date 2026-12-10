<?php

namespace App\Models;

use App\Data\LocationData;
use App\Traits\Auditable;
use Database\Factories\LocalisationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Localisation extends Model
{
    /** @use HasFactory<LocalisationFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'localisations';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'localisable_type',
        'localisable_id',
        'latitude',
        'longitude',
        'coordinates',
        'precision_metres',
        'quartier',
        'commune',
        'departement',
        'point_de_repere',
        'adresse_libre',
        'source',
        'captured_at',
    ];

    protected $hidden = [
        'coordinates',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'precision_metres' => 'integer',
            'captured_at' => 'datetime',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return [
            'latitude',
            'longitude',
            'precision_metres',
            'quartier',
            'commune',
            'departement',
            'point_de_repere',
            'source',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $localisation): void {
            $lat = (float) $localisation->latitude;
            $lng = (float) $localisation->longitude;

            if ($localisation->coordinates === null || $localisation->isDirty(['latitude', 'longitude'])) {
                $localisation->coordinates = DB::raw(
                    sprintf("ST_PointFromText('POINT(%.7F %.7F)', 4326, 'axis-order=long-lat')", $lng, $lat)
                );
            }

            if ($localisation->captured_at === null) {
                $localisation->captured_at = now();
            }
        });
    }

    public function localisable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Compute accurate spherical distance in meters via MySQL 8 ST_Distance_Sphere,
     * falling back to Haversine if invoked outside MySQL.
     */
    public function distanceSphereMetersTo(float $otherLat, float $otherLng): int
    {
        try {
            $result = DB::selectOne(
                "SELECT ROUND(ST_Distance_Sphere(
                    ST_PointFromText(?, 4326, 'axis-order=long-lat'),
                    ST_PointFromText(?, 4326, 'axis-order=long-lat')
                )) AS meters",
                [
                    sprintf('POINT(%.7F %.7F)', (float) $this->longitude, (float) $this->latitude),
                    sprintf('POINT(%.7F %.7F)', $otherLng, $otherLat),
                ]
            );

            if ($result && $result->meters !== null) {
                return (int) $result->meters;
            }
        } catch (\Throwable) {
            // Repli Haversine ci-dessous
        }

        return $this->distanceMetersTo($otherLat, $otherLng);
    }

    /**
     * Compute distance in meters (Haversine formula) from this point to another coordinate pair.
     */
    public function distanceMetersTo(float $otherLat, float $otherLng): int
    {
        $earthRadiusMeters = 6371000.0;
        $dLat = deg2rad($otherLat - (float) $this->latitude);
        $dLng = deg2rad($otherLng - (float) $this->longitude);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad((float) $this->latitude)) * cos(deg2rad($otherLat))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));

        return (int) round($earthRadiusMeters * $c);
    }

    public function toLocationData(): LocationData
    {
        return new LocationData(
            latitude: (float) $this->latitude,
            longitude: (float) $this->longitude,
            pointDeRepere: (string) $this->point_de_repere,
            precisionMetres: $this->precision_metres,
            quartier: $this->quartier,
            commune: $this->commune,
            departement: $this->departement,
            adresseLibre: $this->adresse_libre,
            source: (string) ($this->source ?: 'CARTE'),
        );
    }

    public function googleMapsUrl(): string
    {
        return $this->toLocationData()->googleMapsUrl();
    }

    public function whatsappShareUrl(?string $label = null): string
    {
        return $this->toLocationData()->whatsappShareUrl($label);
    }
}
