<?php

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Services\DossierOnboardingService;
use App\Services\PaymentStatusService;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

function createDossierStaffUser(array $permissions): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole('secretaire');
    $user->syncPermissions($permissions);

    return $user;
}

function seedCompleteDossier(User $agent, array $overrides = []): Dossier
{
    $contractType = $overrides['contractType'] ?? ContractType::query()->where('est_actif', true)->firstOrFail();

    $client = Client::create([
        'nom' => $overrides['nom'] ?? 'ADJA',
        'prenom' => $overrides['prenom'] ?? 'Brice',
        'date_naissance' => '1990-06-15',
        'telephone' => $overrides['telephone'] ?? '+229019700'.random_int(1000, 9999),
        'adresse' => 'Cotonou, Fidjrossè',
        'cip' => $overrides['cip'] ?? 'CIP-LIFE-'.random_int(10000, 99999),
        'numero_droit_taxi' => 'TX-'.random_int(1000, 9999),
    ]);

    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => 'ADJA',
        'prenom' => 'Michel',
        'date_naissance' => '1968-01-20',
        'telephone' => '+229019600'.random_int(1000, 9999),
        'adresse' => 'Cotonou, Agla',
        'lien_avec_client' => 'Père',
        'cip' => 'CIP-GAR-'.random_int(10000, 99999),
    ]);

    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer 125',
        'immatriculation' => $overrides['immatriculation'] ?? 'BJ-'.random_int(1000, 9999).'-RB',
        'numero_chassis' => $overrides['numero_chassis'] ?? 'CH-BJ-'.random_int(100000, 999999),
        'etat_acquisition' => 'premiere_main',
        'carte_grise_ancien_proprietaire' => false,
    ]);

    $dossier = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'client_id' => $client->id,
        'garant_id' => $garant->id,
        'moto_thermiq_id' => $moto->id,
        'contract_type_id' => $contractType->id,
        'prix_journalier_fige' => $contractType->prix_journalier_actuel,
        'acompte' => 10000,
        'date_signature' => now()->toDateString(),
        'date_debut' => now()->addDay()->toDateString(),
        'date_fin_estimee' => now()->addMonths($contractType->duree_mois)->toDateString(),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => $overrides['statut'] ?? DossierStatut::Soumis,
        'soumis_at' => now(),
        'agent_id' => $agent->id,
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
        $storage->storeForDossier($dossier, $type, UploadedFile::fake()->image("{$type->value}.jpg", 500, 400), $agent);
    }

    return $dossier->fresh(['client', 'garant', 'motoThermiq', 'contractType', 'activeDocuments']);
}

it('shows incomplete dossiers only in the incomplete tab', function (): void {
    $viewer = createDossierStaffUser(['clients.voir']);
    $draft = seedCompleteDossier($viewer, ['statut' => DossierStatut::Brouillon]);
    $incomplete = seedCompleteDossier($viewer, ['statut' => DossierStatut::Incomplet]);
    $incomplete->activeDocuments()->delete();

    $this->actingAs($viewer)
        ->get(route('admin.dossiers.index', ['tab' => 'incomplets']))
        ->assertOk()
        ->assertSee($incomplete->numero)
        ->assertDontSee($draft->numero);

    $this->actingAs($viewer)
        ->get(route('admin.dossiers.index'))
        ->assertOk()
        ->assertSee($draft->numero)
        ->assertDontSee($incomplete->numero);
});

it('moves an incomplete dossier to draft once every mandatory document is available', function (): void {
    $agent = createDossierStaffUser(['clients.voir', 'clients.modifier']);
    $dossier = seedCompleteDossier($agent, ['statut' => DossierStatut::Incomplet]);
    $dossier->activeDocuments()->delete();

    app(DossierOnboardingService::class)->syncIncompleteCompletion($dossier);

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Incomplet);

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
        $storage->storeForDossier($dossier, $type, UploadedFile::fake()->image("{$type->value}.jpg", 500, 400), $agent);
    }

    $completed = app(DossierOnboardingService::class)->syncIncompleteCompletion($dossier);

    expect($completed->statut)->toBe(DossierStatut::Brouillon)
        ->and($completed->visite_agent_id)->toBeNull();
});

it('filters by status, contract type, dates, searches by plate and CIP without N+1 queries', function (): void {
    $viewer = createDossierStaffUser(['clients.voir']);
    $types = ContractType::query()->orderBy('duree_mois')->get();
    $type1 = $types->first();
    $type2 = $types->last();

    $d1 = seedCompleteDossier($viewer, [
        'nom' => 'ZINSOU',
        'immatriculation' => 'BJ-9911-RB',
        'cip' => 'CIP-SEARCH-9911',
        'statut' => DossierStatut::Soumis,
        'contractType' => $type1,
    ]);

    $d2 = seedCompleteDossier($viewer, [
        'nom' => 'GBAGUIDI',
        'immatriculation' => 'BJ-2233-RB',
        'cip' => 'CIP-OTHER-2233',
        'statut' => DossierStatut::Valide,
        'contractType' => $type2,
    ]);

    // Recherche par immatriculation
    $this->actingAs($viewer)
        ->get(route('admin.dossiers.index', ['search' => 'BJ-9911-RB']))
        ->assertOk()
        ->assertSee($d1->numero)
        ->assertDontSee($d2->numero);

    // Recherche exacte par CIP chiffré via cip_hash
    $this->actingAs($viewer)
        ->get(route('admin.dossiers.index', ['search' => 'CIP-SEARCH-9911']))
        ->assertOk()
        ->assertSee($d1->numero)
        ->assertDontSee($d2->numero);

    // Filtre par statut + type de contrat + tri
    DB::enableQueryLog();
    $this->actingAs($viewer)
        ->get(route('admin.dossiers.index', [
            'statut' => DossierStatut::Valide->value,
            'contract_type_id' => $type2->id,
            'sort' => 'numero',
            'direction' => 'asc',
        ]))
        ->assertOk()
        ->assertSee($d2->numero)
        ->assertDontSee($d1->numero);
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCount)->toBeLessThan(15);
});

it('updates client, garant, moto, and contract from tabbed fiche while preserving plain-French ActivityLog history', function (): void {
    $editor = createDossierStaffUser(['clients.voir', 'clients.modifier', 'clients.documents.voir', 'clients.historique.voir']);
    $dossier = seedCompleteDossier($editor);

    // Modification client sans re-téléverser les pièces existantes
    $this->actingAs($editor)
        ->put(route('admin.dossiers.update-client', $dossier), [
            'nom' => $dossier->client->nom,
            'prenom' => 'Brice-Modifié',
            'date_naissance' => $dossier->client->date_naissance->toDateString(),
            'telephone' => '+2290197555111',
            'adresse' => 'Porto-Novo, Ouando',
            'cip' => 'CIP-UPDATED-777',
            'numero_droit_taxi' => $dossier->client->numero_droit_taxi,
        ])
        ->assertRedirect(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'informations']));

    expect($dossier->client->fresh()->adresse)->toBe('Porto-Novo, Ouando');

    // Vérifie que la modification du CIP est tracée mais masquée ("modifié")
    $clientUpdateActivity = Activity::where('subject_type', Client::class)
        ->where('subject_id', $dossier->client_id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($clientUpdateActivity)->not->toBeNull()
        ->and($clientUpdateActivity->properties['attributes']['cip'] ?? null)->toBe('modifié')
        ->and(json_encode($clientUpdateActivity->properties))->not->toContain('CIP-UPDATED-777');

    // Modification moto
    $this->actingAs($editor)
        ->put(route('admin.dossiers.update-moto', $dossier), [
            'modele' => 'Thermiq Boxer BM150 X',
            'immatriculation' => 'BJ-4444-RB',
            'numero_chassis' => $dossier->motoThermiq->numero_chassis,
            'etat_acquisition' => 'premiere_main',
        ])
        ->assertRedirect(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'moto']));

    expect($dossier->motoThermiq->fresh()->modele)->toBe('Thermiq Boxer BM150 X');

    // L'onglet Historique affiche des phrases claires en français sans noms techniques de colonnes
    $historyResponse = $this->actingAs($editor)
        ->get(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'historique']))
        ->assertOk()
        ->assertSee("Historique d'audit du dossier", false)
        ->assertSee('Informations du client modifiées', false)
        ->assertSee('Modèle de la moto', false);

    $historyHtml = Str::after($historyResponse->getContent(), 'data-tab-panel="historique"');
    expect($historyHtml)->not->toContain('prix_journalier_fige')
        ->and($historyHtml)->not->toContain('contract_type_id');
});

it('marks documents compliant or non-compliant with mandatory comment when non-compliant', function (): void {
    $editor = createDossierStaffUser(['clients.voir', 'clients.modifier', 'clients.documents.voir']);
    $dossier = seedCompleteDossier($editor);
    /** @var Document $doc */
    $doc = $dossier->activeDocuments()->firstOrFail();

    // Non conforme sans commentaire -> refusé
    $this->actingAs($editor)
        ->post(route('admin.documents.compliance', $doc), [
            'est_conforme' => '0',
            'commentaire' => '',
        ])
        ->assertSessionHasErrors(['commentaire']);

    // Non conforme avec commentaire -> enregistré + tracé
    $this->actingAs($editor)
        ->post(route('admin.documents.compliance', $doc), [
            'est_conforme' => '0',
            'commentaire' => 'Photo floue, numéro illisible.',
        ])
        ->assertRedirect(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'documents']));

    $doc->refresh();
    expect($doc->est_conforme)->toBeFalse()
        ->and($doc->commentaire)->toBe('Photo floue, numéro illisible.')
        ->and($doc->verifie_par)->toBe($editor->id);
});

it('locks contract start date modification once payments exist', function (): void {
    $editor = createDossierStaffUser(['clients.voir', 'clients.modifier']);
    $dossier = seedCompleteDossier($editor);
    $originalStart = $dossier->date_debut->toDateString();
    $newStart = now()->addDays(5)->toDateString();

    // Sans paiement : la date de début peut être modifiée
    $this->actingAs($editor)
        ->put(route('admin.dossiers.update-contrat', $dossier), [
            'contract_type_id' => $dossier->contract_type_id,
            'acompte' => 15000,
            'date_signature' => $dossier->date_signature->toDateString(),
            'date_debut' => $newStart,
        ])
        ->assertRedirect(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'contrat']));

    expect($dossier->fresh()->date_debut->toDateString())->toBe($newStart);

    // Avec paiements existants : modification de la date de début refusée
    $this->mock(PaymentStatusService::class, function ($mock): void {
        $mock->shouldReceive('hasPayments')->andReturn(true);
    });

    $blockedStart = now()->addDays(10)->toDateString();

    $this->actingAs($editor)
        ->from(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'contrat']))
        ->put(route('admin.dossiers.update-contrat', $dossier), [
            'contract_type_id' => $dossier->contract_type_id,
            'acompte' => 15000,
            'date_signature' => $dossier->date_signature->toDateString(),
            'date_debut' => $blockedStart,
        ])
        ->assertSessionHas('error');

    expect($dossier->fresh()->date_debut->toDateString())->toBe($newStart)
        ->and($originalStart)->not->toBe($newStart);
});

it('enforces action permissions, requires refusal reason, and archives via SoftDeletes without permanent deletion', function (): void {
    $readOnlyUser = createDossierStaffUser(['clients.voir']);
    $validator = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
    $validator->assignRole('admin');
    $dossier = seedCompleteDossier($validator);

    // Lecture seule sans clients.historique.voir : boutons d'action et onglet Historique masqués
    $this->actingAs($readOnlyUser)
        ->get(route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'historique']))
        ->assertOk()
        ->assertDontSee('Enregistrer les modifications du client')
        ->assertDontSee('Archiver le dossier')
        ->assertDontSee('data-tab-btn="historique"', false)
        ->assertDontSee("Historique d'audit du dossier", false);

    $this->actingAs($readOnlyUser)
        ->put(route('admin.dossiers.update-client', $dossier), [])
        ->assertForbidden();

    $this->actingAs($readOnlyUser)
        ->post(route('admin.dossiers.valider', $dossier))
        ->assertForbidden();

    $this->actingAs($readOnlyUser)
        ->post(route('admin.dossiers.archiver', $dossier), ['motif_archivage' => 'Test archivage'])
        ->assertForbidden();

    // Refus sans motif impossible
    $this->actingAs($validator)
        ->post(route('admin.dossiers.refuser', $dossier), ['motif_refus' => ''])
        ->assertSessionHasErrors(['motif_refus']);

    $this->actingAs($validator)
        ->post(route('admin.dossiers.statut', $dossier), [
            'statut' => DossierStatut::Refuse->value,
            'motif_refus' => '',
        ])
        ->assertSessionHasErrors(['motif_refus']);

    // Changement de statut valide -> refusé avec motif
    $this->actingAs($validator)
        ->post(route('admin.dossiers.statut', $dossier), [
            'statut' => DossierStatut::Refuse->value,
            'motif_refus' => 'Justificatif de domicile non concordant.',
        ])
        ->assertRedirect(route('admin.dossiers.show', $dossier));

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Refuse)
        ->and($dossier->fresh()->motif_refus)->toBe('Justificatif de domicile non concordant.');

    // Un dossier validé ne doit plus afficher le bouton Refuser et le refus serveur est bloqué
    $validatedDossier = seedCompleteDossier($validator, ['statut' => DossierStatut::Soumis]);
    $this->actingAs($validator)
        ->post(route('admin.dossiers.valider', $validatedDossier))
        ->assertRedirect(route('admin.dossiers.show', $validatedDossier));

    $this->actingAs($validator)
        ->get(route('admin.dossiers.show', $validatedDossier))
        ->assertOk()
        ->assertDontSee('$dispatch(\'open-refuse-modal\')', false)
        ->assertDontSee('Confirmer le refus', false);

    $this->actingAs($validator)
        ->post(route('admin.dossiers.refuser', $validatedDossier), ['motif_refus' => 'Tentative tardive'])
        ->assertSessionHasErrors(['statut']);

    expect($validatedDossier->fresh()->statut)->toBe(DossierStatut::Valide);

    // Archivage (SoftDeletes) sans motif refusé, puis accepté avec motif
    $this->actingAs($validator)
        ->post(route('admin.dossiers.archiver', $dossier), ['motif_archivage' => ''])
        ->assertSessionHasErrors(['motif_archivage']);

    $this->actingAs($validator)
        ->post(route('admin.dossiers.archiver', $dossier), [
            'motif_archivage' => 'Doublon administratif annulé à la demande du client.',
        ])
        ->assertRedirect(route('admin.dossiers.index'));

    $trashedDossier = Dossier::withTrashed()->findOrFail($dossier->id);
    expect($trashedDossier->trashed())->toBeTrue()
        ->and($trashedDossier->motif_archivage)->toBe('Doublon administratif annulé à la demande du client.')
        ->and($trashedDossier->archive_par)->toBe($validator->id);

    // Consomme le message flash d'archivage puis vérifie que le dossier est absent de la liste standard
    $this->actingAs($validator)
        ->get(route('admin.dossiers.index'))
        ->assertOk()
        ->assertSee("Le dossier {$dossier->numero} a été archivé.", false);

    $this->actingAs($validator)
        ->get(route('admin.dossiers.index'))
        ->assertOk()
        ->assertDontSee($dossier->numero);
});
