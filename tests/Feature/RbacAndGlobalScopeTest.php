<?php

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
use App\Services\DossierWorkflow;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

function rbacUser(UserRole $role): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);

    return $user;
}

function rbacDossier(DossierStatut $statut, User $owner): Dossier
{
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();
    $client = Client::factory()->create(['adresse' => 'Cotonou', 'numero_droit_taxi' => 'DT-999']);
    $garant = Garant::factory()->create(['client_id' => $client->id, 'adresse' => 'Calavi', 'lien_avec_client' => 'Frère']);
    $moto = MotoThermiq::factory()->create([
        'client_id' => $client->id,
        'etat_acquisition' => 'premiere_main',
        'carte_grise_ancien_proprietaire' => false,
    ]);

    $dossier = Dossier::factory()->create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'client_id' => $client->id,
        'garant_id' => $garant->id,
        'moto_thermiq_id' => $moto->id,
        'contract_type_id' => $contractType->id,
        'prix_journalier_fige' => $contractType->prix_journalier_actuel,
        'date_signature' => now()->toDateString(),
        'date_debut' => now()->addDay()->toDateString(),
        'statut' => $statut,
        'agent_id' => $owner->id,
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
        $storage->storeForDossier($dossier, $type, UploadedFile::fake()->image("{$type->value}.jpg", 400, 400), $owner);
    }

    return $dossier->fresh();
}

it('hashes passwords with Argon2id by default', function (): void {
    $user = User::factory()->create([
        'password' => 'Soroc@Argon2026!',
    ]);

    $info = Hash::info($user->password);
    expect($info['algoName'])->toBe('argon2id');
    expect(Hash::check('Soroc@Argon2026!', $user->password))->toBeTrue();
});

it('enforces Eloquent global scope DossierRoleScope to prevent cross-role data leakage', function (): void {
    $accueil = rbacUser(UserRole::Accueil);
    $visite = rbacUser(UserRole::Visite);
    $validation = rbacUser(UserRole::Validation);
    $retrait = rbacUser(UserRole::Retrait);
    $livraison = rbacUser(UserRole::Livraison);

    $draft = rbacDossier(DossierStatut::Brouillon, $accueil);
    $soumis = rbacDossier(DossierStatut::Soumis, $accueil);
    $valide = rbacDossier(DossierStatut::Valide, $accueil);
    $retraitFait = rbacDossier(DossierStatut::RetraitFait, $accueil);
    $livre = rbacDossier(DossierStatut::Livre, $accueil);
    $refuse = rbacDossier(DossierStatut::Refuse, $accueil);

    // Visite ne voit que BROUILLON
    $this->actingAs($visite);
    expect(Dossier::pluck('id')->all())->toBe([$draft->id]);

    // Validation ne voit que SOUMIS et suivants (jamais BROUILLON ni REFUSE)
    $this->actingAs($validation);
    $validationIds = Dossier::pluck('id')->all();
    expect($validationIds)->toContain($soumis->id, $valide->id, $retraitFait->id, $livre->id)
        ->and($validationIds)->not->toContain($draft->id)
        ->and($validationIds)->not->toContain($refuse->id);

    // Retrait ne voit que VALIDE et RETRAIT_FAIT
    $this->actingAs($retrait);
    $retraitIds = Dossier::pluck('id')->all();
    expect($retraitIds)->toContain($valide->id, $retraitFait->id)
        ->and($retraitIds)->not->toContain($draft->id)
        ->and($retraitIds)->not->toContain($soumis->id);

    // Livraison ne voit que RETRAIT_FAIT, LIVRE, CLOTURE
    $this->actingAs($livraison);
    $livraisonIds = Dossier::pluck('id')->all();
    expect($livraisonIds)->toContain($retraitFait->id, $livre->id)
        ->and($livraisonIds)->not->toContain($draft->id)
        ->and($livraisonIds)->not->toContain($soumis->id)
        ->and($livraisonIds)->not->toContain($valide->id);
});

it('blocks unauthorized direct URL calls across all 7 roles per permission matrix', function (): void {
    $accueil = rbacUser(UserRole::Accueil);
    $visite = rbacUser(UserRole::Visite);
    $validation = rbacUser(UserRole::Validation);
    $retrait = rbacUser(UserRole::Retrait);
    $livraison = rbacUser(UserRole::Livraison);
    $secretariat = rbacUser(UserRole::Secretariat);

    $draft = rbacDossier(DossierStatut::Brouillon, $accueil);
    $soumis = rbacDossier(DossierStatut::Soumis, $accueil);
    $valide = rbacDossier(DossierStatut::Valide, $accueil);
    $retraitFait = rbacDossier(DossierStatut::RetraitFait, $accueil);

    // ACCUEIL : édite BROUILLON, interdit d'éditer VALIDE, interdit de soumettre/valider/retirer/livrer/admin users
    $this->actingAs($accueil)->put(route('admin.dossiers.update-contrat', $valide), [
        'contract_type_id' => $valide->contract_type_id,
        'acompte' => 0,
        'date_signature' => now()->toDateString(),
        'date_debut' => now()->addDay()->toDateString(),
    ])->assertForbidden();
    $this->actingAs($accueil)->post(route('admin.dossiers.soumettre-visite', $draft), ['avis' => 'Test'])->assertForbidden();
    $this->actingAs($accueil)->post(route('admin.dossiers.valider', $soumis))->assertForbidden();
    $this->actingAs($accueil)->get(route('admin.users.index'))->assertForbidden();

    // VISITE : accès BROUILLON, interdit sur inscription/validation/retrait/livraison/admin
    $this->actingAs($visite)->get(route('admin.clients.inscription'))->assertForbidden();
    $this->actingAs($visite)->get(route('admin.dossiers.show', $soumis))->assertForbidden();
    $this->actingAs($visite)->post(route('admin.dossiers.valider', $soumis))->assertForbidden();
    $this->actingAs($visite)->post(route('admin.dossiers.retirer', $valide))->assertForbidden();

    // VALIDATION : accès interdit sur BROUILLON/REFUSE, interdit sur soumettre/retrait/livraison
    $this->actingAs($validation)->get(route('admin.dossiers.show', $draft))->assertForbidden();
    $this->actingAs($validation)->post(route('admin.dossiers.soumettre-visite', $draft), ['avis' => 'Test'])->assertForbidden();
    $this->actingAs($validation)->post(route('admin.dossiers.retirer', $valide))->assertForbidden();

    // RETRAIT : accès interdit sur BROUILLON/SOUMIS, interdit sur valider/livrer
    $this->actingAs($retrait)->get(route('admin.dossiers.show', $draft))->assertForbidden();
    $this->actingAs($retrait)->post(route('admin.dossiers.valider', $soumis))->assertForbidden();
    $this->actingAs($retrait)->post(route('admin.dossiers.livrer', $retraitFait), [])->assertForbidden();

    // LIVRAISON : accès interdit sur BROUILLON/VALIDE, interdit sur valider/retirer
    $this->actingAs($livraison)->get(route('admin.dossiers.show', $draft))->assertForbidden();
    $this->actingAs($livraison)->post(route('admin.dossiers.valider', $soumis))->assertForbidden();
    $this->actingAs($livraison)->post(route('admin.dossiers.retirer', $valide))->assertForbidden();

    // SECRETARIAT : lecture seule documents & exports PDF, 403 sur création/édition/toutes transitions
    $this->actingAs($secretariat)->get(route('admin.dossiers.show', $valide))->assertOk();
    $this->actingAs($secretariat)->get(route('admin.exports.dossiers'))->assertOk();
    $this->actingAs($secretariat)->get(route('admin.clients.inscription'))->assertForbidden();
    $this->actingAs($secretariat)->post(route('admin.dossiers.soumettre-visite', $draft), ['avis' => 'Test'])->assertForbidden();
    $this->actingAs($secretariat)->post(route('admin.dossiers.valider', $soumis))->assertForbidden();
    $this->actingAs($secretariat)->post(route('admin.dossiers.retirer', $valide))->assertForbidden();
    $this->actingAs($secretariat)->post(route('admin.dossiers.livrer', $retraitFait), [])->assertForbidden();
    $this->actingAs($secretariat)->get(route('admin.users.index'))->assertForbidden();
});

it('transitions dossiers cleanly via unified DossierWorkflow::transition facade', function (): void {
    $accueil = rbacUser(UserRole::Accueil);
    $visite = rbacUser(UserRole::Visite);
    $validation = rbacUser(UserRole::Validation);
    $retrait = rbacUser(UserRole::Retrait);
    $livraison = rbacUser(UserRole::Livraison);
    $motoElec = MotoElectrique::factory()->create(['statut' => MotoElectriqueStatut::Disponible]);

    $dossier = rbacDossier(DossierStatut::Brouillon, $accueil);

    $dossier = DossierWorkflow::transition($dossier, 'soumettre', $visite, [
        'avis' => 'Visite terrain OK à Calavi.',
        'version' => $dossier->version,
    ]);
    expect($dossier->statut)->toBe(DossierStatut::Soumis);

    $dossier = DossierWorkflow::transition($dossier, 'valider', $validation, [
        'avis' => 'Conforme.',
        'version' => $dossier->version,
    ]);
    expect($dossier->statut)->toBe(DossierStatut::Valide);

    $dossier = DossierWorkflow::transition($dossier, 'retirer', $retrait, ['avis' => 'Thermiq OK']);
    expect($dossier->statut)->toBe(DossierStatut::RetraitFait);

    $dossier = DossierWorkflow::transition($dossier, 'livrer', $livraison, [
        'moto_electrique_id' => $motoElec->id,
        'droit_taxi_electrique' => UploadedFile::fake()->image('dt_elec.jpg', 600, 400),
        'avis' => 'Livrée',
    ]);
    expect($dossier->statut)->toBe(DossierStatut::Livre);

    $dossier = DossierWorkflow::transition($dossier, 'cloturer', $livraison);
    expect($dossier->statut)->toBe(DossierStatut::Cloture);
});
