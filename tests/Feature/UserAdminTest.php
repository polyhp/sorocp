<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('denies access to user administration for non-admin users without utilisateurs.gerer', function (): void {
    $secretaire = User::factory()->create();
    $secretaire->assignRole('secretaire');

    $this->actingAs($secretaire)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($secretaire)->get(route('admin.users.create'))->assertForbidden();
    $this->actingAs($secretaire)->post(route('admin.users.store'), [])->assertForbidden();
});

it('creates a secretaire account with a one-time temporary password and must_change_password enabled', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->post(route('admin.users.store'), [
        'nom' => 'Kossi',
        'prenom' => 'Awa',
        'email' => 'awa.kossi@soroc.bj',
        'telephone' => '+2290197112233',
        'role' => 'secretariat',
    ]);

    $response->assertRedirect(route('admin.users.index'));
    $response->assertSessionHas('temporary_password_notice');

    $notice = session('temporary_password_notice');
    expect($notice['email'])->toBe('awa.kossi@soroc.bj');
    expect(strlen($notice['password']))->toBeGreaterThanOrEqual(12);

    $secretaire = User::where('email', 'awa.kossi@soroc.bj')->firstOrFail();
    expect($secretaire->hasRole('secretariat'))->toBeTrue();
    expect($secretaire->is_active)->toBeTrue();
    expect($secretaire->must_change_password)->toBeTrue();

    // Aucune suppression définitive possible
    $this->actingAs($admin)->delete("/admin/users/{$secretaire->id}")->assertStatus(405);
});

it('updates granular permissions atomically and logs exact changes in ActivityLog', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $secretaire = User::factory()->create();
    $secretaire->assignRole('secretaire');

    $this->actingAs($secretaire)->get(route('admin.parametres.types-contrat'))->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.users.permissions.edit', $secretaire))
        ->assertOk()
        ->assertSee("Droits d'accès", false);

    $this->actingAs($admin)
        ->put(route('admin.users.permissions.update', $secretaire), [
            'permissions' => ['clients.voir', 'parametres.types-contrat'],
        ])
        ->assertRedirect(route('admin.users.index'));

    $secretaire->refresh();
    expect($secretaire->can('clients.voir'))->toBeTrue();
    expect($secretaire->can('parametres.types-contrat'))->toBeTrue();
    expect($secretaire->can('audit.voir'))->toBeFalse();

    // Droits effectifs immédiatement actifs pour la secrétaire
    $this->actingAs($secretaire)->get(route('admin.parametres.types-contrat'))->assertOk();
    $this->actingAs($secretaire)->get(route('admin.audit.index'))->assertForbidden();

    // Trace ActivityLog avec qui a changé quels droits de qui
    $log = Activity::where('subject_type', User::class)
        ->where('subject_id', $secretaire->id)
        ->where('causer_id', $admin->id)
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();
    expect($log->properties['ajoutees'] ?? [])->toContain('clients.voir', 'parametres.types-contrat');
});

it('protects the last active admin and forbids self-deactivation', function (): void {
    $lastAdmin = User::factory()->create(['is_active' => true]);
    $lastAdmin->assignRole('admin');

    // Auto-désactivation interdite
    $this->actingAs($lastAdmin)
        ->post(route('admin.users.toggle-status', $lastAdmin))
        ->assertSessionHas('error');
    expect($lastAdmin->fresh()->is_active)->toBeTrue();

    // Rétrogradation du dernier admin interdite
    $this->actingAs($lastAdmin)
        ->put(route('admin.users.update', $lastAdmin), [
            'nom' => $lastAdmin->nom,
            'prenom' => $lastAdmin->prenom,
            'email' => $lastAdmin->email,
            'telephone' => $lastAdmin->telephone,
            'role' => 'accueil',
        ])
        ->assertSessionHas('error');
    expect($lastAdmin->fresh()->hasRole('admin'))->toBeTrue();

    // Un autre utilisateur ayant utilisateurs.gerer ne peut pas non plus désactiver le dernier admin
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('secretaire');
    $manager->givePermissionTo('utilisateurs.gerer');

    $this->actingAs($manager)
        ->post(route('admin.users.toggle-status', $lastAdmin))
        ->assertSessionHas('error');
    expect($lastAdmin->fresh()->is_active)->toBeTrue();
});

it('allows admin password reset, sets must_change_password, and filters users list', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $secretaire = User::factory()->create([
        'nom' => 'Hounsou',
        'prenom' => 'Paul',
        'name' => 'Paul Hounsou',
        'email' => 'paul.hounsou@soroc.bj',
        'telephone' => '+2290196554433',
        'must_change_password' => false,
    ]);
    $secretaire->assignRole('secretaire');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => '0196554433']))
        ->assertOk()
        ->assertSee('Paul Hounsou');

    $this->actingAs($admin)
        ->post(route('admin.users.reset-password', $secretaire))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('temporary_password_notice');

    expect($secretaire->fresh()->must_change_password)->toBeTrue();
});
