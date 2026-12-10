<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Services\MenuService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's 7 roles and granular permissions without hardcoded passwords.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(MenuService::allPermissions()) as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        foreach (UserRole::cases() as $roleEnum) {
            $role = Role::firstOrCreate([
                'name' => $roleEnum->value,
                'guard_name' => 'web',
            ]);

            if ($roleEnum !== UserRole::Admin) {
                $role->syncPermissions($roleEnum->defaultPermissions());
            }
        }

        // Compatibilité ascendante avec l'ancien rôle générique (permissions granulaires par utilisateur).
        Role::firstOrCreate([
            'name' => 'secretaire',
            'guard_name' => 'web',
        ]);

        $this->call(ContractTypeSeeder::class);
    }
}
