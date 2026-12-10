<?php

use App\Enums\UserRole;
use App\Jobs\ExtractCarteGriseOcrJob;
use App\Livewire\AccueilInscriptionWizard;
use App\Models\ContractType;
use App\Models\User;
use App\Services\CarteGriseOcrService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Config::set('cache.default', 'array');
    Cache::flush();

    Config::set('services.gemini.api_key', 'test-secret-gemini-key');
    Config::set('services.gemini.model', 'gemini-2.5-flash');
    Config::set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');
    Config::set('services.gemini.timeout_seconds', 10);
    Config::set('services.gemini.rate_limit_per_minute', 15);
});

function createOcrAccueilUser(): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole(UserRole::Accueil->value);

    return $user;
}

it('extracts plate and chassis server-side from Gemini Vision and caches by image hash', function (): void {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => json_encode(['immatriculation' => ' bj 4321 rb ', 'numero_chassis' => 'md2a11cy00112233'])],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $bytes = UploadedFile::fake()->image('carte_grise.jpg', 900, 600)->get();
    $service = app(CarteGriseOcrService::class);

    $first = $service->extractFromImageBytes($bytes, 'image/jpeg', 101);

    expect($first['status'])->toBe('completed')
        ->and($first['immatriculation'])->toBe('BJ4321RB')
        ->and($first['numero_chassis'])->toBe('MD2A11CY00112233')
        ->and($first['cached'])->toBeFalse();

    Http::assertSent(function ($request): bool {
        return $request->hasHeader('x-goog-api-key', 'test-secret-gemini-key')
            && str_contains($request->url(), '/models/gemini-2.5-flash:generateContent')
            && data_get($request->data(), 'contents.0.parts.1.inline_data.mime_type') === 'image/jpeg';
    });

    // Deuxième appel avec la même image : doit venir du cache par hash sans appel HTTP
    $second = $service->extractFromImageBytes($bytes, 'image/jpeg', 101);

    expect($second['status'])->toBe('completed')
        ->and($second['immatriculation'])->toBe('BJ4321RB')
        ->and($second['cached'])->toBeTrue();

    Http::assertSentCount(1);
});

it('handles missing Gemini key and network timeouts cleanly', function (): void {
    $service = app(CarteGriseOcrService::class);

    Config::set('services.gemini.api_key', '');
    $unavailable = $service->extractFromImageBytes('img-bytes-1', 'image/jpeg', 201);
    expect($unavailable['status'])->toBe('unavailable');

    Config::set('services.gemini.api_key', 'test-secret-gemini-key');
    Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));
    $timeout = $service->extractFromImageBytes('img-bytes-2', 'image/jpeg', 202);
    expect($timeout['status'])->toBe('failed')
        ->and($timeout['immatriculation'])->toBeNull();
});

it('enforces per-user rate limiting on Gemini Vision OCR calls', function (): void {
    $service = app(CarteGriseOcrService::class);

    RateLimiter::clear('soroc:ocr:rate:203');
    Config::set('services.gemini.rate_limit_per_minute', 2);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                ['content' => ['parts' => [['text' => '{"immatriculation":"BJ1111RB","numero_chassis":"CH1111"}']]]],
            ],
        ], 200),
    ]);

    expect($service->extractFromImageBytes('img-rate-1', 'image/jpeg', 203)['status'])->toBe('completed');
    expect($service->extractFromImageBytes('img-rate-2', 'image/jpeg', 203)['status'])->toBe('completed');

    $limited = $service->extractFromImageBytes('img-rate-3', 'image/jpeg', 203);
    expect($limited['status'])->toBe('rate_limited');
    Http::assertSentCount(2);
});

it('dispatches background OCR job on carte grise upload and polls to pre-fill editable fields marked à vérifier', function (): void {
    Queue::fake();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => '{"immatriculation":"BJ-7788-RB","numero_chassis":"MD2A99887766"}'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $accueil = createOcrAccueilUser();
    $this->actingAs($accueil);

    $component = Livewire::test(AccueilInscriptionWizard::class)
        ->set('step', 4)
        ->set('carteGriseFile', UploadedFile::fake()->image('cg.jpg', 900, 600))
        ->assertSet('ocrStatus', 'pending');

    Queue::assertPushed(ExtractCarteGriseOcrJob::class, function (ExtractCarteGriseOcrJob $pushedJob) use ($component): bool {
        $pushedJob->handle(app(CarteGriseOcrService::class));

        return $pushedJob->ocrToken === $component->get('ocrToken');
    });

    $component->call('pollCarteGriseOcr')
        ->assertSet('ocrStatus', 'completed')
        ->assertSet('immatriculation', 'BJ-7788-RB')
        ->assertSet('numero_chassis', 'MD2A99887766')
        ->assertSet('immatriculationNeedsVerification', true)
        ->assertSet('numeroChassisNeedsVerification', true)
        ->assertSee('À vérifier')
        ->assertDispatched('carte-grise-ocr-completed')
        // L'agent peut modifier librement la plaque pré-remplie (ce qui acquitte "à vérifier")
        ->set('immatriculation', 'BJ-7789-RB')
        ->assertSet('immatriculationNeedsVerification', false)
        // Et confirmer manuellement le châssis extrait
        ->call('confirmOcrField', 'numero_chassis')
        ->assertSet('numeroChassisNeedsVerification', false);
});

it('keeps the registration wizard completely usable when Gemini OCR fails', function (): void {
    Queue::fake();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => 'bad gateway'], 502),
    ]);

    $accueil = createOcrAccueilUser();
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();
    $this->actingAs($accueil);

    $failedWizard = Livewire::test(AccueilInscriptionWizard::class)
        ->set('nom', 'SOGLO')
        ->set('prenom', 'Marc')
        ->set('date_naissance', '1991-01-01')
        ->set('telephone', '+2290197554433')
        ->set('adresse', 'Cotonou')
        ->set('cip', 'CIP-OCR-FALLBACK')
        ->set('numero_droit_taxi', 'DT-OCR-1')
        ->set('droitTaxiFile', UploadedFile::fake()->image('dt.jpg', 600, 600))
        ->set('photoClientFile', UploadedFile::fake()->image('pc.jpg', 600, 600))
        ->set('cipRectoFile', UploadedFile::fake()->image('cip.jpg', 600, 600))
        ->call('nextStep')
        ->set('clientLocation', ['point_de_repere' => 'Carrefour Gbèdjromèdé'])
        ->call('nextStep')
        ->set('garant_nom', 'SOGLO')
        ->set('garant_prenom', 'Paul')
        ->set('garant_date_naissance', '1982-02-02')
        ->set('garant_telephone', '+2290197554400')
        ->set('garant_lien_avec_client', 'Oncle')
        ->set('garant_cip', 'CIP-GAR-FALLBACK')
        ->set('garant_adresse', 'Cotonou')
        ->set('cipGarantFile', UploadedFile::fake()->image('cg_g.jpg', 600, 600))
        ->set('photoGarantFile', UploadedFile::fake()->image('pg_g.jpg', 600, 600))
        ->call('nextStep')
        ->assertSet('step', 4)
        ->set('carteGriseFile', UploadedFile::fake()->image('cg_fail.jpg', 900, 600));

    Queue::assertPushed(ExtractCarteGriseOcrJob::class, function (ExtractCarteGriseOcrJob $job) use ($failedWizard): bool {
        if ($job->ocrToken === $failedWizard->get('ocrToken')) {
            $job->handle(app(CarteGriseOcrService::class));

            return true;
        }

        return false;
    });

    $failedWizard->call('pollCarteGriseOcr')
        ->assertSet('ocrStatus', 'failed')
        ->set('immatriculation', 'BJ-MANUAL-01')
        ->set('numero_chassis', 'MANUALCHASSIS001')
        ->set('photoMotoThermiqFile', UploadedFile::fake()->image('moto.jpg', 600, 600))
        ->set('contract_type_id', $contractType->id)
        ->call('nextStep')
        ->assertSet('step', 5);
});
