<?php

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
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
use App\Notifications\RetraitNonConformeNotification;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

function createModuleUser(UserRole $role): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);

    return $user;
}

function makeStageDossier(User $accueil, DossierStatut $statut, ?User $validateur = null): Dossier
{
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    $client = Client::create([
        'nom' => 'DOSSA',
        'prenom' => 'Hervé',
        'date_naissance' => '1991-09-10',
        'telephone' => '+2290197'.random_int(100000, 999999),
        'adresse' => 'Cotonou, Akpakpa',
        'cip' => 'CIP-RL-'.random_int(100000, 999999),
        'numero_droit_taxi' => 'DT-'.random_int(10000, 99999),
    ]);

    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => 'DOSSA',
        'prenom' => 'Aline',
        'date_naissance' => '1986-04-04',
        'telephone' => '+2290196'.random_int(100000, 999999),
        'adresse' => 'Cotonou',
        'lien_avec_client' => 'Sœur',
        'cip' => 'CIP-GRL-'.random_int(100000, 999999),
    ]);

    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer BM150',
        'immatriculation' => 'BJ-'.random_int(1000, 9999).'-RB',
        'numero_chassis' => 'MD2RL'.random_int(1000000, 9999999),
        'etat_acquisition' => 'premiere_main',
    ]);

    $dossier = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'numero_contrat' => Dossier::generateNumero('CTR', 5),
        'contrat_verification_token' => 'tok-'.random_int(100000, 999999),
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
        'valide_at' => in_array($statut, [DossierStatut::Valide, DossierStatut::RetraitFait], true) ? now() : null,
        'valide_par' => $validateur?->id,
        'retrait_at' => $statut === DossierStatut::RetraitFait ? now() : null,
        'agent_id' => $accueil->id,
    ]);

    $storage = app(SecureDocumentStorage::class);
    $img = fn (string $n) => UploadedFile::fake()->image($n, 500, 500);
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

    return $dossier->fresh(['client', 'motoThermiq', 'activeDocuments']);
}

it('lists only VALIDE unretrieved dossiers on Retrait module, validates conformity with photos/signature/PDF, and notifies Validation on non-conformity', function (): void {
    $accueil = createModuleUser(UserRole::Accueil);
    $validation = createModuleUser(UserRole::Validation);
    $retrait = createModuleUser(UserRole::Retrait);

    $valideDossier = makeStageDossier($accueil, DossierStatut::Valide, $validation);
    $otherDraft = makeStageDossier($accueil, DossierStatut::Brouillon);
    $alreadyRetired = makeStageDossier($accueil, DossierStatut::RetraitFait, $validation);
    $nonConformeDossier = makeStageDossier($accueil, DossierStatut::Valide, $validation);

    // RBAC
    $this->actingAs($accueil)->get(route('admin.retrait.index'))->assertForbidden();

    // Liste VALIDE non retirés uniquement
    $this->actingAs($retrait)
        ->get(route('admin.retrait.index'))
        ->assertOk()
        ->assertSee($valideDossier->numero)
        ->assertDontSee($otherDraft->numero)
        ->assertDontSee($alreadyRetired->numero);

    // Écran de contrôle montre plaque, châssis et photos
    $this->actingAs($retrait)
        ->get(route('admin.retrait.show', $valideDossier))
        ->assertOk()
        ->assertSee($valideDossier->motoThermiq->immatriculation)
        ->assertSee($valideDossier->motoThermiq->numero_chassis)
        ->assertSee('Photo de la moto Thermiq')
        ->assertSee('name="signature_agent"', false)
        ->assertSee('capture="environment"', false)
        ->assertSee('Choisir dans les fichiers');

    // Signalement non-conformité avec motif + photo -> reste VALIDE + notification Validation
    $this->actingAs($retrait)
        ->post(route('admin.retrait.non-conforme', $nonConformeDossier), [
            'motif' => 'Numéro de châssis gravé ne correspond pas à la carte grise.',
            'photos' => [UploadedFile::fake()->image('chassis_anomalie.jpg', 600, 400)],
        ])
        ->assertRedirect(route('admin.retrait.show', $nonConformeDossier));

    expect($nonConformeDossier->fresh()->statut)->toBe(DossierStatut::Valide)
        ->and($validation->fresh()->unreadNotifications()->where('type', RetraitNonConformeNotification::class)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'retrait_non_conforme')->where('subject_id', $nonConformeDossier->id)->exists())->toBeTrue();

    // Validation conforme avec photos état retrait, checklist, avis et signature tablette PNG
    $tinyPngSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    $this->actingAs($retrait)
        ->post(route('admin.retrait.valider', $valideDossier), [
            'checklist' => ['plaque_conforme' => '1', 'chassis_conforme' => '1', 'etat_general_ok' => '1'],
            'avis' => 'Moto Thermiq réceptionnée conforme au parc.',
            'signature_client' => $tinyPngSignature,
            'signature_agent' => $tinyPngSignature,
            'photos' => [UploadedFile::fake()->image('moto_etat_retrait.jpg', 800, 600)],
        ])
        ->assertRedirect(route('admin.retrait.show', $valideDossier));

    $fresh = $valideDossier->fresh(['activeDocuments', 'avis']);
    $bordereau = $fresh->activeDocuments->firstWhere('type', DocumentType::BordereauRetrait);
    $retraitAvis = $fresh->avis->where('etape', DossierEtapeAvis::Retrait)->firstOrFail();

    expect($fresh->statut)->toBe(DossierStatut::RetraitFait)
        ->and($fresh->activeDocuments->where('type', DocumentType::PhotoRetrait)->count())->toBe(1)
        ->and($retraitAvis->checklist['signature_client'] ?? null)->toBe($tinyPngSignature)
        ->and($retraitAvis->checklist['signature_agent'] ?? null)->toBe($tinyPngSignature)
        ->and($bordereau)->not->toBeNull()
        ->and($bordereau->sha256)->not->toBeEmpty()
        ->and(Storage::disk('local')->exists($bordereau->chemin_prive))->toBeTrue();
});

it('handles Livraison stock filtering, transactional reservation/lock preventing double assignment, document verification, and dual PDFs', function (): void {
    $accueil = createModuleUser(UserRole::Accueil);
    $validation = createModuleUser(UserRole::Validation);
    $livraison = createModuleUser(UserRole::Livraison);
    $admin = createModuleUser(UserRole::Admin);

    $dossier1 = makeStageDossier($accueil, DossierStatut::RetraitFait, $validation);
    $dossier2 = makeStageDossier($accueil, DossierStatut::RetraitFait, $validation);

    $motoFree = MotoElectrique::factory()->create([
        'marque' => 'SPIRO',
        'modele' => 'Ekon 2026',
        'numero_chassis' => 'SP-CH-0001',
        'immatriculation' => 'EL-1001-RB',
        'statut' => MotoElectriqueStatut::Disponible,
    ]);
    $motoMaint = MotoElectrique::factory()->create([
        'marque' => 'SPIRO',
        'modele' => 'AutreMod',
        'numero_chassis' => 'SP-CH-0002',
        'statut' => MotoElectriqueStatut::Maintenance,
    ]);

    // Seul Admin gère le stock (Livraison bloqué en 403 sur création/modification stock)
    $this->actingAs($livraison)
        ->post(route('admin.motos-electriques.store'), [
            'marque' => 'SPIRO',
            'modele' => 'Ekon',
            'numero_chassis' => 'SP-UNAUTH',
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.motos-electriques.store'), [
            'marque' => 'SPIRO',
            'modele' => 'Ekon Admin',
            'numero_chassis' => 'SP-ADMIN-01',
            'statut' => MotoElectriqueStatut::Disponible->value,
        ])
        ->assertRedirect(route('admin.motos-electriques.index'));

    expect(MotoElectrique::query()->where('numero_chassis', 'SP-ADMIN-01')->exists())->toBeTrue();

    // Recherche stock libre sur l'écran Livraison (exclut maintenance)
    $this->actingAs($livraison)
        ->get(route('admin.livraison.show', [$dossier1, 'modele' => 'Ekon', 'numero_chassis' => 'SP-CH-0001']))
        ->assertOk()
        ->assertSee('SP-CH-0001')
        ->assertDontSee('SP-CH-0002')
        ->assertSee('name="signature_agent"', false)
        ->assertSee('capture="environment"', false)
        ->assertSee('Choisir dans les fichiers');

    // Réservation atomique -> RESERVEE pour dossier1
    $this->actingAs($livraison)
        ->post(route('admin.livraison.reserver', $dossier1), [
            'moto_electrique_id' => $motoFree->id,
        ])
        ->assertRedirect(route('admin.livraison.show', $dossier1));

    expect($motoFree->fresh()->statut)->toBe(MotoElectriqueStatut::Reservee)
        ->and($motoFree->fresh()->dossier_id)->toBe($dossier1->id);

    // Impossible d'attribuer ou réserver cette même moto à dossier2
    $this->actingAs($livraison)
        ->post(route('admin.livraison.reserver', $dossier2), [
            'moto_electrique_id' => $motoFree->id,
        ])
        ->assertSessionHasErrors(['moto_electrique_id']);

    $docIds = $dossier1->activeDocuments->pluck('id')->all();
    $tinyPngSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    // Validation livraison dossier1 -> moto passe Attribuee (Livrée), dossier LIVRE + Attestation & Bordereau générés
    $this->actingAs($livraison)
        ->post(route('admin.livraison.valider', $dossier1), [
            'moto_electrique_id' => $motoFree->id,
            'verified_documents' => $docIds,
            'droit_taxi_electrique' => UploadedFile::fake()->image('droit_taxi_elec.jpg', 700, 500),
            'avis' => 'Batterie et chargeur contrôlés, livraison conforme.',
            'signature_client' => $tinyPngSignature,
            'signature_agent' => $tinyPngSignature,
        ])
        ->assertRedirect(route('admin.livraison.show', $dossier1));

    $freshDossier = $dossier1->fresh(['activeDocuments', 'motoElectrique', 'avis']);
    $attestation = $freshDossier->activeDocuments->firstWhere('type', DocumentType::AttestationMiseDisposition);
    $bordereauLiv = $freshDossier->activeDocuments->firstWhere('type', DocumentType::BordereauLivraison);
    $livraisonAvis = $freshDossier->avis->firstWhere('etape', DossierEtapeAvis::Livraison);

    expect($freshDossier->statut)->toBe(DossierStatut::Livre)
        ->and($motoFree->fresh()->statut)->toBe(MotoElectriqueStatut::Attribuee)
        ->and($freshDossier->activeDocuments->where('type', DocumentType::DroitTaxiElectrique)->count())->toBe(1)
        ->and($livraisonAvis?->checklist['signature_client'] ?? null)->toBe($tinyPngSignature)
        ->and($livraisonAvis?->checklist['signature_agent'] ?? null)->toBe($tinyPngSignature)
        ->and($attestation)->not->toBeNull()
        ->and($bordereauLiv)->not->toBeNull()
        ->and(Storage::disk('local')->exists($attestation->chemin_prive))->toBeTrue()
        ->and(Storage::disk('local')->exists($bordereauLiv->chemin_prive))->toBeTrue();

    // Impossible d'attribuer la moto déjà livrée à dossier2
    $this->actingAs($livraison)
        ->post(route('admin.livraison.valider', $dossier2), [
            'moto_electrique_id' => $motoFree->id,
            'verified_documents' => $dossier2->activeDocuments->pluck('id')->all(),
            'droit_taxi_electrique' => UploadedFile::fake()->image('droit_taxi_2.jpg', 700, 500),
        ])
        ->assertSessionHasErrors(['moto_electrique_id']);
});
