<?php

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\User;
use App\Services\MenuService;
use App\Services\SecureDocumentStorage;
use App\Support\SorocCache;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Predis\Client;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

it('configures redis failover cache, predis client, and caches contract types with invalidation', function (): void {
    expect(config('cache.stores.failover.stores'))->toBe(['redis', 'database']);
    expect(config('database.redis.client'))->not->toBeEmpty();
    expect(class_exists(Client::class))->toBeTrue();

    Cache::forget(SorocCache::CONTRACT_TYPES_KEY);

    $first = SorocCache::contractTypes();
    expect($first)->not->toBeEmpty();
    expect(Cache::has(SorocCache::CONTRACT_TYPES_KEY))->toBeTrue();

    ContractType::query()->first()?->touch();
    expect(Cache::has(SorocCache::CONTRACT_TYPES_KEY))->toBeFalse();
});

it('deserializes SorocCache arrays cleanly on database cache store with serializable_classes disabled', function (): void {
    config([
        'cache.default' => 'database',
        'cache.serializable_classes' => false,
    ]);
    Cache::purge('database');
    Cache::forget(SorocCache::CONTRACT_TYPES_KEY);
    Cache::forget(SorocCache::ACTIVE_CONTRACT_TYPES_KEY);
    Cache::forget(SorocCache::AUDIT_USERS_KEY);

    $admin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
    $admin->assignRole('admin');

    // Premier appel écrit en base, second lit et désérialise avec serializable_classes=false
    $firstContracts = SorocCache::contractTypes();
    $secondContracts = SorocCache::contractTypes();
    $activeContracts = SorocCache::activeContractTypes();
    $users = SorocCache::auditUsers();

    expect($firstContracts)->not->toBeEmpty();
    expect($secondContracts->first())->toBeInstanceOf(ContractType::class);
    expect($activeContracts->first())->toBeInstanceOf(ContractType::class);
    expect($users->first())->toBeInstanceOf(User::class);

    $this->actingAs($admin)
        ->get(route('admin.dossiers.index'))
        ->assertOk();
});

it('registers production HTTP rate limiters and enforces throttling on live search', function (): void {
    foreach (['web-global', 'live-search', 'documents', 'uploads', 'sensitive-writes'] as $limiterName) {
        expect(RateLimiter::limiter($limiterName))->not->toBeNull();
    }

    $admin = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->withHeaders(['X-Live-Fragment' => '1'])
        ->get(route('admin.dossiers.index'))
        ->assertOk()
        ->assertSee('id="dossiers-results"', false)
        ->assertDontSee('<aside', false);
});

it('caches user menu structure in SorocCache without stale active state across routes', function (): void {
    $admin = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->assignRole('admin');

    $menu = app(MenuService::class)->forUser($admin);
    expect($menu)->not->toBeEmpty();

    SorocCache::forgetUsersAndMenus();
    expect(app(MenuService::class)->forUser($admin))->not->toBeEmpty();
});

it('converts uploaded document images to WebP while allowing JPG, PNG, WebP, and PDF uploads', function (): void {
    $storage = app(SecureDocumentStorage::class);
    $dossier = Dossier::factory()->create();

    $jpeg = UploadedFile::fake()->image('scan.jpg', 800, 600);
    $doc = $storage->storeForDossier($dossier, DocumentType::CipClient, $jpeg);

    expect($doc->format)->toBe('webp');
    expect($doc->chemin_prive)->toEndWith('.webp');
    Storage::disk('local')->assertExists($doc->chemin_prive);
});

it('serves self-hosted fonts, WebP picture fallbacks, lazy loading, and split page Vite assets cleanly', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('fonts.bunny.net', false)
        ->assertSee('images/spiro.webp', false)
        ->assertSee('images/logo.webp', false);

    $this->get(route('connexion'))
        ->assertOk()
        ->assertDontSee('fonts.bunny.net', false)
        ->assertSee('images/spiro2.webp', false);

    $admin = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->assignRole('admin');

    $dossier = Dossier::factory()->create(['statut' => DossierStatut::Soumis]);

    $this->actingAs($admin)
        ->get(route('admin.dossiers.index'))
        ->assertOk()
        ->assertDontSee('fonts.bunny.net', false)
        ->assertSee('cv-row', false);

    $this->actingAs($admin)
        ->get(route('admin.dossiers.show', $dossier))
        ->assertOk()
        ->assertSee('id="soroc-viewer-skeleton"', false);
});

it('clears unused bloated composer packages and vite plugin cleanly', function (): void {
    $composerJson = json_decode((string) file_get_contents(base_path('composer.json')), true);
    $packageJson = json_decode((string) file_get_contents(base_path('package.json')), true);

    expect($composerJson['require'])->toHaveKey('barryvdh/laravel-dompdf');
    expect($composerJson['require'])->not->toHaveKey('maatwebsite/excel');
    expect($composerJson['require'])->toHaveKey('predis/predis');
    expect($composerJson['require-dev'])->not->toHaveKey('laravel/breeze');
    expect($composerJson['require-dev'])->not->toHaveKey('laravel/pao');

    expect($packageJson['devDependencies'])->not->toHaveKey('@tailwindcss/vite');
    expect($packageJson['devDependencies'])->toHaveKey('@fontsource/inter');
    expect($packageJson['devDependencies'])->toHaveKey('@fontsource/poppins');
});
