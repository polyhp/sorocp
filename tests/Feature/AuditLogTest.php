<?php

use App\Models\Client;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('records exactly one audit row per action with IP, user-agent, and masked sensitive fields', function (): void {
    $admin = User::factory()->create(['email' => 'admin.audit@soroc.bj']);
    $admin->assignRole('admin');
    Activity::query()->delete();

    // 1. Connexion réussie -> 1 ligne
    $this->withHeaders(['User-Agent' => 'SorocBrowser/1.0'])
        ->withServerVariables(['REMOTE_ADDR' => '197.234.10.25'])
        ->post('/connexion', [
            'email' => 'admin.audit@soroc.bj',
            'password' => 'Soroc@Test2026!',
        ])
        ->assertRedirect('/dashboard');

    expect(Activity::count())->toBe(1);
    $loginLog = Activity::first();
    expect($loginLog->event)->toBe('login');
    expect($loginLog->causer_id)->toBe($admin->id);
    expect($loginLog->properties['ip'] ?? null)->toBe('197.234.10.25');
    expect($loginLog->properties['user_agent'] ?? null)->toBe('SorocBrowser/1.0');

    // 2. Création de compte -> 1 ligne et mot de passe masqué
    Activity::query()->delete();
    $this->actingAs($admin)->post(route('admin.users.store'), [
        'nom' => 'Tossou',
        'prenom' => 'Nadine',
        'email' => 'nadine.tossou@soroc.bj',
        'telephone' => '+2290197887766',
        'role' => 'secretariat',
    ])->assertRedirect(route('admin.users.index'));

    expect(Activity::count())->toBe(1);
    $createLog = Activity::first();
    $tempPassword = session('temporary_password_notice')['password'];
    expect($createLog->event)->toBe('created');
    expect($createLog->properties['attributes']['password'] ?? null)->toBe('modifié');
    expect(json_encode($createLog->properties))->not->toContain($tempPassword);

    $nadine = User::where('email', 'nadine.tossou@soroc.bj')->firstOrFail();

    // 3. Modification de compte -> 1 ligne (old / attributes)
    Activity::query()->delete();
    $this->actingAs($admin)->put(route('admin.users.update', $nadine), [
        'nom' => 'Tossou',
        'prenom' => 'Nadine-Marie',
        'email' => 'nadine.tossou@soroc.bj',
        'telephone' => '+2290197887766',
        'role' => 'secretariat',
    ])->assertRedirect(route('admin.users.index'));

    expect(Activity::count())->toBe(1);
    $updateLog = Activity::first();
    expect($updateLog->event)->toBe('updated');
    expect($updateLog->properties['old']['prenom'] ?? null)->toBe('Nadine');
    expect($updateLog->properties['attributes']['prenom'] ?? null)->toBe('Nadine-Marie');

    // 4. Changement de droits -> 1 ligne
    Activity::query()->delete();
    $this->actingAs($admin)->put(route('admin.users.permissions.update', $nadine), [
        'permissions' => ['clients.voir'],
    ])->assertRedirect(route('admin.users.index'));

    expect(Activity::count())->toBe(1);
    expect(Activity::first()->event)->toBe('permissions_updated');

    // 5. Désactivation -> 1 ligne
    Activity::query()->delete();
    $this->actingAs($admin)->post(route('admin.users.toggle-status', $nadine))
        ->assertRedirect(route('admin.users.index'));

    expect(Activity::count())->toBe(1);
    $toggleLog = Activity::first();
    expect($toggleLog->properties['old']['is_active'] ?? null)->toBeTrue();
    expect($toggleLog->properties['attributes']['is_active'] ?? null)->toBeFalse();

    // 6. Changement de mot de passe -> 1 ligne et valeur jamais stockée
    Activity::query()->delete();
    $newStrongPassword = 'Soroc@VeryStrong2026!';
    $this->actingAs($admin)->put(route('password.update'), [
        'current_password' => 'Soroc@Test2026!',
        'password' => $newStrongPassword,
        'password_confirmation' => $newStrongPassword,
    ])->assertSessionHasNoErrors();

    expect(Activity::count())->toBe(1);
    $pwdLog = Activity::first();
    expect($pwdLog->properties['attributes']['password'] ?? null)->toBe('modifié');
    expect(json_encode($pwdLog->properties))->not->toContain($newStrongPassword);

    // 7. Déconnexion -> 1 ligne
    Activity::query()->delete();
    $this->actingAs($admin)->post('/logout')->assertRedirect('/');
    expect(Activity::count())->toBe(1);
    expect(Activity::first()->event)->toBe('logout');

    // 8. Échec de connexion -> 1 ligne, mot de passe tenté jamais stocké
    Activity::query()->delete();
    $this->post('/connexion', [
        'email' => 'admin.audit@soroc.bj',
        'password' => 'TentativeSecrete999!',
    ])->assertSessionHasErrors('email');

    expect(Activity::count())->toBe(1);
    $failedLog = Activity::first();
    expect($failedLog->event)->toBe('login_failed');
    expect(json_encode($failedLog->properties))->not->toContain('TentativeSecrete999!');
});

it('masks sensitive CIP field on Client creation and update using Auditable trait', function (): void {
    Activity::query()->delete();

    $rawCip = '1999888877776';
    $newRawCip = '2000111122223';

    $client = Client::create([
        'nom' => 'Soglo',
        'prenom' => 'Koffi',
        'date_naissance' => '1992-03-15',
        'telephone' => '+2290197123456',
        'cip' => $rawCip,
    ]);

    expect(Activity::count())->toBe(1);
    $createLog = Activity::latest('id')->first();
    expect($createLog->properties['attributes']['cip'] ?? null)->toBe('modifié');
    expect(json_encode($createLog->properties))->not->toContain($rawCip);

    $client->update(['cip' => $newRawCip]);

    expect(Activity::count())->toBe(2);
    $updateLog = Activity::latest('id')->first();
    expect($updateLog->properties['old']['cip'] ?? null)->toBe('modifié');
    expect($updateLog->properties['attributes']['cip'] ?? null)->toBe('modifié');
    expect(json_encode($updateLog->properties))->not->toContain($newRawCip);
});

it('logs 403 access denied attempts and keeps the audit log read-only', function (): void {
    $secretaire = User::factory()->create();
    $secretaire->assignRole('secretaire');
    Activity::query()->delete();

    $this->actingAs($secretaire)
        ->withHeaders(['User-Agent' => 'AuditTestAgent/2.0'])
        ->get(route('admin.audit.index'))
        ->assertForbidden();

    expect(Activity::where('event', 'access_denied')->count())->toBe(1);
    $deniedLog = Activity::where('event', 'access_denied')->first();
    expect($deniedLog->causer_id)->toBe($secretaire->id);
    expect($deniedLog->properties['user_agent'] ?? null)->toBe('AuditTestAgent/2.0');

    // Accès autorisé avec audit.voir + filtrage + aucune route d'écriture/suppression
    $secretaire->givePermissionTo('audit.voir');

    $this->actingAs($secretaire)
        ->get(route('admin.audit.index', ['action' => 'access_denied']))
        ->assertOk()
        ->assertSee("Journal d'audit", false)
        ->assertSee('Accès refusé (403)');

    $this->actingAs($secretaire)->post('/admin/audit', [])->assertStatus(405);
    $this->actingAs($secretaire)->put('/admin/audit', [])->assertStatus(405);
    $this->actingAs($secretaire)->delete('/admin/audit/1')->assertNotFound();
});
