<?php

use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\User;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

it('rejects disallowed extensions and fake jpg payloads based on real MIME inspection', function (): void {
    $storage = app(SecureDocumentStorage::class);
    $dossier = Dossier::factory()->create();

    // Fichier texte / script déguisé en .jpg
    $fakeJpg = UploadedFile::fake()->createWithContent('malicious.jpg', '<?php echo "hacked"; ?>');

    expect(fn () => $storage->storeForDossier($dossier, DocumentType::CarteGrise, $fakeJpg))
        ->toThrow(ValidationException::class);

    // Fichier texte brut non autorisé
    $txtFile = UploadedFile::fake()->createWithContent('notes.txt', 'contenu texte simple');

    expect(fn () => $storage->storeForDossier($dossier, DocumentType::CarteGrise, $txtFile))
        ->toThrow(ValidationException::class);

    // PDF refusé pour une carte grise (seules les images sont autorisées), mais accepté pour convention de vente
    $pdfPayload = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
    $fakePdf = UploadedFile::fake()->createWithContent('convention.pdf', $pdfPayload);

    expect(fn () => $storage->storeForDossier($dossier, DocumentType::CarteGrise, $fakePdf))
        ->toThrow(ValidationException::class);

    $storedPdf = $storage->storeForDossier($dossier, DocumentType::ConventionVente, $fakePdf);
    expect($storedPdf->format)->toBe('pdf');
    Storage::disk('local')->assertExists($storedPdf->chemin_prive);
});

it('re-encodes images, scales down to max 2000px, and stores with UUID on private local disk', function (): void {
    $storage = app(SecureDocumentStorage::class);
    $dossier = Dossier::factory()->create();

    // Créer une grande image 2600x1800 pour vérifier le redimensionnement <= 2000 px
    $largeImage = UploadedFile::fake()->image('grand_scan.jpg', 2600, 1800);

    $document = $storage->storeForDossier($dossier, DocumentType::CarteGrise, $largeImage);

    expect($document->chemin_prive)->toStartWith("dossiers/{$dossier->id}/");
    expect($document->chemin_prive)->not->toContain('grand_scan');
    Storage::disk('local')->assertExists($document->chemin_prive);

    $storedBytes = Storage::disk('local')->get($document->chemin_prive);
    $decoded = ImageManager::usingDriver(Driver::class)->decodeBinary($storedBytes);

    expect($decoded->width())->toBeLessThanOrEqual(2000);
    expect($decoded->height())->toBeLessThanOrEqual(2000);
});

it('archives old document on replacement instead of overwriting and logs replacement', function (): void {
    $storage = app(SecureDocumentStorage::class);
    $dossier = Dossier::factory()->create();
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $firstFile = UploadedFile::fake()->image('recto_v1.jpg', 800, 600);
    $firstDoc = $storage->storeForDossier($dossier, DocumentType::CarteGrise, $firstFile, $admin);

    Activity::query()->delete();

    $secondFile = UploadedFile::fake()->image('recto_v2.png', 900, 700);
    $secondDoc = $storage->storeForDossier($dossier, DocumentType::CarteGrise, $secondFile, $admin, $firstDoc);

    expect($firstDoc->fresh()->est_archive)->toBeTrue();
    expect($firstDoc->fresh()->archived_at)->not->toBeNull();
    Storage::disk('local')->assertExists($firstDoc->chemin_prive);

    expect($secondDoc->est_archive)->toBeFalse();
    expect($secondDoc->remplace_document_id)->toBe($firstDoc->id);
    Storage::disk('local')->assertExists($secondDoc->chemin_prive);

    $replaceLog = Activity::where('event', 'replaced')->first();
    expect($replaceLog)->not->toBeNull();
    expect($replaceLog->properties['ancien_document_id'] ?? null)->toBe($firstDoc->id);
});

it('denies document access without clients.documents.voir, rejects guessed URLs, and logs consultations', function (): void {
    $storage = app(SecureDocumentStorage::class);
    $dossier = Dossier::factory()->create();
    $file = UploadedFile::fake()->image('cip.jpg', 800, 600);
    $document = $storage->storeForDossier($dossier, DocumentType::CipClient, $file);

    $unauthorized = User::factory()->create();
    $unauthorized->assignRole('secretaire');
    $unauthorized->givePermissionTo('clients.voir'); // Sans clients.documents.voir

    $this->actingAs($unauthorized)
        ->get(route('admin.documents.show', $document))
        ->assertForbidden();

    // URL devinée (ID inexistant ou signature falsifiée) refusée
    $authorized = User::factory()->create();
    $authorized->assignRole('secretaire');
    $authorized->givePermissionTo('clients.documents.voir');

    $this->actingAs($authorized)->get('/admin/documents/999999')->assertNotFound();
    $this->actingAs($authorized)->get('/admin/documents/'.$document->id.'/signed?signature=tampered')->assertForbidden();

    // Accès valide via URL signée temporaire + traçabilité consultation
    Activity::query()->delete();
    $signedUrl = URL::temporarySignedRoute('admin.documents.signed', now()->addMinutes(10), ['document' => $document]);

    $this->actingAs($authorized)->get($signedUrl)->assertOk();

    expect(Activity::where('event', 'viewed')->where('subject_type', Document::class)->where('subject_id', $document->id)->count())->toBe(1);
});
