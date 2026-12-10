<?php

namespace Tests\Feature;

use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\MotoThermiq;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class DossierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_secretaire_can_list_and_search_dossiers_by_name_phone_or_cip(): void
    {
        $this->seed(DatabaseSeeder::class);

        $secretaire = User::factory()->create();
        $secretaire->assignRole('secretaire');
        $secretaire->givePermissionTo('clients.voir');

        $clientA = Client::factory()->create([
            'nom' => 'Agbessi',
            'prenom' => 'Eric',
            'telephone' => '+2290197000001',
            'cip' => 'CIP1111111111',
        ]);
        $dossierA = Dossier::factory()->create([
            'numero' => 'SP-2026-0001',
            'client_id' => $clientA->id,
            'statut' => DossierStatut::Soumis,
        ]);

        $clientB = Client::factory()->create([
            'nom' => 'Zinsou',
            'prenom' => 'Brice',
            'telephone' => '+2290196000002',
            'cip' => 'CIP2222222222',
        ]);
        Dossier::factory()->create([
            'numero' => 'SP-2026-0002',
            'client_id' => $clientB->id,
            'statut' => DossierStatut::Valide,
        ]);

        $this->actingAs($secretaire)
            ->get(route('admin.dossiers.index', ['search' => 'Agbessi']))
            ->assertOk()
            ->assertSee($dossierA->numero)
            ->assertDontSee('SP-2026-0002');

        $this->actingAs($secretaire)
            ->get(route('admin.dossiers.index', ['search' => 'CIP2222222222']))
            ->assertOk()
            ->assertSee('SP-2026-0002')
            ->assertDontSee($dossierA->numero);
    }

    public function test_action_buttons_are_hidden_and_routes_forbidden_without_clients_valider_permission(): void
    {
        $this->seed(DatabaseSeeder::class);

        $secretaire = User::factory()->create();
        $secretaire->assignRole('secretaire');
        $secretaire->givePermissionTo('clients.voir');

        $dossier = Dossier::factory()->create(['statut' => DossierStatut::Soumis]);

        $this->actingAs($secretaire)
            ->get(route('admin.dossiers.show', $dossier))
            ->assertOk()
            ->assertDontSee('Valider le dossier')
            ->assertDontSee('Confirmer le refus');

        $this->actingAs($secretaire)
            ->post(route('admin.dossiers.valider', $dossier))
            ->assertForbidden();

        $this->actingAs($secretaire)
            ->post(route('admin.dossiers.refuser', $dossier), ['motif_refus' => 'Document illisible'])
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_private_image_validate_and_refuse_dossier(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $path = UploadedFile::fake()->image('cg.jpg')->store('cartes-grises/2026', 'local');

        $client = Client::factory()->create();
        $garant = Garant::factory()->create(['client_id' => $client->id]);
        $moto = MotoThermiq::factory()->create([
            'client_id' => $client->id,
            'carte_grise_images' => [$path],
        ]);
        $dossier = Dossier::factory()->create([
            'client_id' => $client->id,
            'garant_id' => $garant->id,
            'moto_thermiq_id' => $moto->id,
            'statut' => DossierStatut::Soumis,
        ]);

        $validator = User::factory()->create();
        $validator->assignRole('validation');

        $this->actingAs($validator)
            ->get(route('admin.dossiers.show', $dossier))
            ->assertOk()
            ->assertSee('Valider le dossier')
            ->assertSee("Agrandir l'image", false);

        $this->actingAs($validator)
            ->get(route('admin.dossiers.carte-grise', [$dossier, 0]))
            ->assertOk();

        $this->actingAs($validator)
            ->post(route('admin.dossiers.valider', $dossier))
            ->assertRedirect(route('admin.dossiers.index'));

        $dossier->refresh();
        $this->assertSame(DossierStatut::Valide, $dossier->statut);
        $this->assertSame($validator->id, $dossier->valide_par);

        $this->assertGreaterThanOrEqual(
            1,
            Activity::where('subject_type', Dossier::class)
                ->where('subject_id', $dossier->id)
                ->where('causer_id', $validator->id)
                ->count()
        );

        $dossierToReject = Dossier::factory()->create(['statut' => DossierStatut::Soumis]);

        $this->actingAs($validator)
            ->post(route('admin.dossiers.refuser', $dossierToReject), ['motif_refus' => ''])
            ->assertSessionHasErrors(['motif_refus']);

        $this->actingAs($validator)
            ->post(route('admin.dossiers.refuser', $dossierToReject), ['motif_refus' => 'Carte grise illisible'])
            ->assertRedirect(route('admin.dossiers.index'));

        $dossierToReject->refresh();
        $this->assertSame(DossierStatut::Refuse, $dossierToReject->statut);
        $this->assertSame('Carte grise illisible', $dossierToReject->motif_refus);
    }
}
