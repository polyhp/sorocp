<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StepOneSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_homepage_renders_with_hero_and_badges(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('L’outil de gestion');
        $response->assertSee('des contrats SOROC');
        $response->assertSee("de l'étape de renseignement", false);
        $response->assertSee('Mobilité verte');
        $response->assertSee('Gestion sécurisée');
        $response->assertSee('Leasing flexible');
        $response->assertSee('Assistance dédiée');
        $response->assertSee('/connexion');
    }

    public function test_database_seeder_creates_roles_and_permissions_without_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
        $this->assertNotNull(Role::findByName('admin', 'web'));
        $this->assertNotNull(Role::findByName('secretaire', 'web'));
    }

    public function test_admin_sidebar_adapts_dynamically_by_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
        $adminHtml = view('layouts.admin', ['slot' => 'Contenu'])->render();

        $this->assertStringContainsString('Accueil', $adminHtml);
        $this->assertStringContainsString('Clients', $adminHtml);
        $this->assertStringContainsString('Paramètres', $adminHtml);
        $this->assertStringContainsString('Administration', $adminHtml);

        $secretaire = User::factory()->create();
        $secretaire->assignRole('secretaire');
        $secretaire->givePermissionTo('clients.voir');
        $this->actingAs($secretaire);
        $secretaireHtml = view('layouts.admin', ['slot' => 'Contenu'])->render();

        $this->assertStringContainsString('Accueil', $secretaireHtml);
        $this->assertStringContainsString('Liste des clients', $secretaireHtml);
        $this->assertStringNotContainsString('Inscription', $secretaireHtml);
        $this->assertStringNotContainsString('Paramètres', $secretaireHtml);
        $this->assertStringNotContainsString('Administration', $secretaireHtml);
    }
}
