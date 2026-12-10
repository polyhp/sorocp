<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Support\SorocCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Activitylog\ActivityLogStatus;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a paginated, searchable list of user accounts.
     */
    public function index(Request $request): View|Response
    {
        $search = $request->string('search')->trim()->toString();
        $statut = $request->string('statut')->trim()->toString();

        $users = User::query()
            ->with(['roles', 'permissions'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('nom', 'like', "%{$search}%")
                        ->orWhere('prenom', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('telephone', 'like', "%{$search}%");
                });
            })
            ->when($statut === 'actif', fn ($query) => $query->where('is_active', true))
            ->when($statut === 'desactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $view = view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'statut' => $statut,
        ]);

        if ($request->header('X-Live-Fragment') === '1') {
            return response($view->fragment('results'));
        }

        return $view;
    }

    /**
     * Show the form for creating a new user account.
     */
    public function create(): View
    {
        return view('admin.users.create', [
            'user' => null,
            'roles' => Role::query()->whereIn('name', UserRole::values())->orderBy('name')->get(),
            'selectedRole' => UserRole::Accueil->value,
        ]);
    }

    /**
     * Create a new user account with an auto-generated strong temporary password.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $temporaryPassword = $this->generateTemporaryPassword();

        $user = DB::transaction(function () use ($validated, $temporaryPassword, $request): User {
            $user = $this->withoutModelAudit(function () use ($validated, $temporaryPassword): User {
                $created = User::create([
                    'name' => $this->buildFullName($validated),
                    'nom' => trim($validated['nom']),
                    'prenom' => trim($validated['prenom']),
                    'telephone' => ! empty($validated['telephone']) ? trim($validated['telephone']) : null,
                    'email' => $validated['email'],
                    'password' => Hash::make($temporaryPassword),
                    'is_active' => true,
                    'must_change_password' => true,
                ]);

                $created->forceFill(['email_verified_at' => now()])->save();
                $created->syncRoles([$validated['role']]);

                return $created;
            });

            activity('utilisateurs')
                ->causedBy($request->user())
                ->performedOn($user)
                ->event('created')
                ->withProperties([
                    'attributes' => [
                        'name' => $user->name,
                        'nom' => $user->nom,
                        'prenom' => $user->prenom,
                        'telephone' => $user->telephone,
                        'email' => $user->email,
                        'role' => $validated['role'],
                        'password' => $temporaryPassword,
                        'is_active' => true,
                        'must_change_password' => true,
                    ],
                ])
                ->log("Création du compte {$user->name} ({$validated['role']})");

            return $user;
        });

        SorocCache::bumpMenuVersion();

        return redirect()
            ->route('admin.users.index')
            ->with('temporary_password_notice', [
                'user_name' => $user->name,
                'email' => $user->email,
                'password' => $temporaryPassword,
                'context' => 'création',
            ])
            ->with('success', "Le compte de {$user->name} a été créé.");
    }

    /**
     * Show the form for editing user account details and role.
     */
    public function edit(User $user): View
    {
        $user->load('roles');

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::query()->whereIn('name', UserRole::values())->orderBy('name')->get(),
            'selectedRole' => $user->roles->first()?->name ?? UserRole::Accueil->value,
        ]);
    }

    /**
     * Update user account details and role (protecting the last active admin).
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        if ($validated['role'] !== 'admin' && $user->isLastActiveAdmin()) {
            return back()
                ->withInput()
                ->with('error', 'Impossible de rétrograder le dernier administrateur actif.');
        }

        $oldSnapshot = [
            'name' => $user->name,
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'telephone' => $user->telephone,
            'email' => $user->email,
            'role' => $user->roles->first()?->name,
        ];

        $newSnapshot = [
            'name' => $this->buildFullName($validated),
            'nom' => trim($validated['nom']),
            'prenom' => trim($validated['prenom']),
            'telephone' => ! empty($validated['telephone']) ? trim($validated['telephone']) : null,
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        DB::transaction(function () use ($user, $oldSnapshot, $newSnapshot, $request): void {
            $this->withoutModelAudit(function () use ($user, $newSnapshot): void {
                $user->update([
                    'name' => $newSnapshot['name'],
                    'nom' => $newSnapshot['nom'],
                    'prenom' => $newSnapshot['prenom'],
                    'telephone' => $newSnapshot['telephone'],
                    'email' => $newSnapshot['email'],
                ]);

                $user->syncRoles([$newSnapshot['role']]);
            });

            $changedOld = [];
            $changedNew = [];

            foreach ($newSnapshot as $key => $value) {
                if (($oldSnapshot[$key] ?? null) !== $value) {
                    $changedOld[$key] = $oldSnapshot[$key] ?? null;
                    $changedNew[$key] = $value;
                }
            }

            if ($changedNew !== []) {
                activity('utilisateurs')
                    ->causedBy($request->user())
                    ->performedOn($user)
                    ->event('updated')
                    ->withProperties([
                        'old' => $changedOld,
                        'attributes' => $changedNew,
                    ])
                    ->log("Modification du compte {$user->name}");
            }
        });

        SorocCache::bumpMenuVersion();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Le compte de {$user->name} a été mis à jour.");
    }

    /**
     * Deactivate or reactivate a user account (protecting self and last active admin).
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        if ($user->is_active && $user->isLastActiveAdmin()) {
            return back()->with('error', 'Impossible de désactiver le dernier administrateur actif.');
        }

        $newState = ! $user->is_active;

        DB::transaction(function () use ($user, $newState): void {
            $user->update(['is_active' => $newState]);

            if (! $newState) {
                $user->invalidateSessions();
            }
        });

        $label = $newState ? 'réactivé' : 'désactivé';

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Le compte de {$user->name} a été {$label}.");
    }

    /**
     * Generate a new temporary password, force password change, and invalidate open sessions.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $temporaryPassword = $this->generateTemporaryPassword();

        DB::transaction(function () use ($user, $temporaryPassword): void {
            $user->update([
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
            ]);

            $user->invalidateSessions();
        });

        SorocCache::bumpMenuVersion();

        return redirect()
            ->route('admin.users.index')
            ->with('temporary_password_notice', [
                'user_name' => $user->name,
                'email' => $user->email,
                'password' => $temporaryPassword,
                'context' => 'réinitialisation',
            ])
            ->with('success', "Un nouveau mot de passe temporaire a été généré pour {$user->name}.");
    }

    /**
     * Display the dedicated menu > submenu > actions permissions tree for a user.
     */
    public function editPermissions(User $user): View
    {
        $user->load(['roles', 'permissions']);

        return view('admin.users.permissions', [
            'user' => $user,
            'permissionGroups' => config('permission_groups.groups', []),
            'presets' => config('permission_groups.presets', []),
            'assignedPermissions' => $user->getAllPermissions()->pluck('name')->all(),
        ]);
    }

    /**
     * Atomically sync direct permissions for a user and log exact changes in ActivityLog.
     */
    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        if ($user->isLastActiveAdmin()) {
            return back()->with('error', 'Les droits du dernier administrateur actif ne peuvent pas être restreints.');
        }

        $validPermissions = collect(config('permission_groups.groups', []))
            ->flatMap(fn (array $group) => array_keys($group['permissions']))
            ->unique()
            ->values()
            ->all();

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($validPermissions)],
        ]);

        $newPermissions = array_values(array_unique($validated['permissions'] ?? []));
        $oldPermissions = $user->permissions()->pluck('name')->all();

        DB::transaction(function () use ($user, $newPermissions, $oldPermissions, $request): void {
            foreach ($newPermissions as $permissionName) {
                Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]);
            }

            $user->syncPermissions($newPermissions);

            $added = array_values(array_diff($newPermissions, $oldPermissions));
            $removed = array_values(array_diff($oldPermissions, $newPermissions));

            activity('utilisateurs')
                ->causedBy($request->user())
                ->performedOn($user)
                ->event('permissions_updated')
                ->withProperties([
                    'old' => ['permissions' => $oldPermissions],
                    'attributes' => ['permissions' => $newPermissions],
                    'ajoutees' => $added,
                    'retirees' => $removed,
                ])
                ->log("Modification des droits d'accès de {$user->name}");
        });

        SorocCache::bumpMenuVersion();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Les droits d'accès de {$user->name} ont été enregistrés.");
    }

    /**
     * Temporarily suppress Eloquent model event logging to emit a single consolidated audit entry.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function withoutModelAudit(callable $callback): mixed
    {
        $status = app(ActivityLogStatus::class);
        $wasDisabled = $status->disabled();
        $status->disable();

        try {
            return $callback();
        } finally {
            if (! $wasDisabled) {
                $status->enable();
            }
        }
    }

    /**
     * Build the full display name from prenom and nom.
     *
     * @param  array<string, mixed>  $validated
     */
    private function buildFullName(array $validated): string
    {
        return trim("{$validated['prenom']} {$validated['nom']}");
    }

    /**
     * Generate a random 16-character password guaranteed to satisfy Password::defaults().
     */
    private function generateTemporaryPassword(): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $symbols = '!@#$%&*?';

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        $pool = $upper.$lower.$digits.$symbols;

        while (count($chars) < 16) {
            $chars[] = $pool[random_int(0, strlen($pool) - 1)];
        }

        return Str::of(implode('', $chars))->split(1)->shuffle()->implode('');
    }
}
