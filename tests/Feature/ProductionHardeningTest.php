<?php

use App\Contracts\UploadScannerInterface;
use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Enums\MotoElectriqueStatut;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\MotoElectrique;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Services\DossierWorkflowService;
use App\Services\SecureDocumentStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

it('attaches HTTP security headers (CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS when secure)', function (): void {
    $response = $this->get('/');
    $response->assertOk();

    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN');
    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    expect($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin');
    expect($response->headers->get('X-Permitted-Cross-Domain-Policies'))->toBe('none');
    expect($response->headers->get('Permissions-Policy'))->toContain('geolocation=(self)');
    expect($response->headers->get('Content-Security-Policy'))->toContain("default-src 'self'");

    config(['soroc.force_https' => true]);
    $httpsResponse = $this->get('https://localhost/');
    expect($httpsResponse->headers->get('Strict-Transport-Security'))->toContain('max-age=31536000');
});

it('scans uploaded files against malware/polyglot/script signatures while allowing valid WebP/images and DomPDF PDFs', function (): void {
    $dossier = Dossier::factory()->create();
    $storage = app(SecureDocumentStorage::class);

    expect(app(UploadScannerInterface::class))->not->toBeNull();

    // 1. EICAR test string masqué dans un faux PDF
    $eicarPdf = UploadedFile::fake()->createWithContent(
        'eicar.pdf',
        "%PDF-1.4\nX5O!P%@AP[4\\PZX54(P^)7CC)7}\$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!\$H+H*\n%%EOF"
    );
    expect(fn () => $storage->storeForDossier($dossier, DocumentType::ContratLeasing, $eicarPdf))
        ->toThrow(ValidationException::class);

    // 2. PDF malveillant contenant /JavaScript
    $jsPdf = UploadedFile::fake()->createWithContent(
        'exploit.pdf',
        "%PDF-1.4\n1 0 obj << /S /JavaScript /JS (app.alert(1)) >> endobj\n%%EOF"
    );
    expect(fn () => $storage->storeForDossier($dossier, DocumentType::ContratLeasing, $jsPdf))
        ->toThrow(ValidationException::class);

    // 3. Image valide (même avec octets bruts '<?=' dans le flux binaire téléphone) et PDF DomPDF sain passent sans erreur
    $validImg = UploadedFile::fake()->image('ok.jpg', 300, 300);
    file_put_contents($validImg->getRealPath(), '<?=', FILE_APPEND);
    $savedImg = $storage->storeForDossier($dossier, DocumentType::PhotoClient, $validImg);
    expect($savedImg->format)->toBe('webp');

    $validPdf = UploadedFile::fake()->createWithContent(
        'contrat.pdf',
        Pdf::loadHTML('<p>Contrat valide</p>')->output()
    );
    $savedPdf = $storage->storeForDossier($dossier, DocumentType::ContratLeasing, $validPdf);
    expect($savedPdf->format)->toBe('pdf');
});

it('restricts Horizon dashboard access strictly to active admin users', function (): void {
    $admin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
    $admin->assignRole(UserRole::Admin->value);

    $inactiveAdmin = User::factory()->create(['is_active' => false, 'must_change_password' => false]);
    $inactiveAdmin->assignRole(UserRole::Admin->value);

    $accueil = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
    $accueil->assignRole(UserRole::Accueil->value);

    expect(Gate::forUser($admin)->allows('viewHorizon'))->toBeTrue();
    expect(Gate::forUser($inactiveAdmin)->allows('viewHorizon'))->toBeFalse();
    expect(Gate::forUser($accueil)->allows('viewHorizon'))->toBeFalse();
});

it('configures production caches (routes without closures, config, backup schedule) and passes EXPLAIN audit', function (): void {
    expect(config('backup.backup.source.databases'))->toContain(env('DB_CONNECTION', 'mysql'));
    expect(config('backup.backup.verify_backup'))->toBeTrue();
    expect(config('horizon.defaults.supervisor-1.queue'))->toContain('pdfs', 'exports');

    // Vérifie qu'aucune route Closure ne bloque `route:cache` et exécute l'audit SQL EXPLAIN
    expect(Artisan::call('route:cache'))->toBe(0);
    expect(Artisan::call('route:clear'))->toBe(0);
    expect(Artisan::call('soroc:audit-queries', ['--strict' => true]))->toBe(0);
});

it('allows a non-admin user granted all permissions to perform all dossier stages without role lockout', function (): void {
    $superAgent = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
    $superAgent->assignRole(UserRole::Accueil->value);

    $allPermissions = collect(config('permission_groups.groups', []))
        ->flatMap(fn (array $g) => array_keys($g['permissions']))
        ->unique()
        ->values()
        ->all();
    $superAgent->syncPermissions($allPermissions);

    $client = Client::create([
        'nom' => 'ALLPERM',
        'prenom' => 'Agent',
        'date_naissance' => '1991-01-10',
        'telephone' => '+2290197'.random_int(100000, 999999),
        'adresse' => 'Cotonou',
        'cip' => 'CIP-AP-'.random_int(100000, 999999),
        'numero_droit_taxi' => 'DT-AP-'.random_int(1000, 9999),
    ]);
    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => 'ALLPERM',
        'prenom' => 'Garant',
        'date_naissance' => '1980-02-12',
        'telephone' => '+2290196'.random_int(100000, 999999),
        'adresse' => 'Cotonou',
        'lien_avec_client' => 'Frère',
        'cip' => 'CIP-GAP-'.random_int(100000, 999999),
    ]);
    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer',
        'immatriculation' => 'BJ-AP-'.random_int(1000, 9999),
        'numero_chassis' => 'MD2AP'.random_int(100000, 999999),
        'etat_acquisition' => 'premiere_main',
    ]);
    $ct = ContractType::query()->where('est_actif', true)->firstOrFail();

    $dossier = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'client_id' => $client->id,
        'garant_id' => $garant->id,
        'moto_thermiq_id' => $moto->id,
        'contract_type_id' => $ct->id,
        'prix_journalier_fige' => $ct->prix_journalier_actuel,
        'acompte' => 25000,
        'date_signature' => now()->toDateString(),
        'date_debut' => now()->addDay()->toDateString(),
        'date_fin_estimee' => now()->addMonths(12)->toDateString(),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $superAgent->id,
    ]);

    $storage = app(SecureDocumentStorage::class);
    foreach ([
        DocumentType::CipClientRecto,
        DocumentType::PhotoClient,
        DocumentType::DroitTaxi,
        DocumentType::CipGarant,
        DocumentType::PhotoGarant,
        DocumentType::CarteGrise,
        DocumentType::PhotoMotoThermiq,
    ] as $type) {
        $storage->storeForDossier($dossier, $type, UploadedFile::fake()->image($type->value.'.jpg', 300, 300), $superAgent);
    }

    $workflow = app(DossierWorkflowService::class);
    $dossier = $workflow->submitByVisite($dossier, $superAgent, 'Visite effectuée par agent multi-permissions.');
    expect($dossier->statut)->toBe(DossierStatut::Soumis);

    $dossier = $workflow->validateByValidation($dossier, $superAgent, 'Validé par agent multi-permissions.');
    expect($dossier->statut)->toBe(DossierStatut::Valide);

    $dossier = $workflow->recordRetraitThermiq($dossier, $superAgent, 'Retrait OK.');
    expect($dossier->statut)->toBe(DossierStatut::RetraitFait);

    $motoElec = MotoElectrique::create([
        'marque' => 'SPIRO',
        'modele' => 'Commando',
        'numero_chassis' => 'SP-AP-'.random_int(100000, 999999),
        'statut' => MotoElectriqueStatut::Disponible,
    ]);
    $dossier = $workflow->recordLivraisonElectrique(
        dossier: $dossier,
        actor: $superAgent,
        motoElectriqueId: $motoElec->id,
        droitTaxiElectrique: UploadedFile::fake()->image('dt.jpg', 300, 300),
        avisContenu: 'Livré par agent multi-permissions.'
    );
    expect($dossier->statut)->toBe(DossierStatut::Livre);
});
