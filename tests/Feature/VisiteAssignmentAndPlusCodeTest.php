<?php

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\Localisation;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Support\PlusCode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

function createRoleUserForAssignment(UserRole $role): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);

    return $user;
}

function createDraftDossierForAssignment(User $accueil, ?User $visite = null): Dossier
{
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    $client = Client::create([
        'nom' => 'DOSSOU',
        'prenom' => 'Jean',
        'date_naissance' => '1992-04-10',
        'telephone' => '+2290197'.random_int(100000, 999999),
        'adresse' => 'Cotonou',
        'cip' => 'CIP-ASG-'.random_int(100000, 999999),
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
        'point_de_repere' => 'Pharmacie Cadjèhoun',
    ]);

    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => 'DOSSOU',
        'prenom' => 'Paul',
        'date_naissance' => '1985-02-14',
        'telephone' => '+2290196'.random_int(100000, 999999),
        'adresse' => 'Cotonou',
        'lien_avec_client' => 'Frère',
        'profession' => 'Artisan',
        'cip' => 'CIP-GAR-'.random_int(100000, 999999),
    ]);

    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer BM150',
        'immatriculation' => 'BJ-'.random_int(1000, 9999).'-RB',
        'numero_chassis' => 'MD2A'.random_int(10000000, 99999999),
        'etat_acquisition' => 'premiere_main',
    ]);

    return Dossier::create([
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
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $accueil->id,
        'visite_agent_id' => $visite?->id,
    ]);
}

it('manages unassigned tab, reassignment, and unassignment from client list and restricts visibility to assigned visitor only', function (): void {
    $accueil = createRoleUserForAssignment(UserRole::Accueil);
    $visiteur1 = createRoleUserForAssignment(UserRole::Visite);
    $visiteur2 = createRoleUserForAssignment(UserRole::Visite);

    $unassigned = createDraftDossierForAssignment($accueil, null);
    $assignedToV1 = createDraftDossierForAssignment($accueil, $visiteur1);

    // Onglet Assignation des dossiers (non assignés par défaut)
    $this->actingAs($accueil)
        ->get(route('admin.dossiers.index', ['tab' => 'assignation']))
        ->assertOk()
        ->assertSee('Assignation des dossiers')
        ->assertSee($unassigned->numero)
        ->assertDontSee($assignedToV1->numero);

    // Aucun visiteur ne voit un dossier non assigné
    $this->actingAs($visiteur1)->get(route('admin.dossiers.show', $unassigned))->assertForbidden();
    $this->actingAs($visiteur2)->get(route('admin.dossiers.show', $unassigned))->assertForbidden();

    // Assigner le dossier au visiteur 1 depuis la liste des clients
    $this->actingAs($accueil)
        ->post(route('admin.visites.affecter', $unassigned), [
            'visiteur_id' => $visiteur1->id,
            'redirect_to' => 'dossiers',
            'assign_filter' => 'non_assignes',
        ])
        ->assertRedirect(route('admin.dossiers.index', ['tab' => 'assignation', 'assign_filter' => 'non_assignes']));

    expect($unassigned->fresh()->visite_agent_id)->toBe($visiteur1->id);
    $this->actingAs($visiteur1)->get(route('admin.visites.show', $unassigned))->assertOk();
    $this->actingAs($visiteur2)->get(route('admin.visites.show', $unassigned))->assertForbidden();

    // Réassigner le dossier au visiteur 2
    $this->actingAs($accueil)
        ->post(route('admin.visites.affecter', $unassigned), [
            'visiteur_id' => $visiteur2->id,
            'redirect_to' => 'dossiers',
            'assign_filter' => 'assignes',
        ])
        ->assertRedirect(route('admin.dossiers.index', ['tab' => 'assignation', 'assign_filter' => 'assignes']));

    expect($unassigned->fresh()->visite_agent_id)->toBe($visiteur2->id);
    $this->actingAs($visiteur1)->get(route('admin.visites.show', $unassigned))->assertForbidden();
    $this->actingAs($visiteur2)->get(route('admin.visites.show', $unassigned))->assertOk();

    // Désassigner le dossier
    $this->actingAs($accueil)
        ->post(route('admin.visites.desaffecter', $unassigned), [
            'redirect_to' => 'dossiers',
            'assign_filter' => 'assignes',
        ])
        ->assertRedirect(route('admin.dossiers.index', ['tab' => 'assignation', 'assign_filter' => 'assignes']));

    expect($unassigned->fresh()->visite_agent_id)->toBeNull();
    $this->actingAs($visiteur2)->get(route('admin.visites.show', $unassigned))->assertForbidden();
});

it('assigns multiple draft dossiers to one visitor and rejects mixed-status selections atomically', function (): void {
    $accueil = createRoleUserForAssignment(UserRole::Accueil);
    $visiteur = createRoleUserForAssignment(UserRole::Visite);
    $firstDraft = createDraftDossierForAssignment($accueil);
    $secondDraft = createDraftDossierForAssignment($accueil);

    $this->actingAs($visiteur)
        ->post(route('admin.visites.affecter-multiple'), [
            'dossier_ids' => [$firstDraft->id, $secondDraft->id],
            'visiteur_id' => $visiteur->id,
        ])
        ->assertForbidden();

    $this->actingAs($accueil)
        ->get(route('admin.visites.affectations'))
        ->assertOk()
        ->assertSee('bulk-visite-assignment', false)
        ->assertSee('form="bulk-visite-assignment"', false);

    $this->actingAs($accueil)
        ->post(route('admin.visites.affecter-multiple'), [
            'dossier_ids' => [$firstDraft->id, $secondDraft->id],
            'visiteur_id' => $visiteur->id,
        ])
        ->assertRedirect(route('admin.visites.affectations'))
        ->assertSessionHas('success', "2 dossiers ont été affectés à {$visiteur->name}.");

    expect($firstDraft->fresh()->visite_agent_id)->toBe($visiteur->id)
        ->and($secondDraft->fresh()->visite_agent_id)->toBe($visiteur->id);

    $mixedDraft = createDraftDossierForAssignment($accueil);
    $submittedDossier = createDraftDossierForAssignment($accueil);
    $submittedDossier->update(['statut' => DossierStatut::Soumis]);

    $this->actingAs($accueil)
        ->post(route('admin.visites.affecter-multiple'), [
            'dossier_ids' => [$mixedDraft->id, $submittedDossier->id],
            'visiteur_id' => $visiteur->id,
        ])
        ->assertSessionHasErrors('dossier_ids');

    expect($mixedDraft->fresh()->visite_agent_id)->toBeNull()
        ->and($submittedDossier->fresh()->visite_agent_id)->toBeNull();
});

it('encodes and decodes Plus Codes and allows visitor submission using code_unique_map without visible lat/lng', function (): void {
    $code = PlusCode::encode(6.3556200, 2.4041800);
    $decoded = PlusCode::decode($code);

    expect($code)->toContain('+')
        ->and($decoded)->not->toBeNull()
        ->and(abs($decoded['latitude'] - 6.3556200))->toBeLessThan(0.001)
        ->and(abs($decoded['longitude'] - 2.4041800))->toBeLessThan(0.001);

    $accueil = createRoleUserForAssignment(UserRole::Accueil);
    $visiteur = createRoleUserForAssignment(UserRole::Visite);
    $dossier = createDraftDossierForAssignment($accueil, $visiteur);

    $this->actingAs($visiteur)
        ->get(route('admin.visites.show', $dossier))
        ->assertOk()
        ->assertSee('Code unique Map', false)
        ->assertDontSee('Latitude visite', false)
        ->assertDontSee('Longitude visite', false);

    $dummyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $codeGarant = \App\Support\PlusCode::encode(6.3702900, 2.3912300);

    $this->actingAs($visiteur)
        ->post(route('admin.dossiers.soumettre-visite', $dossier), [
            'version' => $dossier->version,
            'code_unique_map' => $code,
            'code_unique_map_garant' => $codeGarant,
            'checklist' => ['domicile_verifie' => '1', 'garant_joignable' => '1'],
            'avis' => 'Domicile vérifié sur place avec le garant présent.',
            'signature_agent' => $dummyPng,
            'signature_client' => $dummyPng,
            'signature_garant' => $dummyPng,
        ])
        ->assertRedirect(route('admin.visites.show', $dossier));

    $freshDossier = $dossier->fresh(['client.localisation', 'garant.localisation', 'avis.user']);
    $pvDoc = $freshDossier->activeDocuments()->where('type', DocumentType::DocumentVisiteSigne)->first();
    expect($freshDossier->statut)->toBe(DossierStatut::Soumis)
        ->and($pvDoc)->not->toBeNull()
        ->and($pvDoc->format)->toBe('pdf')
        ->and($freshDossier->contrat_verification_token)->toBeNull()
        ->and($freshDossier->client->localisation)->not->toBeNull()
        ->and($freshDossier->garant->localisation)->not->toBeNull();

    $pvHtml = view('pdf.pv-visite', [
        'dossier' => $freshDossier,
        'generatedAt' => now(),
        'visiteAvis' => $freshDossier->avis->first(),
        'signatureAgentDataUri' => $dummyPng,
        'signatureClientDataUri' => $dummyPng,
        'signatureGarantDataUri' => $dummyPng,
        'qrCodeDataUri' => null,
        'verificationUrl' => 'https://example.test/verify',
        'documentVersion' => 1,
    ])->render();

    expect($pvHtml)->toContain($freshDossier->client->adresse)
        ->and($pvHtml)->toContain($visiteur->name)
        ->and($pvHtml)->toContain($code)
        ->and($pvHtml)->toContain($codeGarant)
        ->and($pvHtml)->not->toContain('Plaque :')
        ->and($pvHtml)->not->toContain('Châssis :');

    // L'agent de visite et le validateur peuvent visionner/télécharger le PV de visite PDF
    $this->actingAs($visiteur)
        ->get(route('admin.visites.show', $dossier))
        ->assertOk()
        ->assertSee('Visionner le PV (PDF)', false)
        ->assertSee('Télécharger le PV (PDF)', false);

    $this->actingAs($visiteur)
        ->get(route('admin.documents.show', ['document' => $pvDoc, 'action' => 'download']))
        ->assertOk();

    $validateur = createRoleUserForAssignment(UserRole::Validation);
    $this->actingAs($validateur)
        ->get(route('admin.validation.show', $dossier))
        ->assertOk()
        ->assertSee('Visionner le PV de visite (PDF)', false)
        ->assertSee('Télécharger le PV (PDF)', false);

    $this->actingAs($validateur)
        ->get(route('admin.documents.show', ['document' => $pvDoc, 'action' => 'print']))
        ->assertOk();
});

it('isolates incomplete dossiers to the incomplete tab and promotes them to Brouillon once completed', function (): void {
    $accueil = createRoleUserForAssignment(UserRole::Accueil);
    $incomplete = createDraftDossierForAssignment($accueil, null);
    $incomplete->update(['statut' => DossierStatut::Incomplet]);

    // Invisible dans la liste principale même avec ?statut=incomplet
    $this->actingAs($accueil)
        ->get(route('admin.dossiers.index', ['statut' => 'incomplet']))
        ->assertOk()
        ->assertDontSee($incomplete->numero);

    // Visible uniquement dans l'onglet Dossiers incomplets
    $this->actingAs($accueil)
        ->get(route('admin.dossiers.index', ['tab' => 'incomplets']))
        ->assertOk()
        ->assertSee($incomplete->numero);

    // Ajout des pièces obligatoires manquantes via DocumentController::store -> passage automatique en Brouillon
    $storage = app(\App\Services\SecureDocumentStorage::class);
    foreach ([
        DocumentType::CipClientRecto,
        DocumentType::PhotoClient,
        DocumentType::DroitTaxi,
        DocumentType::CipGarant,
        DocumentType::PhotoGarant,
        DocumentType::CarteGrise,
    ] as $type) {
        $storage->storeForDossier($incomplete, $type, UploadedFile::fake()->image("{$type->value}.jpg", 400, 400), $accueil);
    }

    // Dernière pièce manquante téléversée via le contrôleur
    $this->actingAs($accueil)
        ->post(route('admin.dossiers.documents.store', $incomplete), [
            'type' => DocumentType::PhotoMotoThermiq->value,
            'file' => UploadedFile::fake()->image('moto.jpg', 400, 400),
        ])
        ->assertRedirect();

    expect($incomplete->fresh()->statut)->toBe(DossierStatut::Brouillon);
});

it('embeds the single public/images/logo.jpeg in PDF layout and web logo component', function (): void {
    $html = \Illuminate\Support\Facades\Blade::render('<x-application-logo />');
    expect($html)->toContain('images/logo.jpeg')
        ->and($html)->not->toContain('images/logo.webp');

    $pdfLayout = file_get_contents(resource_path('views/pdf/_layout.blade.php'));
    expect($pdfLayout)->toContain("public_path('images/logo.jpeg')");
});

it('allows assigning dossiers.visite.assigner via user permissions screen without validation error', function (): void {
    $admin = createRoleUserForAssignment(UserRole::Admin);
    $secretaire = User::factory()->create(['is_active' => true]);
    $secretaire->assignRole('secretaire');

    $this->actingAs($admin)
        ->put(route('admin.users.permissions.update', $secretaire), [
            'permissions' => ['clients.voir', 'dossiers.visite.assigner'],
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($secretaire->fresh()->can('dossiers.visite.assigner'))->toBeTrue();
});
