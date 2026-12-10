<?php

use App\Enums\DocumentType;
use App\Models\Client;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\User;
use App\Services\SecureDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('renders mobile drawer controls with closed initial state on dashboard and admin layout', function (): void {
    $admin = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('images/logo.jpeg', false)
        ->assertSee('rel="icon"', false)
        ->assertSee('id="admin-sidebar"', false)
        ->assertSee('id="admin-sidebar-overlay"', false)
        ->assertSee('data-sidebar-open', false)
        ->assertSee('data-sidebar-close', false)
        ->assertSee('data-sidebar-collapse', false)
        ->assertSee('data-sidebar-group-btn', false)
        ->assertSee('data-user-menu-btn', false)
        ->assertSee('text-white', false)
        ->assertDontSee('text-primary-soft/', false)
        ->assertSee('-translate-x-full', false)
        ->assertSee('min-h-dvh lg:h-screen', false);
});

it('renders polished french auth views with button loader metadata', function (): void {
    $this->get(route('connexion'))
        ->assertOk()
        ->assertSee('images/logo.jpeg', false)
        ->assertSee('images/spiro2.jpg', false)
        ->assertSee('rel="icon"', false)
        ->assertSee('Connexion à SOROC-P', false)
        ->assertSee('data-loading-text="Connexion en cours..."', false)
        ->assertSee('Afficher le mot de passe', false);

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Mot de passe oublié', false)
        ->assertSee('data-loading-text="Envoi en cours..."', false);
});

it('displays dossier client summary and active tab without x-cloak hiding client information', function (): void {
    $admin = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->assignRole('admin');

    $dossier = Dossier::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.dossiers.show', $dossier))
        ->assertOk()
        ->assertSee('data-tab-panel="informations"', false)
        ->assertSee($dossier->client->nom_complet, false)
        ->assertSee($dossier->client->telephone, false)
        ->assertDontSee('x-show="tab === \'informations\'" x-cloak', false);
});

it('renders inline document thumbnails and streams private miniature images cleanly', function (): void {
    Storage::fake('local');

    $admin = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->assignRole('admin');

    $dossier = Dossier::factory()->create();
    $storage = app(SecureDocumentStorage::class);
    $doc = $storage->storeForDossier(
        $dossier,
        DocumentType::PhotoClient,
        UploadedFile::fake()->image('client.jpg', 400, 400),
        $admin
    );

    $thumbUrl = route('admin.documents.show', ['document' => $doc, 'vue' => 'miniature'], false);

    $this->actingAs($admin)
        ->get(route('admin.dossiers.show', $dossier))
        ->assertOk()
        ->assertSee($thumbUrl, false)
        ->assertSee('data-viewer-trigger', false)
        ->assertSee('id="soroc-document-viewer"', false);

    $this->actingAs($admin)
        ->get(route('admin.dossiers.index'))
        ->assertOk()
        ->assertSee($thumbUrl, false)
        ->assertSee('id="soroc-document-viewer"', false);

    $this->actingAs($admin)
        ->get($thumbUrl)
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect(Activity::where('subject_type', Document::class)->where('subject_id', $doc->id)->where('event', 'viewed')->exists())->toBeFalse();
});

it('wires reactive live search on dossiers, users, and audit pages and filters on single-character queries', function (): void {
    $admin = User::factory()->create([
        'name' => 'Alpha Admin',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->assignRole('admin');

    $clientMatch = Client::factory()->create(['nom' => 'Zéphyr', 'prenom' => 'Koffi']);
    $clientOther = Client::factory()->create(['nom' => 'Benoît', 'prenom' => 'Marc']);
    Dossier::factory()->create(['client_id' => $clientMatch->id]);
    Dossier::factory()->create(['client_id' => $clientOther->id]);

    $this->actingAs($admin)
        ->get(route('admin.dossiers.index'))
        ->assertOk()
        ->assertSee('data-live-form', false)
        ->assertSee('id="dossiers-results"', false);

    $this->actingAs($admin)
        ->get(route('admin.dossiers.index', ['search' => 'Z']))
        ->assertOk()
        ->assertSee('Zéphyr', false)
        ->assertDontSee('Benoît', false);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('data-live-form', false)
        ->assertSee('id="users-results"', false);

    $this->actingAs($admin)
        ->get(route('admin.audit.index'))
        ->assertOk()
        ->assertSee('data-live-form', false)
        ->assertSee('id="audit-results"', false);
});
