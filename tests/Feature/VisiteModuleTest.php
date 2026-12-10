<?php

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\DossierAvis;
use App\Models\Garant;
use App\Models\Localisation;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Config::set('soroc.visite.max_distance_meters', 150);
});

function createVisiteUser(UserRole $role = UserRole::Visite): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);

    return $user;
}

function makeVisiteReadyDossier(
    User $accueil,
    ?User $visite = null,
    array $locOverrides = [],
    DossierStatut $statut = DossierStatut::Brouillon
): Dossier {
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    $client = Client::create([
        'nom' => 'ZINSOU',
        'prenom' => 'Éric',
        'date_naissance' => '1990-06-15',
        'telephone' => '+2290197'.random_int(100000, 999999),
        'adresse' => 'Cadjèhoun, Cotonou',
        'cip' => 'CIP-VIS-'.random_int(100000, 999999),
        'numero_droit_taxi' => 'DT-'.random_int(10000, 99999),
    ]);

    Localisation::create(array_merge([
        'localisable_type' => Client::class,
        'localisable_id' => $client->id,
        'latitude' => 6.3556200,
        'longitude' => 2.4041800,
        'precision_metres' => 10,
        'quartier' => 'Cadjèhoun',
        'commune' => 'Cotonou',
        'departement' => 'Littoral',
        'point_de_repere' => 'Derrière pharmacie Cadjèhoun',
    ], $locOverrides));

    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => 'ZINSOU',
        'prenom' => 'Mireille',
        'date_naissance' => '1984-03-11',
        'telephone' => '+2290196'.random_int(100000, 999999),
        'adresse' => 'Akpakpa, Cotonou',
        'lien_avec_client' => 'Sœur',
        'profession' => 'Commerçante',
        'cip' => 'CIP-GAR-'.random_int(100000, 999999),
    ]);

    Localisation::create([
        'localisable_type' => Garant::class,
        'localisable_id' => $garant->id,
        'latitude' => 6.3640000,
        'longitude' => 2.4410000,
        'precision_metres' => 15,
        'quartier' => 'Akpakpa',
        'commune' => 'Cotonou',
        'departement' => 'Littoral',
        'point_de_repere' => 'Carrefour Sobebra',
    ]);

    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer BM150',
        'immatriculation' => 'BJ-'.random_int(1000, 9999).'-RB',
        'numero_chassis' => 'MD2A'.random_int(10000000, 99999999),
        'etat_acquisition' => 'premiere_main',
    ]);

    $dossier = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'client_id' => $client->id,
        'garant_id' => $garant->id,
        'moto_thermiq_id' => $moto->id,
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
        'visite_agent_id' => $visite?->id,
    ]);

    $storage = app(SecureDocumentStorage::class);
    $img = fn (string $n) => UploadedFile::fake()->image($n, 600, 600);
    foreach ([
        DocumentType::CipClientRecto,
        DocumentType::PhotoClient,
        DocumentType::DroitTaxi,
        DocumentType::CipGarant,
        DocumentType::PhotoGarant,
        DocumentType::CarteGrise,
        DocumentType::PhotoMotoThermiq,
    ] as $type) {
        $storage->storeForDossier($dossier, $type, $img($type->value.'.jpg'), $accueil);
    }

    return $dossier->fresh(['client.localisation', 'garant.localisation', 'motoThermiq', 'activeDocuments']);
}

it('shows only BROUILLON dossiers with counters, search, sort and RBAC on Visite dashboard', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = createVisiteUser(UserRole::Visite);
    $validation = createVisiteUser(UserRole::Validation);

    $draftCotonou = makeVisiteReadyDossier($accueil, $visite, ['commune' => 'Cotonou', 'quartier' => 'Cadjèhoun'], DossierStatut::Brouillon);
    $draftCalavi = makeVisiteReadyDossier($accueil, $visite, ['commune' => 'Abomey-Calavi', 'quartier' => 'Godomey'], DossierStatut::Brouillon);
    $unassignedDraft = makeVisiteReadyDossier($accueil, null, ['commune' => 'Cotonou', 'quartier' => 'Agla'], DossierStatut::Brouillon);
    $alreadySubmitted = makeVisiteReadyDossier($accueil, $visite, ['commune' => 'Cotonou', 'quartier' => 'Fidjrossè'], DossierStatut::Soumis);

    $this->actingAs($accueil)->get(route('admin.visites.index'))->assertForbidden();
    $this->actingAs($validation)->get(route('admin.visites.index'))->assertForbidden();

    $this->actingAs($visite)
        ->get(route('admin.visites.index', ['commune' => 'Calavi', 'sort' => 'commune', 'direction' => 'asc']))
        ->assertOk()
        ->assertSee($draftCalavi->numero)
        ->assertDontSee($draftCotonou->numero)
        ->assertDontSee($unassignedDraft->numero)
        ->assertDontSee($alreadySubmitted->numero)
        ->assertSee('À visiter (BROUILLON)');

    // Fiche de visite affiche localisations lecture seule + liens Google Maps & WhatsApp
    $this->actingAs($visite)
        ->get(route('admin.visites.show', $draftCotonou))
        ->assertOk()
        ->assertSee('Itinéraire Google Maps', false)
        ->assertSee('Partager sur WhatsApp', false)
        ->assertDontSee('data-prefix="visite_client_"', false)
        ->assertDontSee('data-prefix="visite_garant_"', false)
        ->assertSee("Seuil d'écart : 150 m", false);
});

it('allows an assigned user with the visit permission to open and correct a dossier without clients.voir', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $visite->givePermissionTo('dossiers.visite.soumettre');
    $dossier = makeVisiteReadyDossier($accueil, $visite);

    $this->actingAs($visite)
        ->get(route('admin.visites.show', $dossier))
        ->assertOk();

    $this->actingAs($visite)
        ->put(route('admin.visites.localisation', $dossier), [
            'latitude' => 6.3612345,
            'longitude' => 2.4123456,
            'point_de_repere' => 'Portail bleu face maquis',
        ])
        ->assertRedirect(route('admin.visites.show', $dossier));

    expect($dossier->fresh(['client.localisation'])->client->localisation->latitude)
        ->toBe(6.3612345);
});

it('returns actionable field errors when required visit submission fields are missing', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = createVisiteUser(UserRole::Visite);
    $dossier = makeVisiteReadyDossier($accueil, $visite);

    $this->actingAs($visite)
        ->postJson(route('admin.api.visites.sync', $dossier), [
            'sync_token' => 'missing-required-visit-fields',
            'version' => $dossier->version,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.avis.0', 'Veuillez saisir votre avis de visite à domicile avant de soumettre.')
        ->assertJsonPath('errors.signature_agent.0', 'La signature de l’agent de visite est obligatoire.')
        ->assertJsonPath('errors.signature_client.0', 'La signature du client est obligatoire.')
        ->assertJsonPath('errors.signature_garant.0', 'La signature du garant est obligatoire.');

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Brouillon)
        ->and($dossier->activeDocuments()->where('type', DocumentType::DocumentVisiteSigne)->exists())->toBeFalse();
});

it('allows Accueil to assign only draft dossiers and exposes them only to their visitor', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = createVisiteUser(UserRole::Visite);
    $otherVisite = createVisiteUser(UserRole::Visite);
    $dossier = makeVisiteReadyDossier($accueil, null, [], DossierStatut::Brouillon);
    $incomplete = makeVisiteReadyDossier($accueil, null, [], DossierStatut::Incomplet);

    $this->actingAs($accueil)
        ->get(route('admin.visites.affectations'))
        ->assertOk()
        ->assertSee($dossier->numero)
        ->assertDontSee($incomplete->numero);

    $this->actingAs($visite)
        ->get(route('admin.visites.affectations'))
        ->assertForbidden();

    $this->actingAs($accueil)
        ->post(route('admin.visites.affecter', $dossier), ['visiteur_id' => $visite->id])
        ->assertRedirect(route('admin.visites.affectations'));

    expect($dossier->fresh()->visite_agent_id)->toBe($visite->id);

    $this->actingAs($visite)
        ->get(route('admin.visites.show', $dossier))
        ->assertOk();

    $this->actingAs($accueil)
        ->post(route('admin.visites.affecter', $incomplete), ['visiteur_id' => $visite->id])
        ->assertSessionHasErrors('dossier');

    $incomplete->update(['visite_agent_id' => $visite->id]);
    $this->actingAs($visite)
        ->post(route('admin.dossiers.soumettre-visite', $incomplete), [])
        ->assertForbidden();

    $this->actingAs($visite)
        ->get(route('admin.visites.show', $incomplete))
        ->assertForbidden();

    $this->actingAs($otherVisite)
        ->get(route('admin.visites.show', $dossier))
        ->assertForbidden();
});

it('rejects GPS precisions above 50 000 metres with explicit French validation errors', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = createVisiteUser(UserRole::Visite);
    $dossier = makeVisiteReadyDossier($accueil, $visite, [], DossierStatut::Brouillon);
    $dummyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $this->actingAs($visite)
        ->postJson(route('admin.api.visites.sync', $dossier), [
            'sync_token' => 'sync-gps-precision-too-high',
            'version' => $dossier->version,
            'avis' => 'Compte rendu de visite complet.',
            'gps_visite_precision_metres' => 50001,
            'gps_garant_precision_metres' => 50001,
            'signature_agent' => $dummyPng,
            'signature_client' => $dummyPng,
            'signature_garant' => $dummyPng,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors([
            'gps_visite_precision_metres',
            'gps_garant_precision_metres',
        ]);

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Brouillon);
});

it('requires an explanation comment when GPS visit distance exceeds configurable threshold and stores photos/checklist/GPS', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = createVisiteUser(UserRole::Visite);
    $dossier = makeVisiteReadyDossier($accueil, $visite, [], DossierStatut::Brouillon); // 6.3556200, 2.4041800

    $dummyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    // ~2.5 km away (> 150 m) sans commentaire_ecart => 422
    $this->actingAs($visite)
        ->post(route('admin.api.visites.sync', $dossier), [
            'sync_token' => 'sync-threshold-fail',
            'version' => $dossier->version,
            'avis' => 'Visite effectuée mais loin du point saisi.',
            'note' => 4,
            'checklist' => ['domicile_verifie' => true, 'garant_joignable' => true],
            'gps_visite_lat' => 6.3780000,
            'gps_visite_lng' => 2.4041800,
            'gps_visite_precision_metres' => 14,
            'gps_visite_captured_at' => now()->toIso8601String(),
            'signature_agent' => $dummyPng,
            'signature_client' => $dummyPng,
            'signature_garant' => $dummyPng,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonPath('status', 'validation_error');

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Brouillon);

    // Avec commentaire_ecart obligatoire et photos de visite => OK -> SOUMIS
    $photo = UploadedFile::fake()->image('visite_terrain.jpg', 900, 700);
    $resp = $this->actingAs($visite)
        ->post(route('admin.api.visites.sync', $dossier), [
            'sync_token' => 'sync-threshold-ok',
            'version' => $dossier->version,
            'avis' => 'Domicile vérifié en présence du garant et des voisins.',
            'note' => 5,
            'checklist' => ['domicile_verifie' => '1', 'garant_joignable' => '1', 'activite_taxi' => '1'],
            'gps_visite_lat' => 6.3780000,
            'gps_visite_lng' => 2.4041800,
            'gps_visite_precision_metres' => 14,
            'gps_visite_captured_at' => now()->toIso8601String(),
            'commentaire_ecart' => 'Point initial placé au carrefour principal, maison située dans la ruelle.',
            'photos' => [$photo],
            'signature_agent' => $dummyPng,
            'signature_client' => $dummyPng,
            'signature_garant' => $dummyPng,
        ], ['Accept' => 'application/json']);

    $resp->assertOk()->assertJsonPath('status', 'synced')->assertJsonPath('dossier.statut', 'soumis');

    $fresh = $dossier->fresh(['avis', 'activeDocuments']);
    $visiteAvis = $fresh->avis->where('etape', DossierEtapeAvis::Visite)->firstOrFail();

    expect($fresh->statut)->toBe(DossierStatut::Soumis)
        ->and($visiteAvis->distance_ecart_metres)->toBeGreaterThan(150)
        ->and($visiteAvis->gps_visite_precision_metres)->toBe(14)
        ->and($visiteAvis->gps_visite_captured_at)->not->toBeNull()
        ->and($visiteAvis->commentaire_ecart)->toContain('carrefour principal')
        ->and($fresh->activeDocuments->where('type', DocumentType::PhotoVisite)->count())->toBe(1)
        ->and($fresh->activeDocuments->where('type', DocumentType::DocumentVisiteSigne)->count())->toBe(1);
});

it('rejects visit report submission without the three required on-screen signatures', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = createVisiteUser(UserRole::Visite);
    $dossier = makeVisiteReadyDossier($accueil, $visite, [], DossierStatut::Brouillon);

    $this->actingAs($visite)
        ->postJson(route('admin.api.visites.sync', $dossier), [
            'sync_token' => 'missing-signed-visit-document',
            'version' => $dossier->version,
            'avis' => 'Visite terminée chez le client.',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.signature_agent.0', 'La signature de l’agent de visite est obligatoire.')
        ->assertJsonPath('errors.signature_client.0', 'La signature du client est obligatoire.')
        ->assertJsonPath('errors.signature_garant.0', 'La signature du garant est obligatoire.');

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Brouillon)
        ->and($dossier->activeDocuments()->where('type', DocumentType::DocumentVisiteSigne)->exists())->toBeFalse();
});

it('audits old and new localisation values when Visite corrects client domicile coordinates', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = createVisiteUser(UserRole::Visite);
    $dossier = makeVisiteReadyDossier($accueil, $visite);

    $this->actingAs($visite)
        ->put(route('admin.visites.localisation', $dossier), [
            'latitude' => 6.3612345,
            'longitude' => 2.4123456,
            'precision_metres' => 8,
            'commune' => 'Cotonou',
            'quartier' => 'Haie Vive',
            'departement' => 'Littoral',
            'point_de_repere' => 'Portail bleu face maquis',
            'source' => 'GPS',
            'motif_correction' => 'Erreur de quartier lors de la saisie au guichet',
        ])
        ->assertRedirect(route('admin.visites.show', $dossier));

    $freshLoc = $dossier->fresh(['client.localisation'])->client->localisation;
    expect($freshLoc->quartier)->toBe('Haie Vive')
        ->and($freshLoc->latitude)->toBe(6.3612345);

    $audit = Activity::query()
        ->where('log_name', 'localisation')
        ->where('event', 'localisation_corrected')
        ->where('subject_id', $dossier->id)
        ->latest('id')
        ->firstOrFail();

    expect(data_get($audit->properties, 'ancienne_valeur.quartier'))->toBe('Cadjèhoun')
        ->and(data_get($audit->properties, 'nouvelle_valeur.quartier'))->toBe('Haie Vive')
        ->and(data_get($audit->properties, 'motif'))->toBe('Erreur de quartier lors de la saisie au guichet');
});

it('returns a clear forbidden response instead of 404 when a dossier is not assigned to the visitor', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $assignedVisitor = createVisiteUser(UserRole::Visite);
    $otherVisitor = createVisiteUser(UserRole::Visite);
    $dossier = makeVisiteReadyDossier($accueil, $assignedVisitor);

    $dummyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $this->actingAs($otherVisitor)
        ->postJson(route('admin.api.visites.sync', $dossier), [
            'sync_token' => 'offline-unassigned-token',
            'version' => $dossier->version,
            'avis' => 'Compte rendu de visite complet.',
            'signature_agent' => $dummyPng,
            'signature_client' => $dummyPng,
            'signature_garant' => $dummyPng,
        ])
        ->assertForbidden()
        ->assertJsonPath('status', 'forbidden')
        ->assertJsonPath('message', 'Ce dossier n’est pas affecté à votre compte Visite. Demandez à un gestionnaire de l’affecter avant la soumission.');

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Brouillon);
});

it('handles idempotent offline sync tokens and rejects stale versions with HTTP 409 conflict', function (): void {
    $accueil = createVisiteUser(UserRole::Accueil);
    $visite = createVisiteUser(UserRole::Visite);
    $dossier = makeVisiteReadyDossier($accueil, $visite);
    $initialVersion = $dossier->version;

    $dummyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $payload = fn (string $syncToken, int $version): array => [
        'sync_token' => $syncToken,
        'version' => $version,
        'avis' => 'Compte rendu hors ligne complet, domicile et moto conformes.',
        'note' => 5,
        'checklist' => ['domicile_verifie' => true],
        'gps_visite_lat' => 6.3556300,
        'gps_visite_lng' => 2.4041900,
        'gps_visite_precision_metres' => 9,
        'signature_agent' => $dummyPng,
        'signature_client' => $dummyPng,
        'signature_garant' => $dummyPng,
    ];

    // Premier envoi : soumet BROUILLON -> SOUMIS et incrémente version
    $first = $this->actingAs($visite)
        ->post(route('admin.api.visites.sync', $dossier), $payload('offline-token-abc-123', $initialVersion), ['Accept' => 'application/json']);

    $first->assertOk()
        ->assertJsonPath('status', 'synced')
        ->assertJsonPath('dossier.statut', 'soumis');

    // Rejeu réseau identique avec le même sync_token : 200 idempotent sans doublon d'avis
    $replay = $this->actingAs($visite)
        ->post(route('admin.api.visites.sync', $dossier), $payload('offline-token-abc-123', $initialVersion), ['Accept' => 'application/json']);

    $replay->assertOk()
        ->assertJsonPath('status', 'already_synced');

    expect(DossierAvis::query()
        ->where('dossier_id', $dossier->id)
        ->where('etape', DossierEtapeAvis::Visite->value)
        ->count())->toBe(1);

    // Nouveau sync_token depuis un autre appareil avec une ancienne version => 409 Conflict
    $conflict = $this->actingAs($visite)
        ->post(route('admin.api.visites.sync', $dossier), $payload('offline-token-stale-device-2', $initialVersion), ['Accept' => 'application/json']);

    $conflict->assertStatus(409)
        ->assertJsonPath('status', 'conflict')
        ->assertJsonPath('conflict', true);
});
