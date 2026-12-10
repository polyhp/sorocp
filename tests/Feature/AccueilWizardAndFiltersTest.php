<?php

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Enums\UserRole;
use App\Jobs\GenerateDocumentThumbnailJob;
use App\Livewire\AccueilInscriptionWizard;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\Localisation;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

function createAccueilTestUser(UserRole $role = UserRole::Accueil): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);

    return $user;
}

it('restricts assistant route access to roles with clients.creer', function (): void {
    $accueil = createAccueilTestUser(UserRole::Accueil);
    $visite = createAccueilTestUser(UserRole::Visite);

    $this->actingAs($visite)
        ->get(route('admin.clients.accueil-wizard'))
        ->assertForbidden();

    $this->actingAs($accueil)
        ->get(route('admin.clients.accueil-wizard'))
        ->assertOk()
        ->assertSee('Module ACCUEIL');
});

it('completes the 6-step Accueil wizard as draft and without capturing a registration location', function (): void {
    $accueil = createAccueilTestUser(UserRole::Accueil);
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    $this->actingAs($accueil);

    $component = Livewire::test(AccueilInscriptionWizard::class)
        // Étape 1 : Client + Droit taxi
        ->set('nom', 'AGBOTON')
        ->set('prenom', 'Romaric')
        ->set('date_naissance', '1992-05-14')
        ->set('telephone', '+2290197001122')
        ->set('adresse', 'Cotonou, Cadjèhoun Carré 14')
        ->set('cip', 'CIP-ACC-998811')
        ->set('numero_droit_taxi', 'DT-COT-7744')
        ->set('date_expiration_droit_taxi', '2027-12-31')
        ->set('droitTaxiFile', UploadedFile::fake()->image('droit_taxi.jpg', 900, 700))
        ->set('photoClientFile', UploadedFile::fake()->image('client.jpg', 900, 900))
        ->set('cipRectoFile', UploadedFile::fake()->image('cip.jpg', 800, 600))
        ->call('nextStep')
        ->assertSet('step', 2)
        // Étape 2 : la localisation sera définie par l'agent Visite
        ->call('nextStep')
        ->assertSet('step', 3)
        // Étape 3 : Garant avec profession, lieu de travail et "Même adresse que le client"
        ->set('garant_nom', 'AGBOTON')
        ->set('garant_prenom', 'Claudine')
        ->set('garant_date_naissance', '1985-03-10')
        ->set('garant_telephone', '+2290196003344')
        ->set('garant_lien_avec_client', 'Sœur aînée')
        ->set('garant_profession', 'Commerçante')
        ->set('garant_cip', 'CIP-GAR-554433')
        ->set('garant_lieu_travail', 'Marché Dantokpa')
        ->set('sameAsClientAddress', true)
        ->set('cipGarantFile', UploadedFile::fake()->image('cip_garant.jpg', 800, 600))
        ->set('photoGarantFile', UploadedFile::fake()->image('photo_garant.jpg', 800, 800))
        ->call('nextStep')
        ->assertSet('step', 4)
        // Étape 4 : Moto Thermiq + Formule
        ->set('modele', 'Thermiq Boxer BM150')
        ->set('immatriculation', 'BJ-8811-RB')
        ->set('numero_chassis', 'MD2A11CY99887766')
        ->set('etat_acquisition', 'premiere_main')
        ->set('carteGriseFile', UploadedFile::fake()->image('carte_grise.jpg', 900, 700))
        ->set('photoMotoThermiqFile', UploadedFile::fake()->image('moto_thermiq.jpg', 900, 700))
        ->set('contract_type_id', $contractType->id)
        ->set('acompte', 25000)
        ->call('nextStep')
        ->assertSet('step', 5)
        // Étape 5 : Avis de l'Accueil
        ->set('avis_accueil', 'Client sérieux, pièces originales vérifiées au guichet.')
        ->call('nextStep')
        ->assertSet('step', 6)
        // Étape 6 : enregistrement final comme incomplet
        ->call('saveDraftFinal');

    $dossierId = $component->get('dossierId');
    $dossier = Dossier::with(['client.localisation', 'garant.localisation', 'motoThermiq', 'avis', 'activeDocuments'])
        ->findOrFail($dossierId);

    $component->assertRedirect(route('admin.dossiers.show', $dossier));

    expect($dossier->statut)->toBe(DossierStatut::Brouillon)
        ->and($dossier->client->date_expiration_droit_taxi?->toDateString())->toBe('2027-12-31')
        ->and($dossier->client->localisation)->toBeNull()
        ->and($dossier->garant->profession)->toBe('Commerçante')
        ->and($dossier->garant->lieu_travail)->toBe('Marché Dantokpa')
        ->and($dossier->garant->meme_adresse_client)->toBeTrue()
        ->and($dossier->garant->localisation)->toBeNull()
        ->and($dossier->motoThermiq->immatriculation)->toBe('BJ-8811-RB')
        ->and($dossier->avis->where('etape', DossierEtapeAvis::Accueil)->first()?->contenu)
        ->toBe('Client sérieux, pièces originales vérifiées au guichet.')
        ->and($dossier->activeDocuments)->toHaveCount(7);

    // Reprise du dossier incomplet sans localisation saisie à l'inscription
    Livewire::test(AccueilInscriptionWizard::class, ['dossierId' => $dossier->id])
        ->assertSet('nom', 'AGBOTON')
        ->assertSet('garant_profession', 'Commerçante')
        ->assertSet('garant_lieu_travail', 'Marché Dantokpa')
        ->assertSet('sameAsClientAddress', true)
        ->assertSet('date_expiration_droit_taxi', '2027-12-31');
});

it('allows an empty Accueil registration and stores it with the incomplete status', function (): void {
    $accueil = createAccueilTestUser(UserRole::Accueil);
    $this->actingAs($accueil);

    $component = Livewire::test(AccueilInscriptionWizard::class)
        ->call('nextStep')
        ->call('nextStep')
        ->call('nextStep')
        ->call('nextStep')
        ->call('nextStep')
        ->call('saveDraftFinal')
        ->assertHasNoErrors();

    $dossier = Dossier::query()->findOrFail($component->get('dossierId'));

    expect($dossier->statut)->toBe(DossierStatut::Incomplet)
        ->and($dossier->client)->not->toBeNull()
        ->and($dossier->client->nom)->toBeNull()
        ->and($dossier->client->localisation)->toBeNull();
});

it('detects duplicate phone, CIP, plate and chassis in real time inside the Livewire wizard', function (): void {
    $accueil = createAccueilTestUser(UserRole::Accueil);

    $existingClient = Client::create([
        'nom' => 'EXISTANT',
        'prenom' => 'Jean',
        'date_naissance' => '1990-01-01',
        'telephone' => '+2290197998877',
        'adresse' => 'Cotonou',
        'cip' => 'CIP-DUP-0001',
        'numero_droit_taxi' => 'DT-0001',
    ]);

    MotoThermiq::create([
        'client_id' => $existingClient->id,
        'modele' => 'Thermiq Boxer',
        'immatriculation' => 'BJ-9999-RB',
        'numero_chassis' => 'CHASSIS-DUP-9999',
        'etat_acquisition' => 'premiere_main',
    ]);

    $this->actingAs($accueil);

    Livewire::test(AccueilInscriptionWizard::class)
        ->set('telephone', '+2290197998877')
        ->assertHasErrors(['telephone'])
        ->set('cip', 'CIP-DUP-0001')
        ->assertHasErrors(['cip'])
        ->set('immatriculation', 'bj-9999-rb')
        ->assertHasErrors(['immatriculation'])
        ->set('numero_chassis', 'chassis-dup-9999')
        ->assertHasErrors(['numero_chassis']);
});

it('queues WebP thumbnail generation and serves miniature when vue=miniature', function (): void {
    Queue::fake();

    $accueil = createAccueilTestUser(UserRole::Accueil);
    $dossier = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $accueil->id,
    ]);

    $doc = app(SecureDocumentStorage::class)->storeForDossier(
        $dossier,
        DocumentType::PhotoMotoThermiq,
        UploadedFile::fake()->image('moto.jpg', 1200, 900),
        $accueil
    );

    Queue::assertPushed(GenerateDocumentThumbnailJob::class, fn ($job) => $job->documentId === $doc->id);

    // Execute job synchronously to verify generated thumbnail + HTTP miniature response
    (new GenerateDocumentThumbnailJob($doc->id))->handle();

    expect(Storage::disk('local')->exists(GenerateDocumentThumbnailJob::thumbnailPath($doc)))->toBeTrue();

    $this->actingAs($accueil)
        ->get(route('admin.documents.show', ['document' => $doc, 'vue' => 'miniature']))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp');
});

it('filters dossiers by commune and quartier and uses cursorPaginate', function (): void {
    $accueil = createAccueilTestUser(UserRole::Accueil);

    $client1 = Client::create([
        'nom' => 'KODJO',
        'prenom' => 'Eric',
        'date_naissance' => '1990-01-01',
        'telephone' => '+2290191000001',
        'adresse' => 'Cadjèhoun',
        'cip' => 'CIP-FILT-1',
        'numero_droit_taxi' => 'DT-F1',
    ]);
    Localisation::create([
        'localisable_type' => Client::class,
        'localisable_id' => $client1->id,
        'latitude' => 6.3556,
        'longitude' => 2.4041,
        'commune' => 'Cotonou',
        'quartier' => 'Cadjèhoun',
        'point_de_repere' => 'Carrefour Cadjèhoun',
    ]);
    $d1 = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'client_id' => $client1->id,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $accueil->id,
    ]);

    $client2 = Client::create([
        'nom' => 'TOSSOU',
        'prenom' => 'Blaise',
        'date_naissance' => '1991-02-02',
        'telephone' => '+2290191000002',
        'adresse' => 'Godomey',
        'cip' => 'CIP-FILT-2',
        'numero_droit_taxi' => 'DT-F2',
    ]);
    Localisation::create([
        'localisable_type' => Client::class,
        'localisable_id' => $client2->id,
        'latitude' => 6.3910,
        'longitude' => 2.3450,
        'commune' => 'Abomey-Calavi',
        'quartier' => 'Godomey',
        'point_de_repere' => 'Échangeur Godomey',
    ]);
    $d2 = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'client_id' => $client2->id,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $accueil->id,
    ]);

    $response = $this->actingAs($accueil)
        ->get(route('admin.dossiers.index', ['commune' => 'Abomey-Calavi', 'quartier' => 'Godomey']));

    $response->assertOk()
        ->assertSee($d2->numero)
        ->assertDontSee($d1->numero)
        ->assertViewHas('dossiers', fn ($paginator): bool => $paginator instanceof CursorPaginator);
});

it('allows Accueil to upload signed post-contract scans later in the workflow while blocking unauthorized roles', function (): void {
    $accueil = createAccueilTestUser(UserRole::Accueil);
    $visite = createAccueilTestUser(UserRole::Visite);

    $dossier = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'statut' => DossierStatut::Valide,
        'agent_id' => $accueil->id,
    ]);

    $pdf = UploadedFile::fake()->createWithContent('attestation_signee.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");

    $this->actingAs($visite)
        ->post(route('admin.dossiers.documents.store', $dossier), [
            'type' => DocumentType::AttestationMiseDisposition->value,
            'file' => $pdf,
        ])
        ->assertForbidden();

    $this->actingAs($accueil)
        ->post(route('admin.dossiers.documents.store', $dossier), [
            'type' => DocumentType::AttestationMiseDisposition->value,
            'file' => $pdf,
        ])
        ->assertRedirect();

    expect(Document::query()
        ->where('dossier_id', $dossier->id)
        ->where('type', DocumentType::AttestationMiseDisposition->value)
        ->exists())->toBeTrue();
});
