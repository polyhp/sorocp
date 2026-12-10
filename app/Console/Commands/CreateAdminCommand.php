<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\MenuService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'soroc:create-admin
                            {--nom= : Nom de famille}
                            {--prenom= : Prénom}
                            {--email= : Adresse e-mail}
                            {--telephone= : Numéro de téléphone}';

    /**
     * The console command description.
     */
    protected $description = 'Crée un compte administrateur avec saisie interactive sécurisée du mot de passe';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $nom = trim((string) ($this->option('nom') ?: $this->ask('Nom')));
        $prenom = trim((string) ($this->option('prenom') ?: $this->ask('Prénom')));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Adresse e-mail'))));
        $telephone = trim((string) ($this->option('telephone') ?: $this->ask('Téléphone (optionnel)', '')));

        $identityValidator = Validator::make([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
        ], [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
        ]);

        if ($identityValidator->fails()) {
            foreach ($identityValidator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = $this->promptStrongPassword();

        if ($password === null) {
            return self::FAILURE;
        }

        $admin = DB::transaction(function () use ($nom, $prenom, $email, $telephone, $password): User {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            foreach (array_keys(MenuService::allPermissions()) as $permissionName) {
                Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]);
            }

            $adminRole = Role::firstOrCreate([
                'name' => 'admin',
                'guard_name' => 'web',
            ]);

            $user = User::create([
                'name' => trim("{$prenom} {$nom}"),
                'nom' => $nom,
                'prenom' => $prenom,
                'telephone' => $telephone !== '' ? $telephone : null,
                'email' => $email,
                'password' => Hash::make($password),
                'is_active' => true,
                'must_change_password' => false,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$adminRole]);

            activity('utilisateurs')
                ->performedOn($user)
                ->withProperties(['email' => $user->email, 'role' => 'admin', 'source' => 'artisan:soroc:create-admin'])
                ->log("Création du compte administrateur {$user->email} via CLI");

            return $user;
        });

        $this->info("Administrateur créé avec succès : {$admin->name} ({$admin->email})");

        return self::SUCCESS;
    }

    private function promptStrongPassword(): ?string
    {
        $password = (string) $this->secret('Mot de passe (12 caractères min., majuscule, minuscule, chiffre, symbole)');
        $confirmation = (string) $this->secret('Confirmer le mot de passe');

        $validator = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return null;
        }

        return $password;
    }
}
