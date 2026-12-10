<?php

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
});

function createSecretaryWithPermissions(array $permissions): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole('secretaire');
    $user->syncPermissions($permissions);

    return $user;
}

it('blocks registration when eligibility criteria are not satisfied and enforces clients.creer permission', function (): void {
    $unauthorized = createSecretaryWithPermissions(['clients.voir']);

    $this->actingAs($unauthorized)
        ->get(route('admin.clients.inscription'))
        ->assertForbidden();

    $secretary = createSecretaryWithPermissions(['clients.creer']);

    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step1'), [
            'possede_moto_thermiq' => '0',
            'a_droit_taxi' => '1',
        ])
        ->assertSessionHasErrors(['possede_moto_thermiq']);

    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step1'), [
            'possede_moto_thermiq' => '1',
            'a_droit_taxi' => '0',
        ])
        ->assertSessionHasErrors(['a_droit_taxi']);

    expect(Dossier::count())->toBe(0);
});

it('completes 6-step registration saving drafts at each step, second-hand conditional docs, and sunday-skipped start date', function (): void {
    $secretary = createSecretaryWithPermissions(['clients.creer', 'clients.voir', 'clients.documents.voir']);
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    // Étape 1 : Éligibilité -> création du brouillon DOS-YYYY-00001
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step1'), [
            'possede_moto_thermiq' => '1',
            'a_droit_taxi' => '1',
        ])
        ->assertRedirect();

    $dossier = Dossier::firstOrFail();
    $expectedPrefix = 'DOS-'.now()->format('Y').'-00001';
    expect($dossier->numero)->toBe($expectedPrefix)
        ->and($dossier->statut)->toBe(DossierStatut::Brouillon);

    // Étape 2 : Client + 3 images privées (incluant droit_taxi) + localisation
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step2', $dossier), [
            'nom' => 'KOUASSI',
            'prenom' => 'Jean-Luc',
            'date_naissance' => '1992-05-14',
            'telephone' => '+229 01 97 11 22 33',
            'adresse' => 'Cotonou, Cadjèhoun',
            'cip' => '1234567890',
            'numero_droit_taxi' => 'TAXI0101',
            'cip_recto' => UploadedFile::fake()->image('cip_recto.jpg', 800, 500),
            'photo_client' => UploadedFile::fake()->image('photo_client.jpg', 600, 800),
            'droit_taxi' => UploadedFile::fake()->image('droit_taxi.jpg', 600, 600),
            'loc_latitude' => '6.3556200',
            'loc_longitude' => '2.4041800',
            'loc_commune' => 'Cotonou',
            'loc_quartier' => 'Cadjèhoun',
            'loc_point_de_repere' => 'Portail vert derrière Bénin Marina',
        ])
        ->assertRedirect(route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 3]));

    $dossier->refresh();
    expect($dossier->client_id)->not->toBeNull()
        ->and($dossier->activeDocuments()->count())->toBe(3);

    // Étape 3 : Garant + 2 images
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step3', $dossier), [
            'nom' => 'KOUASSI',
            'prenom' => 'Paul',
            'date_naissance' => '1970-03-10',
            'telephone' => '+2290196445566',
            'adresse' => 'Abomey-Calavi, Arconville',
            'lien_avec_client' => 'Oncle',
            'cip' => '9876543210',
            'cip_garant' => UploadedFile::fake()->image('cip_garant.jpg', 800, 500),
            'photo_garant' => UploadedFile::fake()->image('photo_garant.jpg', 600, 800),
        ])
        ->assertRedirect(route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 4]));

    $dossier->refresh();
    expect($dossier->garant_id)->not->toBeNull();

    // Étape 4 : Moto deuxième main sans nom/CIP ancien propriétaire échoue si checkbox cochée
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step4', $dossier), [
            'modele' => 'Thermiq Boxer 150',
            'immatriculation' => 'BJ77885RB',
            'numero_chassis' => 'CH-BJ-2026-7788',
            'etat_acquisition' => 'deuxieme_main',
            'carte_grise_ancien_proprietaire' => '1',
            'carte_grise' => UploadedFile::fake()->image('carte_grise.jpg', 800, 600),
            'photo_moto_thermiq' => UploadedFile::fake()->image('thermiq.jpg', 800, 600),
        ])
        ->assertSessionHasErrors(['convention_vente', 'nom_ancien_proprietaire', 'cip_ancien_proprietaire']);

    $pdfPayload = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";

    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step4', $dossier), [
            'modele' => 'Thermiq Boxer 150',
            'immatriculation' => 'bj77885rb',
            'numero_chassis' => 'ch-bj-2026-7788',
            'etat_acquisition' => 'deuxieme_main',
            'carte_grise_ancien_proprietaire' => '1',
            'nom_ancien_proprietaire' => 'Codjo Bernabé',
            'carte_grise' => UploadedFile::fake()->image('carte_grise.jpg', 800, 600),
            'photo_moto_thermiq' => UploadedFile::fake()->image('thermiq.jpg', 800, 600),
            'convention_vente' => UploadedFile::fake()->createWithContent('convention.pdf', $pdfPayload),
            'cip_ancien_proprietaire' => UploadedFile::fake()->image('cip_old.jpg', 800, 500),
        ])
        ->assertRedirect(route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 5]));

    $dossier->refresh();
    expect($dossier->client?->telephone)->toBe('+2290197112233')
        ->and($dossier->motoThermiq?->immatriculation)->toBe('BJ77885RB')
        ->and($dossier->motoThermiq?->numero_chassis)->toBe('CH-BJ-2026-7788')
        ->and($dossier->activeDocuments()->count())->toBe(9);

    // Étape 5 : Samedi 2026-12-05 -> Dimanche 2026-12-06 comme date_debut -> 1er jour payant Lundi 07/12/2026
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step5', $dossier), [
            'contract_type_id' => $contractType->id,
            'acompte' => 0,
            'date_signature' => '2026-12-05',
            'date_debut' => '2026-12-06',
        ])
        ->assertRedirect(route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 6]));

    $dossier->refresh();
    expect($dossier->prix_journalier_fige)->toBe($contractType->prix_journalier_actuel)
        ->and($dossier->acompte)->toBe(0);

    // Étape 6 : Récapitulatif affiche le premier jour payant reporté au lundi 07/12/2026
    $visite = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $visite->assignRole('visite');

    $this->actingAs($secretary)
        ->get(route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 6]))
        ->assertOk()
        ->assertSee('07/12/2026')
        ->assertSee($dossier->numero)
        ->assertSee($visite->name)
        ->assertSee('id="inscription-submit-form"', false)
        ->assertSee('form="inscription-submit-form"', false);

    // Finalisation Accueil : dossier reste en BROUILLON (en attente de Visite) + avis Accueil enregistré
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.submit', $dossier), [
            'avis_accueil' => 'Originaux vérifiés à l\'accueil.',
            'visite_agent_id' => $visite->id,
        ])
        ->assertRedirect(route('admin.dossiers.show', $dossier));

    $dossier->refresh();
    expect($dossier->statut)->toBe(DossierStatut::Brouillon)
        ->and($dossier->soumis_at)->toBeNull()
        ->and($dossier->visite_agent_id)->toBe($visite->id)
        ->and($dossier->avis()->where('etape', 'accueil')->exists())->toBeTrue();

    expect(Activity::where('subject_type', Dossier::class)->where('subject_id', $dossier->id)->exists())->toBeTrue();
});

it('rejects duplicate CIP, duplicate phone, active existing dossier, underage applicant, and matching guarantor CIP', function (): void {
    $secretary = createSecretaryWithPermissions(['clients.creer']);

    $existingClient = Client::create([
        'nom' => 'DOSSOU',
        'prenom' => 'Marc',
        'date_naissance' => '1990-01-01',
        'telephone' => '+2290197999999',
        'adresse' => 'Cotonou',
        'cip' => '1234567890',
        'numero_droit_taxi' => 'TX-DUP-001',
    ]);

    Dossier::factory()->create([
        'client_id' => $existingClient->id,
        'statut' => DossierStatut::Valide,
    ]);

    $draft = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $secretary->id,
    ]);

    // Client mineur + doublon CIP + doublon téléphone
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step2', $draft), [
            'nom' => 'TEST',
            'prenom' => 'Mineur',
            'date_naissance' => now()->subYears(16)->toDateString(),
            'telephone' => '+2290197999999',
            'adresse' => 'Cotonou',
            'cip' => '1234567890',
            'numero_droit_taxi' => 'TX-NEW',
            'cip_recto' => UploadedFile::fake()->image('r.jpg'),
            'photo_client' => UploadedFile::fake()->image('p.jpg'),
            'droit_taxi' => UploadedFile::fake()->image('dt.jpg'),
        ])
        ->assertSessionHasErrors(['date_naissance', 'telephone', 'cip']);

    // Création d'un client valide sur le brouillon
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step2', $draft), [
            'nom' => 'VALID',
            'prenom' => 'Client',
            'date_naissance' => '1991-02-02',
            'telephone' => '+2290197888888',
            'adresse' => 'Cotonou',
            'cip' => '1234567891',
            'numero_droit_taxi' => 'TX-100',
            'cip_recto' => UploadedFile::fake()->image('r.jpg'),
            'photo_client' => UploadedFile::fake()->image('p.jpg'),
            'droit_taxi' => UploadedFile::fake()->image('dt.jpg'),
        ])
        ->assertRedirect();

    // Garant avec le même CIP que le client -> refusé
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step3', $draft), [
            'nom' => 'GARANT',
            'prenom' => 'Test',
            'date_naissance' => '1980-01-01',
            'telephone' => '+2290196777777',
            'adresse' => 'Cotonou',
            'lien_avec_client' => 'Frère',
            'cip' => '1234567891',
            'cip_garant' => UploadedFile::fake()->image('cg.jpg'),
            'photo_garant' => UploadedFile::fake()->image('pg.jpg'),
        ])
        ->assertSessionHasErrors(['cip']);
});

it('rejects client phone, NIP, and taxi numbers that do not match the required formats', function (): void {
    $secretary = createSecretaryWithPermissions(['clients.creer']);
    $draft = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $secretary->id,
    ]);

    $response = $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step2', $draft), [
            'telephone' => '+2280197112233',
            'cip' => '123456789',
            'numero_droit_taxi' => '12345678901',
        ]);

    $response->assertSessionHasErrors(['telephone', 'cip', 'numero_droit_taxi']);
    expect(session('errors')->getBag('default')->first('telephone'))
        ->toBe('Le téléphone doit commencer par +22901 et être suivi de 8 chiffres.');
});

it('rejects invalid guarantor phone and NIP numbers', function (): void {
    $secretary = createSecretaryWithPermissions(['clients.creer']);
    $draft = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $secretary->id,
    ]);

    $response = $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step3', $draft), [
            'telephone' => '+229019711223',
            'cip' => '123456789A',
        ]);

    $response->assertSessionHasErrors(['telephone', 'cip']);
});

it('requires a nine-character RB plate and limits chassis numbers to eighteen characters', function (): void {
    $secretary = createSecretaryWithPermissions(['clients.creer']);
    $draft = Dossier::create([
        'numero' => Dossier::generateNumero('DOS', 5),
        'possede_moto_thermiq' => true,
        'a_droit_taxi' => true,
        'statut' => DossierStatut::Brouillon,
        'agent_id' => $secretary->id,
    ]);

    $wrongSuffixResponse = $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step4', $draft), [
            'immatriculation' => 'BJ12345RX',
            'numero_chassis' => 'CHASSIS123456789012',
        ]);

    $wrongSuffixResponse->assertSessionHasErrors(['immatriculation', 'numero_chassis']);

    $wrongLengthResponse = $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.step4', $draft), [
            'immatriculation' => 'BJ1234RB',
            'numero_chassis' => 'CHASSIS123456789012',
        ]);

    $wrongLengthResponse->assertSessionHasErrors('immatriculation');
});

it('prevents final Step 6 submission when mandatory documents are missing', function (): void {
    $secretary = createSecretaryWithPermissions(['clients.creer']);
    $contractType = ContractType::query()->where('est_actif', true)->firstOrFail();

    $dossier = Dossier::factory()->create([
        'statut' => DossierStatut::Brouillon,
        'contract_type_id' => $contractType->id,
        'prix_journalier_fige' => $contractType->prix_journalier_actuel,
        'date_signature' => now()->toDateString(),
        'date_debut' => now()->addDay()->toDateString(),
        'agent_id' => $secretary->id,
    ]);

    // Aucun document uploadé dans dossier_id => soumission bloquée
    $this->actingAs($secretary)
        ->post(route('admin.clients.inscription.submit', $dossier))
        ->assertSessionHasErrors(['documents']);

    expect($dossier->fresh()->statut)->toBe(DossierStatut::Brouillon);
    expect(DocumentType::CarteGrise->value)->toBe('carte_grise');
});
