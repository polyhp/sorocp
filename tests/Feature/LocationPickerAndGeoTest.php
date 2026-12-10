<?php

use App\Data\LocationData;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Localisation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('validates LocationData DTO constraints, low-accuracy warning, and generates Google Maps & WhatsApp links', function (): void {
    expect(fn () => LocationData::fromArray([
        'latitude' => 95.0,
        'longitude' => 2.4,
        'point_de_repere' => 'Test',
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => LocationData::fromArray([
        'latitude' => 6.3702,
        'longitude' => 2.3912,
        'point_de_repere' => '',
    ]))->toThrow(InvalidArgumentException::class);

    $dto = LocationData::fromArray([
        'latitude' => 6.3556200,
        'longitude' => 2.4041800,
        'precision_metres' => 145,
        'quartier' => 'Cadjèhoun',
        'commune' => 'Cotonou',
        'point_de_repere' => 'Portail vert face pharmacie',
        'source' => 'GPS',
    ]);

    expect($dto->hasLowAccuracyWarning())->toBeTrue()
        ->and($dto->googleMapsUrl())->toBe('https://www.google.com/maps/dir/?api=1&destination=6.3556200,2.4041800')
        ->and($dto->whatsappShareUrl('Client Test'))->toContain('https://wa.me/?text=')
        ->and($dto->whatsappShareUrl('Client Test'))->toContain(rawurlencode('Portail vert face pharmacie'));
});

it('computes accurate spherical distance via MySQL ST_Distance_Sphere between two Bénin coordinates', function (): void {
    $client = Client::factory()->create();

    // Cotonou Cadjèhoun -> ~1.1 km vers l'est
    $loc = Localisation::create([
        'localisable_type' => Client::class,
        'localisable_id' => $client->id,
        'latitude' => 6.3556200,
        'longitude' => 2.4041800,
        'precision_metres' => 12,
        'quartier' => 'Cadjèhoun',
        'commune' => 'Cotonou',
        'departement' => 'Littoral',
        'point_de_repere' => 'Derrière Bénin Marina',
        'source' => 'GPS',
    ]);

    expect($loc->distanceSphereMetersTo(6.3556200, 2.4041800))->toBe(0);

    $distanceMeters = $loc->distanceSphereMetersTo(6.3556200, 2.4141800);
    expect($distanceMeters)->toBeGreaterThan(1050)->toBeLessThan(1150);
});

it('proxies and caches Nominatim search and reverse geocoding requests cleanly', function (): void {
    Http::fake([
        'nominatim.openstreetmap.org/search*' => Http::response([
            [
                'display_name' => 'Cadjèhoun, Cotonou, Littoral, Bénin',
                'lat' => '6.35562',
                'lon' => '2.40418',
                'address' => [
                    'suburb' => 'Cadjèhoun',
                    'city' => 'Cotonou',
                    'state' => 'Littoral',
                ],
            ],
        ], 200),
        'nominatim.openstreetmap.org/reverse*' => Http::response([
            'display_name' => 'Godomey, Abomey-Calavi, Atlantique, Bénin',
            'address' => [
                'neighbourhood' => 'Godomey',
                'town' => 'Abomey-Calavi',
                'state' => 'Atlantique',
            ],
        ], 200),
    ]);

    Cache::flush();

    $user = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
    $user->assignRole(UserRole::Accueil->value);

    $this->actingAs($user)
        ->getJson(route('admin.geocode.search', ['q' => 'Cadjèhoun']))
        ->assertOk()
        ->assertJsonFragment([
            'quartier' => 'Cadjèhoun',
            'commune' => 'Cotonou',
        ]);

    // Second appel doit provenir du cache (pas de nouvel appel HTTP sortant)
    $this->actingAs($user)
        ->getJson(route('admin.geocode.search', ['q' => 'Cadjèhoun']))
        ->assertOk();

    $this->actingAs($user)
        ->getJson(route('admin.geocode.reverse', ['lat' => 6.40184, 'lng' => 2.34561]))
        ->assertOk()
        ->assertJsonFragment([
            'quartier' => 'Godomey',
            'commune' => 'Abomey-Calavi',
        ]);

    Http::assertSentCount(2);
});

it('renders reusable <x-location-picker> in both edit and readonly modes with lazy Leaflet loading', function (): void {
    $editHtml = Blade::render('<x-location-picker prefix="loc" :required="true" />');
    $readonlyHtml = Blade::render('<x-location-picker prefix="visite" :readonly="true" />');

    expect($editHtml)->toContain('data-location-picker')
        ->toContain('Ma position actuelle')
        ->toContain('Point de repère *')
        ->toContain('data-loc-search')
        ->toContain('data-loc-skeleton')
        ->not->toContain('unpkg.com/leaflet'); // Leaflet chargé paresseusement en JS uniquement

    expect($readonlyHtml)->toContain('data-readonly="1"')
        ->not->toContain('Ma position actuelle');
});
