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
use App\Notifications\DossierRefuseNotification;
use App\Services\PdfDocumentService;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Config::set('cache.default', 'array');
    Cache::flush();
});

function createValidationRoleUser(UserRole $role): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);

    return $user;
}

function makeValidationDossier(User $accueil, User $visite, DossierStatut $statut = DossierStatut::Soumis, ?int $distanceMeters = 35): Dossier
{
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    $client = Client::create([
        'nom' => 'HOUNGBEDJI',
        'prenom' => 'Pascal',
        'date_naissance' => '1989-08-20',
        'telephone' => '+2290197'.random_int(100000, 999999),
        'adresse' => 'Akpakpa, Cotonou',
        'cip' => 'CIP-VAL-'.random_int(100000, 999999),
        'numero_droit_taxi' => 'DT-'.random_int(10000, 99999),
    ]);

    Localisation::create([
        'localisable_type' => Client::class,
        'localisable_id' => $client->id,
        'latitude' => 6.3640000,
        'longitude' => 2.4410000,
        'precision_metres' => 10,
        'quartier' => 'Akpakpa',
        'commune' => 'Cotonou',
        'departement' => 'Littoral',
        'point_de_repere' => 'Face station Akpakpa',
    ]);

    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => 'HOUNGBEDJI',
        'prenom' => 'Clarisse',
        'date_naissance' => '1983-01-12',
        'telephone' => '+2290196'.random_int(100000, 999999),
        'adresse' => 'Cadjèhoun, Cotonou',
        'lien_avec_client' => 'Épouse',
        'profession' => 'Couturière',
        'cip' => 'CIP-GARV-'.random_int(100000, 999999),
    ]);

    Localisation::create([
        'localisable_type' => Garant::class,
        'localisable_id' => $garant->id,
        'latitude' => 6.3556200,
        'longitude' => 2.4041800,
        'precision_metres' => 12,
        'quartier' => 'Cadjèhoun',
        'commune' => 'Cotonou',
        'departement' => 'Littoral',
        'point_de_repere' => 'Rue pharmacie Cadjèhoun',
    ]);

    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer BM150',
        'immatriculation' => 'BJ-'.random_int(1000, 9999).'-RB',
        'numero_chassis' => 'MD2AV'.random_int(1000000, 9999999),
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
        'date_fin_estimee' => now()->addMonths(12)->toDateString(),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => $statut,
        'soumis_at' => $statut === DossierStatut::Soumis ? now() : null,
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
        DocumentType::PhotoVisite,
    ] as $type) {
        $storage->storeForDossier($dossier, $type, $img($type->value.'.jpg'), $accueil);
    }

    DossierAvis::create([
        'dossier_id' => $dossier->id,
        'user_id' => $accueil->id,
        'etape' => DossierEtapeAvis::Accueil,
        'role_name' => 'accueil',
        'decision' => 'brouillon_enregistre',
        'contenu' => 'Dossier complet vérifié par l\'Accueil.',
    ]);

    if ($statut !== DossierStatut::Brouillon) {
        DossierAvis::create([
            'dossier_id' => $dossier->id,
            'user_id' => $visite->id,
            'etape' => DossierEtapeAvis::Visite,
            'role_name' => 'visite',
            'decision' => 'soumis_apres_visite',
            'contenu' => 'Domicile confirmé derrière station Akpakpa.',
            'checklist' => ['domicile_verifie' => true, 'garant_joignable' => true],
            'note' => 5,
            'gps_visite_lat' => 6.3642000,
            'gps_visite_lng' => 2.4411500,
            'gps_visite_precision_metres' => 11,
            'gps_visite_captured_at' => now(),
            'distance_ecart_metres' => $distanceMeters,
        ]);
    }

    return $dossier->fresh(['client.localisation', 'garant.localisation', 'motoThermiq', 'activeDocuments', 'avis']);
}

it('restricts Validation visibility to SOUMIS and subsequent dossiers and displays avis, photos, and distance badges', function (): void {
    $accueil = createValidationRoleUser(UserRole::Accueil);
    $visite = createValidationRoleUser(UserRole::Visite);
    $validation = createValidationRoleUser(UserRole::Validation);

    $draft = makeValidationDossier($accueil, $visite, DossierStatut::Brouillon);
    $greenDossier = makeValidationDossier($accueil, $visite, DossierStatut::Soumis, 35);
    $orangeDossier = makeValidationDossier($accueil, $visite, DossierStatut::Soumis, 110);
    $redDossier = makeValidationDossier($accueil, $visite, DossierStatut::Soumis, 240);

    // Accueil & Visite n'accèdent pas à /admin/validation
    $this->actingAs($accueil)->get(route('admin.validation.index'))->assertForbidden();
    $this->actingAs($visite)->get(route('admin.validation.index'))->assertForbidden();

    // Validation ne voit pas BROUILLON (403 via DossierPolicy::view)
    $this->actingAs($validation)->get(route('admin.validation.show', $draft))->assertForbidden();

    // Validation voit SOUMIS + avis Accueil + avis Visite + photos + indicateurs vert/orange/rouge
    $this->actingAs($validation)
        ->get(route('admin.validation.index'))
        ->assertOk()
        ->assertSee($greenDossier->numero)
        ->assertDontSee($draft->numero);

    $this->actingAs($validation)
        ->get(route('admin.validation.show', $greenDossier))
        ->assertOk()
        ->assertSee("Dossier complet vérifié par l'Accueil.")
        ->assertSee('Domicile confirmé derrière station Akpakpa.')
        ->assertSee('Photo de visite à domicile')
        ->assertSee('Écart faible : 35 m (conforme ≤ 50 m)');

    $this->actingAs($validation)
        ->get(route('admin.validation.show', $orangeDossier))
        ->assertOk()
        ->assertSee('Écart modéré : 110 m (≤ 150 m)');

    $this->actingAs($validation)
        ->get(route('admin.validation.show', $redDossier))
        ->assertOk()
        ->assertSee('Écart élevé : 240 m (> 150 m)');
});

it('validates to the Retrait stage without auto-generating a contract and keeps the PDF generator available', function (): void {
    $accueil = createValidationRoleUser(UserRole::Accueil);
    $visite = createValidationRoleUser(UserRole::Visite);
    $validation = createValidationRoleUser(UserRole::Validation);
    $retrait = createValidationRoleUser(UserRole::Retrait);
    $dossier = makeValidationDossier($accueil, $visite, DossierStatut::Soumis, 28);

    $this->actingAs($validation)
        ->post(route('admin.dossiers.valider', $dossier), [
            'version' => $dossier->version,
            'avis' => 'Validation comité OK.',
            'redirect_to' => 'validation',
        ])
        ->assertRedirect(route('admin.validation.show', $dossier));

    $fresh = $dossier->fresh();

    expect($fresh->statut)->toBe(DossierStatut::Valide)
        ->and($fresh->numero_contrat)->toBeNull()
        ->and($fresh->contrat_verification_token)->toBeNull()
        ->and($fresh->contrat_pdf_status)->toBe('none')
        ->and($fresh->activeDocuments()->where('type', DocumentType::ContratLeasing->value)->exists())->toBeFalse();

    $this->actingAs($validation)
        ->get(route('admin.validation.show', $dossier))
        ->assertOk()
        ->assertSee('Valider et transmettre au Retrait')
        ->assertDontSee('Générer le contrat PDF');

    $this->actingAs($retrait)
        ->get(route('admin.retrait.index'))
        ->assertOk()
        ->assertSee($dossier->numero);

    $contratDoc = app(PdfDocumentService::class)
        ->generateAndStoreDossierPdf($fresh, DocumentType::ContratLeasing, $validation);

    expect($contratDoc->sha256)->not->toBeEmpty()
        ->and($contratDoc->verification_token)->not->toBeEmpty()
        ->and($contratDoc->version)->toBe(1)
        ->and(Storage::disk('local')->exists($contratDoc->chemin_prive))->toBeTrue();

    expect(Activity::query()->where('event', 'validated')->where('subject_id', $dossier->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'pdf_generated')->where('subject_id', $contratDoc->id)->exists())->toBeTrue();
});

it('requires a reason on refusal, notifies Accueil in database, and logs audit trace', function (): void {
    $accueil = createValidationRoleUser(UserRole::Accueil);
    $visite = createValidationRoleUser(UserRole::Visite);
    $validation = createValidationRoleUser(UserRole::Validation);
    $dossier = makeValidationDossier($accueil, $visite, DossierStatut::Soumis, 22);

    // Refus sans motif valide -> erreur validation
    $this->actingAs($validation)
        ->post(route('admin.dossiers.refuser', $dossier), ['motif_refus' => 'non'])
        ->assertSessionHasErrors(['motif_refus']);

    // Refus avec motif -> REFUSE + notification Accueil + dashboard badge
    $this->actingAs($validation)
        ->post(route('admin.dossiers.refuser', $dossier), [
            'motif_refus' => 'Photo de carte grise floue, merci de re-numériser.',
        ])
        ->assertRedirect(route('admin.dossiers.index'));

    $fresh = $dossier->fresh();
    expect($fresh->statut)->toBe(DossierStatut::Refuse)
        ->and($fresh->motif_refus)->toBe('Photo de carte grise floue, merci de re-numériser.');

    $notif = $accueil->fresh()->unreadNotifications()
        ->where('type', DossierRefuseNotification::class)
        ->first();

    expect($notif)->not->toBeNull()
        ->and($notif->data['dossier_numero'])->toBe($dossier->numero)
        ->and($notif->data['motif_refus'])->toBe('Photo de carte grise floue, merci de re-numériser.');

    $this->actingAs($accueil)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Notifications récentes')
        ->assertSee('Photo de carte grise floue, merci de re-numériser.');
});
