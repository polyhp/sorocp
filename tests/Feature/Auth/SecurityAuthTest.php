<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('disables public registration routes completely', function (): void {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Intruder',
        'email' => 'intruder@soroc.bj',
        'password' => 'Soroc@Strong2026!',
        'password_confirmation' => 'Soroc@Strong2026!',
    ])->assertNotFound();

    $this->assertGuest();
});

it('authenticates an active user on /connexion, regenerates session, and sets last_login_at', function (): void {
    $user = User::factory()->create([
        'email' => 'agent@soroc.bj',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->get('/connexion')->assertOk()->assertSee('Connexion à SOROC-P');

    $oldSessionId = session()->getId();

    $response = $this->post('/connexion', [
        'email' => 'agent@soroc.bj',
        'password' => 'Soroc@Test2026!',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($oldSessionId);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('returns the same neutral error message on invalid credentials or unknown account', function (): void {
    $user = User::factory()->create(['email' => 'agent@soroc.bj']);

    $wrongPassword = $this->from('/connexion')->post('/connexion', [
        'email' => 'agent@soroc.bj',
        'password' => 'WrongPass123!',
    ]);
    $wrongPassword->assertSessionHasErrors('email');
    $msgWrongPass = session('errors')->first('email');

    $unknownEmail = $this->from('/connexion')->post('/connexion', [
        'email' => 'inconnu@soroc.bj',
        'password' => 'WrongPass123!',
    ]);
    $unknownEmail->assertSessionHasErrors('email');
    $msgUnknown = session('errors')->first('email');

    expect($msgWrongPass)
        ->toBe($msgUnknown)
        ->toBe('Identifiants invalides ou accès indisponible.');
});

it('locks out repeated failed attempts per account across different IPs and per IP across accounts', function (): void {
    User::factory()->create(['email' => 'cible@soroc.bj']);

    // 5 échecs sur le même compte depuis 5 IP différentes -> verrouillage par compte
    foreach (range(1, 5) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$attempt}"])
            ->post('/connexion', [
                'email' => 'cible@soroc.bj',
                'password' => 'BadPassword99!',
            ])
            ->assertSessionHasErrors('email');
    }

    $lockedAccount = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
        ->post('/connexion', [
            'email' => 'cible@soroc.bj',
            'password' => 'Soroc@Test2026!',
        ]);
    $lockedAccount->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Trop de tentatives de connexion');
    $this->assertGuest();

    // 10 échecs depuis la même IP sur 10 comptes différents -> verrouillage par IP
    foreach (range(1, 10) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.50'])
            ->post('/connexion', [
                'email' => "user{$attempt}@soroc.bj",
                'password' => 'BadPassword99!',
            ])
            ->assertSessionHasErrors('email');
    }

    $lockedIp = $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.50'])
        ->post('/connexion', [
            'email' => 'autre@soroc.bj',
            'password' => 'Soroc@Test2026!',
        ]);
    $lockedIp->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Trop de tentatives de connexion');
});

it('blocks disabled accounts from logging in and revokes open sessions immediately', function (): void {
    $disabledUser = User::factory()->inactive()->create([
        'email' => 'desactive@soroc.bj',
    ]);

    $this->post('/connexion', [
        'email' => 'desactive@soroc.bj',
        'password' => 'Soroc@Test2026!',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe('Identifiants invalides ou accès indisponible.');
    $this->assertGuest();

    // Compte actif connecté dont le statut passe à désactivé pendant sa session
    $activeUser = User::factory()->create(['is_active' => true]);
    $this->actingAs($activeUser)->get('/dashboard')->assertOk();

    $activeUser->update(['is_active' => false]);

    $this->actingAs($activeUser)
        ->get('/dashboard')
        ->assertRedirect(route('connexion'));

    $this->assertGuest();
});

it('logs out automatically after configurable inactivity timeout', function (): void {
    config()->set('soroc.inactivity_timeout_minutes', 30);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['last_activity_at' => now()->subMinutes(31)->timestamp])
        ->get('/dashboard')
        ->assertRedirect(route('connexion'));

    $this->assertGuest();
});

it('forces temporary password change before accessing the app and enforces 12-char strong policy', function (): void {
    $user = User::factory()->mustChangePassword()->create([
        'email' => 'nouvelle@soroc.bj',
    ]);

    $this->post('/connexion', [
        'email' => 'nouvelle@soroc.bj',
        'password' => 'Soroc@Test2026!',
    ])->assertRedirect(route('password.force.edit'));

    // Toute tentative d'accès direct à une autre page redirige vers le changement obligatoire
    $this->get('/dashboard')->assertRedirect(route('password.force.edit'));
    $this->get('/profile')->assertRedirect(route('password.force.edit'));

    // Mot de passe trop faible rejeté
    $this->put(route('password.force.update'), [
        'current_password' => 'Soroc@Test2026!',
        'password' => 'faible123',
        'password_confirmation' => 'faible123',
    ])->assertSessionHasErrors('password');

    // Mot de passe conforme accepté et débloque l'accès
    $this->put(route('password.force.update'), [
        'current_password' => 'Soroc@Test2026!',
        'password' => 'Soroc@Secretaire99!',
        'password_confirmation' => 'Soroc@Secretaire99!',
    ])->assertRedirect(route('dashboard'));

    expect($user->fresh()->must_change_password)->toBeFalse();
    expect(Hash::check('Soroc@Secretaire99!', $user->fresh()->password))->toBeTrue();

    $this->get('/dashboard')->assertOk();
});

it('allows creating the first admin via interactive artisan command without seeded passwords', function (): void {
    $this->seed(DatabaseSeeder::class);
    expect(User::count())->toBe(0);

    $this->artisan('soroc:create-admin')
        ->expectsQuestion('Nom', 'Dossou')
        ->expectsQuestion('Prénom', 'Marc')
        ->expectsQuestion('Adresse e-mail', 'marc.dossou@soroc.bj')
        ->expectsQuestion('Téléphone (optionnel)', '+2290197000000')
        ->expectsQuestion('Mot de passe (12 caractères min., majuscule, minuscule, chiffre, symbole)', 'Soroc@Admin2026!')
        ->expectsQuestion('Confirmer le mot de passe', 'Soroc@Admin2026!')
        ->assertSuccessful();

    $admin = User::where('email', 'marc.dossou@soroc.bj')->firstOrFail();
    expect($admin->hasRole('admin'))->toBeTrue();
    expect($admin->is_active)->toBeTrue();
    expect($admin->must_change_password)->toBeFalse();
});
