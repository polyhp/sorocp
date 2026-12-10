<?php

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Enums\MotoElectriqueStatut;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\Localisation;
use App\Models\MotoElectrique;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Services\DossierWorkflowService;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

function createUserWithRole(UserRole $role): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);

    return $user;
}

function makeReadyDraftDossier(User $accueil): Dossier
{
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    $client = Client::create([
        'nom' => 'DOSSOU',
        'prenom' => 'Mathieu',
        'date_naissance' => '1991-04-12',
        'telephone' => '+2290197'.random_int(100000, 999999),
        'adresse' => 'Cotonou, Cadjèhoun',
        'cip' => 'CIP-7R-'.random_int(100000, 999999),
        'numero_droit_taxi' => 'DT-'.random_int(10000, 99999),
    ]);

    Localisation::create([
        'localisable_type' => Client::class,
        'localisable_id' => $client->id,
        'latitude' => 6.3556200,
        'longitude' => 2.4041800,
        'precision_metres' => 10,
        'quartier' => 'Cadjèhoun',
        'commune' => 'Cotonou',
        'departement' => 'Littoral',
        'point_de_repere' => 'Portail vert face pharmacie',
        'source' => 'GPS',
    ]);

    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => 'DOSSOU',
        'prenom' => 'Pascal',
        'date_naissance' => '1965-02-01',
        'telephone' => '+2290196'.random_int(100000, 999999),
        'adresse' => 'Abomey-Calavi, Godomey',
        'lien_avec_client' => 'Oncle',
        'cip' => 'CIP-GAR-7R-'.random_int(100000, 999999),
    ]);

    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer 125',
        'immatriculation' => 'BJ-'.random_int(1000, 9999).'-RB',
        'numero_chassis' => 'CH-7R-'.random_int(100000, 999999),
        'etat_acquisition' => 'premiere_main',
    ]);

    $dossier = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'client_id' => $client->id,
        'garant_id' => $garant->id,
        'moto_thermiq_id' => $moto->id,
        'contract_type_id' => $contractType->id,
        'prix_journalier_fige' => $contractType->prix_journalier_actuel,
        'acompte' => 20000,
        'date_signature' => now()->toDateString(),
        'date_debut' => now()->addDay()->toDateString(),
        'date_fin_estimee' => now()->addDays(240)->toDateString(),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $accueil->id,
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
        $storage->storeForDossier($dossier, $type, UploadedFile::fake()->image("{$type->value}.jpg", 600, 400), $accueil);
    }

    return $dossier->fresh(['client.localisation', 'garant', 'motoThermiq', 'activeDocuments']);
}

it('executes the complete 7-role lifecycle with strict transitions, automatic PDFs, stock lock, and filtered PDF exports', function (): void {
    $accueil = createUserWithRole(UserRole::Accueil);
    $visite = createUserWithRole(UserRole::Visite);
    $validation = createUserWithRole(UserRole::Validation);
    $retrait = createUserWithRole(UserRole::Retrait);
    $livraison = createUserWithRole(UserRole::Livraison);
    $secretariat = createUserWithRole(UserRole::Secretariat);

    $motoElec = MotoElectrique::factory()->create([
        'statut' => MotoElectriqueStatut::Disponible,
    ]);

    // 1. ACCUEIL finalise en BROUILLON avec avis (jamais soumis directement)
    $dossier = makeReadyDraftDossier($accueil);
    $this->actingAs($accueil)
        ->post(route('admin.clients.inscription.submit', $dossier), [
            'avis_accueil' => 'Client complet avec toutes pièces Thermiq.',
        ])
        ->assertRedirect(route('admin.dossiers.show', $dossier));

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Brouillon);

    // VALIDATION ne doit PAS voir les dossiers BROUILLON ni pouvoir soumettre
    $this->actingAs($validation)->get(route('admin.dossiers.show', $dossier))->assertForbidden();
    $this->actingAs($validation)->post(route('admin.dossiers.soumettre-visite', $dossier), ['avis' => 'Test'])->assertForbidden();

    // 2. VISITE voit le brouillon dans son dashboard, capture GPS + checklist et soumet -> SOUMIS
    $this->actingAs($visite)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($dossier->numero);

    $this->actingAs($visite)
        ->post(route('admin.dossiers.soumettre-visite', $dossier), [
            'version' => $dossier->version,
            'avis' => 'Domicile confirmé derrière Bénin Marina, garant présent.',
            'checklist' => ['domicile_verifie' => '1', 'garant_joignable' => '1'],
            'gps_visite_lat' => '6.3557000',
            'gps_visite_lng' => '2.4042500',
        ])
        ->assertRedirect(route('admin.dossiers.index'));

    $dossier->refresh();
    expect($dossier->statut)->toBe(DossierStatut::Soumis)
        ->and($dossier->version)->toBe(2);

    $visiteAvis = $dossier->avis()->where('etape', 'visite')->firstOrFail();
    expect($visiteAvis->distance_ecart_metres)->toBeLessThan(25);

    // 3. VALIDATION voit le dossier SOUMIS + les avis, valide -> VALIDE sans générer le contrat
    $this->actingAs($validation)
        ->get(route('admin.dossiers.show', $dossier))
        ->assertOk()
        ->assertSee('Client complet avec toutes pièces Thermiq')
        ->assertSee('Domicile confirmé derrière Bénin Marina');

    $this->actingAs($validation)
        ->post(route('admin.dossiers.valider', $dossier), [
            'version' => $dossier->version,
            'avis' => 'Dossier approuvé par le comité Validation.',
        ])
        ->assertRedirect(route('admin.dossiers.index'));

    $dossier->refresh();
    expect($dossier->statut)->toBe(DossierStatut::Valide)
        ->and($dossier->activeDocuments()->where('type', DocumentType::ContratLeasing->value)->exists())->toBeFalse()
        ->and($dossier->numero_contrat)->toBeNull();

    // VALIDATION ne peut plus re-valider ni refuser un dossier déjà VALIDÉ (403/422)
    $this->actingAs($validation)->post(route('admin.dossiers.valider', $dossier))->assertSessionHasErrors(['statut']);
    $this->actingAs($validation)->post(route('admin.dossiers.refuser', $dossier), ['motif_refus' => 'Test tardif'])->assertSessionHasErrors(['statut']);

    // 4. RETRAIT confirme le retrait Thermiq -> RETRAIT_FAIT + bordereau de retrait PDF généré
    $this->actingAs($retrait)
        ->post(route('admin.dossiers.retirer', $dossier), [
            'avis' => 'Numéro de châssis et plaque Thermiq conformes.',
        ])
        ->assertRedirect(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'documents']));

    $dossier->refresh();
    expect($dossier->statut)->toBe(DossierStatut::RetraitFait);
    expect($dossier->activeDocuments()->where('type', DocumentType::BordereauRetrait->value)->exists())->toBeTrue();

    // 5. LIVRAISON recherche moto électrique libre, attribue, ajoute droit taxi électrique -> LIVRE + 2 PDF générés
    $this->actingAs($livraison)
        ->getJson(route('admin.motos-electriques.disponibles', ['q' => $motoElec->numero_chassis]))
        ->assertOk()
        ->assertJsonFragment(['numero_chassis' => $motoElec->numero_chassis]);

    $this->actingAs($livraison)
        ->post(route('admin.dossiers.livrer', $dossier), [
            'moto_electrique_id' => $motoElec->id,
            'droit_taxi_electrique' => UploadedFile::fake()->image('droit_taxi_elec.jpg', 800, 600),
            'avis' => 'Moto électrique remise avec accessoires.',
        ])
        ->assertRedirect(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'documents']));

    $dossier->refresh();
    $motoElec->refresh();
    expect($dossier->statut)->toBe(DossierStatut::Livre)
        ->and($dossier->moto_electrique_id)->toBe($motoElec->id)
        ->and($motoElec->statut)->toBe(MotoElectriqueStatut::Attribuee)
        ->and($dossier->activeDocuments()->where('type', DocumentType::DroitTaxiElectrique->value)->exists())->toBeTrue()
        ->and($dossier->activeDocuments()->where('type', DocumentType::AttestationMiseDisposition->value)->exists())->toBeTrue()
        ->and($dossier->activeDocuments()->where('type', DocumentType::BordereauLivraison->value)->exists())->toBeTrue();

    // Vérification hash SHA-256 non nul sur tous les documents générés/uploadés
    foreach ($dossier->activeDocuments as $doc) {
        expect($doc->sha256)->not->toBeNull()->and(strlen($doc->sha256))->toBe(64);
    }

    // 6. Clôture par LIVRAISON -> CLOTURE
    $this->actingAs($livraison)
        ->post(route('admin.dossiers.cloturer', $dossier))
        ->assertRedirect(route('admin.dossiers.show', $dossier));
    expect($dossier->fresh()->statut)->toBe(DossierStatut::Cloture);

    // 7. SECRÉTARIAT imprime/télécharge documents + génère exports PDF filtrés, mais ne peut modifier le workflow
    $documentRetrait = $dossier->activeDocuments()->where('type', DocumentType::BordereauRetrait->value)->firstOrFail();

    $this->actingAs($secretariat)
        ->get(route('admin.documents.show', $documentRetrait))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($secretariat)
        ->get(route('admin.exports.dossiers', ['statut' => DossierStatut::Cloture->value]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($secretariat)
        ->get(route('admin.exports.motos-thermiq'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($secretariat)
        ->get(route('admin.exports.motos-electriques'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($secretariat)
        ->post(route('admin.dossiers.valider', $dossier))
        ->assertForbidden();
});

it('handles REFUSE -> BROUILLON reopening, optimistic version lock, and immutable audit logs', function (): void {
    $accueil = createUserWithRole(UserRole::Accueil);
    $validation = createUserWithRole(UserRole::Validation);
    $dossier = makeReadyDraftDossier($accueil);
    $dossier->update(['statut' => DossierStatut::Soumis, 'soumis_at' => now()]);

    // Conflit de version optimiste détecté si une ancienne version est fournie
    expect(fn () => app(DossierWorkflowService::class)->validateByValidation($dossier, $validation, 'OK', 999))
        ->toThrow(ValidationException::class);

    // Refus avec motif -> REFUSE, puis Accueil réouvre -> BROUILLON
    $this->actingAs($validation)
        ->post(route('admin.dossiers.refuser', $dossier), ['motif_refus' => 'Photo carte grise illisible'])
        ->assertRedirect(route('admin.dossiers.index'));

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Refuse);

    $this->actingAs($accueil)
        ->post(route('admin.dossiers.reouvrir', $dossier), ['avis' => 'Carte grise re-scannée par Accueil'])
        ->assertRedirect(route('admin.dossiers.show', $dossier));

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Brouillon);

    // Immuabilité stricte du journal d'audit : aucune modification ou suppression unitaire possible
    $log = Activity::query()->latest('id')->firstOrFail();
    expect(fn () => $log->update(['description' => 'altération']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
});
