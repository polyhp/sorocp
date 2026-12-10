<?php

use App\Models\Client;
use App\Models\ContractType;
use App\Models\ContractTypePriceHistory;
use App\Models\Garant;
use App\Models\MotoThermiq;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('encrypts client and garant CIP in database, computes unique hash, and calculates client age', function (): void {
    $rawClientCip = '1990123456789';
    $rawGarantCip = '1985987654321';

    $client = Client::create([
        'nom' => 'Hounkponou',
        'prenom' => 'Eric',
        'date_naissance' => now()->subYears(30)->toDateString(),
        'telephone' => '+2290197001122',
        'adresse' => 'Cotonou, Akpakpa',
        'cip' => $rawClientCip,
        'numero_droit_taxi' => 'TX-2026-889',
    ]);

    expect($client->cip)->toBe($rawClientCip);
    expect($client->age)->toBe(30);
    expect($client->cip_hash)->toBe(Client::hashCip($rawClientCip));

    $rawDbCip = DB::table('clients')->where('id', $client->id)->value('cip');
    expect($rawDbCip)->not->toBe($rawClientCip);

    $garant = Garant::create([
        'client_id' => $client->id,
        'nom' => 'Hounkponou',
        'prenom' => 'Jacques',
        'date_naissance' => '1965-04-10',
        'telephone' => '+2290196001122',
        'adresse' => 'Abomey-Calavi',
        'lien_avec_client' => 'Père',
        'cip' => $rawGarantCip,
    ]);

    expect($garant->cip)->toBe($rawGarantCip);
    expect(DB::table('garants')->where('id', $garant->id)->value('cip'))->not->toBe($rawGarantCip);

    $moto = MotoThermiq::create([
        'client_id' => $client->id,
        'modele' => 'Thermiq Boxer BM 150',
        'immatriculation' => 'BJ-9900-RB',
        'etat_acquisition' => 'deuxieme_main',
        'carte_grise_ancien_proprietaire' => true,
        'nom_ancien_proprietaire' => 'Codjo Pascal',
    ]);

    expect($moto->carte_grise_ancien_proprietaire)->toBeTrue();
    expect($moto->nom_ancien_proprietaire)->toBe('Codjo Pascal');
});

it('seeds 9, 12, and 15 month contract types and updates prices with effective-dated history', function (): void {
    expect(ContractType::count())->toBe(3);
    expect(ContractType::pluck('duree_mois')->sort()->values()->all())->toBe([9, 12, 15]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type12 = ContractType::where('duree_mois', 12)->firstOrFail();
    $oldPrice = $type12->prix_journalier_actuel;

    $this->actingAs($admin)
        ->get(route('admin.parametres.types-contrat'))
        ->assertOk()
        ->assertSee('Contrat 12 mois');

    Activity::query()->delete();

    $this->actingAs($admin)
        ->put(route('admin.parametres.types-contrat.update', $type12), [
            'nouveau_prix_journalier' => 3250,
            'jours_payants' => 312,
            'date_effet' => '2027-01-01',
            'commentaire' => 'Ajustement annuel',
        ])
        ->assertRedirect(route('admin.parametres.types-contrat'));

    expect($type12->fresh()->prix_journalier_actuel)->toBe(3250);

    $history = ContractTypePriceHistory::where('contract_type_id', $type12->id)->latest('id')->firstOrFail();
    expect($history->ancien_prix_journalier)->toBe($oldPrice);
    expect($history->nouveau_prix_journalier)->toBe(3250);
    expect($history->date_effet->toDateString())->toBe('2027-01-01');
    expect($history->modifie_par)->toBe($admin->id);

    expect(Activity::where('subject_type', ContractType::class)->where('subject_id', $type12->id)->count())->toBe(1);
});
