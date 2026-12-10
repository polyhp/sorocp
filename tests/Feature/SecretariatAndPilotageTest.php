<?php

use App\Contracts\MessagingNotifierInterface;
use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Enums\MotoElectriqueStatut;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\DossierAvis;
use App\Models\Garant;
use App\Models\GeneratedExport;
use App\Models\Localisation;
use App\Models\MotoElectrique;
use App\Models\MotoThermiq;
use App\Models\SavedFilter;
use App\Models\User;
use App\Notifications\DossierStatusChangedNotification;
use App\Notifications\ExportReadyNotification;
use App\Services\DossierWorkflowService;
use App\Services\SecureDocumentStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

function createPilotageUser(UserRole $role, array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'is_active' => true,
        'must_change_password' => false,
    ], $overrides));
    $user->assignRole($role->value);

    return $user;
}

function createRichDossierForPilotage(
    User $accueil,
    string $nom,
    string $prenom,
    DossierStatut $statut = DossierStatut::Soumis,
    ?MotoElectrique $motoElec = null,
    ?User $livraisonAgent = null,
): Dossier {
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    $client = Client::create([
        'nom' => $nom,
        'prenom' => $prenom,
        'date_naissance' => '1990-05-12',
        'telephone' => '+2290197'.random_int(100000, 999999),
        'adresse' => 'Cotonou, Cadjèhoun',
        'cip' => 'CIP-SP-'.random_int(100000, 999999),
        'numero_droit_taxi' => 'DT-SP-'.random_int(10000, 99999),
        'date_expiration_droit_taxi' => '2030-05-04',
    ]);

    Localisation::create([
        'localisable_type' => Client::class,
        'localisable_id' => $client->id,
        'latitude' => 6.370293,
        'longitude' => 2.391236,
        'departement' => 'Littoral',
        'commune' => 'Cotonou',
        'quartier' => 'Cadjèhoun',
        'point_de_repere' => 'Carrefour Cadjèhoun',
        'source' => 'CARTE',
    ]);

    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => $nom,
        'prenom' => 'Pauline',
        'date_naissance' => '1984-02-18',
        'telephone' => '+2290196'.random_int(100000, 999999),
        'adresse' => 'Cotonou',
        'lien_avec_client' => 'Mère',
        'cip' => 'CIP-GSP-'.random_int(100000, 999999),
    ]);

    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer BM150',
        'immatriculation' => 'BJ-'.random_int(1000, 9999).'-SP',
        'numero_chassis' => 'MD2SP'.random_int(1000000, 9999999),
        'etat_acquisition' => 'premiere_main',
    ]);

    $dossier = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'numero_contrat' => Dossier::generateNumero('CTR', 5),
        'contrat_verification_token' => 'toksp-'.random_int(100000, 999999),
        'client_id' => $client->id,
        'garant_id' => $garant->id,
        'moto_thermiq_id' => $moto->id,
        'moto_electrique_id' => $motoElec?->id,
        'contract_type_id' => $contractType->id,
        'prix_journalier_fige' => $contractType->prix_journalier_actuel,
        'acompte' => 25000,
        'date_signature' => now()->toDateString(),
        'date_debut' => now()->addDay()->toDateString(),
        'date_fin_estimee' => now()->addMonths(12)->toDateString(),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => $statut,
        'agent_id' => $accueil->id,
        'livre_par' => $livraisonAgent?->id,
        'livre_at' => $statut === DossierStatut::Livre ? now() : null,
    ]);

    return $dossier->fresh(['client.localisation', 'garant', 'motoThermiq', 'motoElectrique']);
}

it('enforces strict read-only secretariat consultation, logs downloads/prints, and merges full client dossier PDF', function (): void {
    $accueil = createPilotageUser(UserRole::Accueil);
    $secretariat = createPilotageUser(UserRole::Secretariat);

    $dossierBrice = createRichDossierForPilotage($accueil, 'KOUDOU', 'Brice', DossierStatut::Valide);
    $dossierOther = createRichDossierForPilotage($accueil, 'ADJAHO', 'Nadine', DossierStatut::Soumis);

    $storage = app(SecureDocumentStorage::class);
    $docImage = $storage->storeForDossier(
        $dossierBrice,
        DocumentType::CarteGrise,
        UploadedFile::fake()->image('carte-grise.jpg', 400, 300),
        $accueil
    );
    $archivedPhoto = $storage->storeForDossier(
        $dossierBrice,
        DocumentType::PhotoVisite,
        UploadedFile::fake()->image('visite-ancienne.jpg', 400, 300),
        $accueil
    );
    $archivedPhoto->update(['est_archive' => true, 'archived_at' => now()]);

    $pdfBytes = Pdf::loadHTML('<html><body><h1>Contrat de test</h1></body></html>')->output();
    $pdfPath = "dossiers/{$dossierBrice->id}/contrat_leasing/test-contrat.pdf";
    Storage::disk('local')->put($pdfPath, $pdfBytes);
    $docPdf = Document::create([
        'dossier_id' => $dossierBrice->id,
        'type' => DocumentType::ContratLeasing,
        'chemin_prive' => $pdfPath,
        'format' => 'pdf',
        'taille_octets' => strlen($pdfBytes),
        'sha256' => hash('sha256', $pdfBytes),
        'version' => 1,
        'est_archive' => false,
        'uploaded_by' => $accueil->id,
    ]);

    // 1. Recherche Secrétariat
    $this->actingAs($secretariat)
        ->get(route('admin.secretariat.index', ['search' => 'KOUDOU']))
        ->assertOk()
        ->assertSee('Brice KOUDOU')
        ->assertDontSee('Nadine ADJAHO');

    // 2. Consultation lecture seule sans boutons de modification/suppression
    $this->actingAs($secretariat)
        ->get(route('admin.secretariat.show', $dossierBrice))
        ->assertOk()
        ->assertSee('Brice KOUDOU')
        ->assertSee('DT-SP-')
        ->assertSee('04/05/2030')
        ->assertSee('Localisation du domicile')
        ->assertSee('Garant')
        ->assertSee('Moto et contrat')
        ->assertSee('Version archivée')
        ->assertSee('Photo de visite à domicile')
        ->assertSee('Contrat de leasing')
        ->assertSee('Imprimer le dossier complet')
        ->assertSee('Télécharger')
        ->assertSee('Imprimer')
        ->assertDontSee('Importer un document')
        ->assertDontSee('Archiver le dossier');

    // 3. Mutations interdites côté serveur pour Secrétariat
    $this->actingAs($secretariat)
        ->post(route('admin.dossiers.documents.store', $dossierBrice), [
            'type' => DocumentType::CarteGrise->value,
            'document' => UploadedFile::fake()->image('hack.jpg', 200, 200),
        ])
        ->assertForbidden();

    $this->actingAs($secretariat)
        ->put(route('admin.dossiers.update-client', $dossierBrice), ['nom' => 'HACK'])
        ->assertForbidden();

    $this->actingAs($secretariat)
        ->post(route('admin.dossiers.archiver', $dossierBrice), ['motif_archivage' => 'Suppression illicite'])
        ->assertForbidden();

    // 4. Téléchargement & impression individuels journalisés dans l'audit log
    $downloadResp = $this->actingAs($secretariat)
        ->get(route('admin.documents.show', ['document' => $docImage, 'action' => 'download']));
    $downloadResp->assertOk();
    expect($downloadResp->headers->get('Content-Disposition'))->toStartWith('attachment;');

    $printResp = $this->actingAs($secretariat)
        ->get(route('admin.documents.show', ['document' => $docPdf, 'action' => 'print']));
    $printResp->assertOk();
    expect($printResp->headers->get('Content-Disposition'))->toStartWith('inline;');

    expect(Activity::where('log_name', 'documents')->where('event', 'downloaded')->where('causer_id', $secretariat->id)->exists())->toBeTrue();
    expect(Activity::where('log_name', 'documents')->where('event', 'printed')->where('causer_id', $secretariat->id)->exists())->toBeTrue();

    // 5. « Imprimer le dossier complet » (tâche de fond fusion PDF + téléchargement + audit)
    $mergeResp = $this->actingAs($secretariat)
        ->postJson(route('admin.secretariat.full-print', $dossierBrice));
    $mergeResp->assertOk()->assertJsonPath('status', 'ready');

    $downloadUrl = $mergeResp->json('download_url');
    expect($downloadUrl)->not->toBeEmpty();

    ob_start();
    $pdfStream = $this->actingAs($secretariat)->get($downloadUrl);
    $rawMerged = $pdfStream->streamedContent();
    ob_end_clean();

    $pdfStream->assertOk();
    expect($pdfStream->headers->get('Content-Type'))->toBe('application/pdf');
    expect(substr($rawMerged, 0, 5))->toBe('%PDF-');

    ob_start();
    $printFullStream = $this->actingAs($secretariat)->get($downloadUrl.'?action=print');
    $rawPrintFull = $printFullStream->streamedContent();
    ob_end_clean();

    $printFullStream->assertOk();
    expect(substr($rawPrintFull, 0, 5))->toBe('%PDF-');

    expect(Activity::where('log_name', 'documents')->where('event', 'full_dossier_merged')->exists())->toBeTrue();
    expect(Activity::where('log_name', 'documents')->where('event', 'full_dossier_downloaded')->exists())->toBeTrue();
    expect(Activity::where('log_name', 'documents')->where('event', 'full_dossier_printed')->exists())->toBeTrue();
});

it('fails full-dossier printing instead of returning a cover-only PDF when an active document is missing', function (): void {
    $accueil = createPilotageUser(UserRole::Accueil);
    $secretariat = createPilotageUser(UserRole::Secretariat);
    $dossier = createRichDossierForPilotage($accueil, 'HOUNKPE', 'Alice', DossierStatut::Valide);
    $document = app(SecureDocumentStorage::class)->storeForDossier(
        $dossier,
        DocumentType::PhotoMotoThermiq,
        UploadedFile::fake()->image('moto-manquante.jpg', 300, 200),
        $accueil
    );
    Storage::disk('local')->delete($document->chemin_prive);

    $this->actingAs($secretariat)
        ->postJson(route('admin.secretariat.full-print', $dossier))
        ->assertStatus(500)
        ->assertJsonPath('status', 'failed')
        ->assertJsonMissingPath('download_url')
        ->assertJsonPath('message', 'La fusion PDF a échoué. Vérifiez la disponibilité des documents du dossier.');
});

it('generates PDF and XLSX exports immediately with combinable filters, saves favorites, and notifies requester', function (): void {
    $admin = createPilotageUser(UserRole::Admin);
    $accueil = createPilotageUser(UserRole::Accueil, ['name' => 'Agent Alpha']);
    $livreur = createPilotageUser(UserRole::Livraison, ['name' => 'Agent Livreur']);

    $motoElec = MotoElectrique::create([
        'marque' => 'SPIRO',
        'modele' => 'E-Moto Commando',
        'numero_chassis' => 'SP-EXP-'.random_int(100000, 999999),
        'immatriculation' => 'EL-9901-RB',
        'statut' => MotoElectriqueStatut::Attribuee,
    ]);

    $dossier = createRichDossierForPilotage($accueil, 'HOUNTON', 'Célestin', DossierStatut::Livre, $motoElec, $livreur);
    DossierAvis::create([
        'dossier_id' => $dossier->id,
        'user_id' => $accueil->id,
        'etape' => DossierEtapeAvis::Visite,
        'role_name' => 'visite',
        'contenu' => 'Domicile vérifié avec succès sur site.',
        'note' => 5,
        'decision' => 'conforme',
        'distance_ecart_metres' => 18,
    ]);

    // 1. Enregistrement & suppression d'un filtre favori
    $this->actingAs($admin)
        ->post(route('admin.filtres-favoris.store'), [
            'name' => 'Livraisons Cotonou',
            'scope' => 'exports',
            'filters' => ['domain' => 'dossiers', 'statut' => DossierStatut::Livre->value, 'commune' => 'Cotonou'],
        ])
        ->assertRedirect();

    $fav = SavedFilter::query()->where('user_id', $admin->id)->firstOrFail();
    expect($fav->name)->toBe('Livraisons Cotonou');

    $this->actingAs($admin)
        ->get(route('admin.exports.index'))
        ->assertOk()
        ->assertSee('Livraisons Cotonou');

    // 2. Export PDF filtré avec notification ExportReadyNotification
    $this->actingAs($admin)
        ->post(route('admin.exports.store'), [
            'domain' => 'dossiers',
            'format' => 'pdf',
            'statut' => DossierStatut::Livre->value,
            'agent_id' => $accueil->id,
            'commune' => 'Cotonou',
            'modele' => 'Boxer',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $pdfExport = GeneratedExport::query()->where('format', 'pdf')->latest('id')->firstOrFail();
    expect($pdfExport->status)->toBe('ready');
    expect($pdfExport->row_count)->toBe(1);
    expect($admin->unreadNotifications()->where('type', ExportReadyNotification::class)->exists())->toBeTrue();

    ob_start();
    $pdfDownload = $this->actingAs($admin)->get(route('admin.exports.download', $pdfExport));
    $pdfContent = $pdfDownload->streamedContent();
    ob_end_clean();

    $pdfDownload->assertOk();
    expect(substr($pdfContent, 0, 5))->toBe('%PDF-');

    // 3. Exports Excel (.xlsx) sur clients, motos, avis et livraisons
    foreach (['clients' => 'Célestin HOUNTON', 'motos' => $motoElec->numero_chassis, 'avis' => 'Domicile vérifié', 'livraisons' => 'E-Moto Commando'] as $domain => $expectedText) {
        $this->actingAs($admin)
            ->post(route('admin.exports.store'), [
                'domain' => $domain,
                'format' => 'xlsx',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $xlsxExport = GeneratedExport::query()->where('domain', $domain)->where('format', 'xlsx')->latest('id')->firstOrFail();
        expect($xlsxExport->status)->toBe('ready');

        ob_start();
        $xlsxDownload = $this->actingAs($admin)->get(route('admin.exports.download', $xlsxExport));
        $xlsxBinary = $xlsxDownload->streamedContent();
        ob_end_clean();

        $xlsxDownload->assertOk();
        expect(substr($xlsxBinary, 0, 2))->toBe('PK');

        $tmpZip = tempnam(sys_get_temp_dir(), 'soroc_xlsx_test_');
        file_put_contents($tmpZip, $xlsxBinary);
        $zip = new ZipArchive;
        expect($zip->open($tmpZip))->toBeTrue();
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpZip);

        expect($sheetXml)->toContain($expectedText);
    }

    $this->actingAs($admin)
        ->delete(route('admin.filtres-favoris.destroy', $fav))
        ->assertRedirect();
    expect(SavedFilter::query()->find($fav->id))->toBeNull();
});

it('displays SLA overdue alerts and status funnel on dashboard, streams SSE notifications on status change, calls messaging interface, and renders timeline', function (): void {
    $admin = createPilotageUser(UserRole::Admin);
    $accueil = createPilotageUser(UserRole::Accueil, ['telephone' => '+2290197112233']);
    $visite = createPilotageUser(UserRole::Visite);
    $validation = createPilotageUser(UserRole::Validation);

    // Dossier bloqué depuis 6 jours (> SLA par défaut 3 jours)
    $overdue = createRichDossierForPilotage($accueil, 'ZINSOU', 'Patrice', DossierStatut::Soumis);
    Dossier::withoutEvents(function () use ($overdue): void {
        Dossier::withoutRoleScope()->whereKey($overdue->id)->update([
            'updated_at' => now()->subDays(6),
        ]);
    });

    // 1. Dashboard SLA + entonnoir des statuts
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Entonnoir des statuts')
        ->assertSee('Alertes SLA')
        ->assertSee($overdue->numero)
        ->assertSee('Patrice ZINSOU');

    // 2. Notification temps réel + MessagingNotifierInterface lors d'une transition de statut
    $sentMessages = [];
    app()->instance(MessagingNotifierInterface::class, new class($sentMessages) implements MessagingNotifierInterface
    {
        public function __construct(public array &$sentMessages) {}

        public function sendMessage(string $phoneNumber, string $message, array $context = []): bool
        {
            $this->sentMessages[] = ['phone' => $phoneNumber, 'message' => $message, 'context' => $context];

            return true;
        }
    });

    $draft = createRichDossierForPilotage($accueil, 'AGBO', 'Mireille', DossierStatut::Brouillon);
    $storage = app(SecureDocumentStorage::class);
    foreach ([
        DocumentType::CipClientRecto,
        DocumentType::PhotoClient,
        DocumentType::DroitTaxi,
        DocumentType::CipGarant,
        DocumentType::PhotoGarant,
        DocumentType::CarteGrise,
        DocumentType::PhotoMotoThermiq,
    ] as $docType) {
        $storage->storeForDossier($draft, $docType, UploadedFile::fake()->image($docType->value.'.jpg', 300, 300), $accueil);
    }

    $workflow = app(DossierWorkflowService::class);
    $workflow->submitByVisite($draft, $visite, 'Maison conforme après visite terrain.', [
        'note' => 5,
        'gps_visite_lat' => 6.370293,
        'gps_visite_lng' => 2.391236,
    ]);

    expect($accueil->unreadNotifications()->where('type', DossierStatusChangedNotification::class)->exists())->toBeTrue();
    expect($validation->unreadNotifications()->where('type', DossierStatusChangedNotification::class)->exists())->toBeTrue();
    expect($sentMessages)->not->toBeEmpty();
    expect(collect($sentMessages)->pluck('phone')->all())->toContain($draft->client->telephone);

    // 3. Flux SSE temps réel pour l'agent Accueil notifié
    ob_start();
    $sseResponse = $this->actingAs($accueil)->get(route('admin.notifications.stream', ['once' => 1]));
    $sseBody = $sseResponse->streamedContent();
    ob_end_clean();

    $sseResponse->assertOk();
    expect($sseResponse->headers->get('Content-Type'))->toContain('text/event-stream');
    expect($sseBody)->toContain('event: notifications');
    expect($sseBody)->toContain($draft->numero);

    // 4. Page Timeline complète du dossier
    $this->actingAs($admin)
        ->get(route('admin.dossiers.timeline', $draft))
        ->assertOk()
        ->assertSee("Timeline complète • {$draft->numero}")
        ->assertSee('Maison conforme après visite terrain.')
        ->assertSee($visite->name);
});
