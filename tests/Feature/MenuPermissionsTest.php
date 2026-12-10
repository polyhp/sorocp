<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('shows only permitted menus to a secretaire and hides empty parent menus', function (): void {
    $secretaire = User::factory()->create();
    $secretaire->assignRole('secretaire');
    $secretaire->givePermissionTo('clients.voir');

    $response = $this->actingAs($secretaire)->get('/dashboard');

    $response->assertOk()
        ->assertSee('Accueil')
        ->assertSee('Clients')
        ->assertSee('Liste des clients')
        ->assertDontSee('Inscription')
        ->assertDontSee('Paramètres')
        ->assertDontSee('Types de contrat')
        ->assertDontSee('Administration')
        ->assertDontSee('Utilisateurs')
        ->assertDontSee("Journal d'audit");
});

it('returns 403 when a secretaire accesses unauthorized URLs directly', function (): void {
    $secretaire = User::factory()->create();
    $secretaire->assignRole('secretaire');
    $secretaire->givePermissionTo('clients.voir');

    $this->actingAs($secretaire)->get(route('admin.dossiers.index'))->assertOk();
    $this->actingAs($secretaire)->get(route('admin.clients.inscription'))->assertForbidden();
    $this->actingAs($secretaire)->get(route('admin.parametres.types-contrat'))->assertForbidden();
    $this->actingAs($secretaire)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($secretaire)->get(route('admin.audit.index'))->assertForbidden();
});

it('grants full menu visibility and route access to an admin via Gate::before', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('Accueil')
        ->assertSee('Clients')
        ->assertSee('Inscription')
        ->assertSee('Liste des clients')
        ->assertSee('Paramètres')
        ->assertSee('Types de contrat')
        ->assertSee('Administration')
        ->assertSee('Utilisateurs')
        ->assertSee("Journal d'audit");

    $this->actingAs($admin)->get(route('admin.clients.inscription'))->assertOk();
    $this->actingAs($admin)->get(route('admin.dossiers.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.parametres.types-contrat'))->assertOk();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.audit.index'))->assertOk();
});
