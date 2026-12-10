<x-admin-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-foreground">Gestion des utilisateurs</h1>
            <p class="text-xs text-muted-foreground hidden sm:block">Comptes administrateurs et secrétaires, activation et droits par écran</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if ($notice = session('temporary_password_notice'))
            <div
                x-data="{ copied: false }"
                class="rounded-2xl bg-primary-soft border border-brand/30 p-5 space-y-3 shadow-sm"
            >
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <x-ui.badge variant="brand">Affichage unique · Mot de passe temporaire</x-ui.badge>
                        <h2 class="mt-2 text-base font-bold text-foreground">
                            Mot de passe généré ({{ $notice['context'] }}) pour {{ $notice['user_name'] }}
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            Communiquez ce mot de passe de manière sécurisée à <strong>{{ $notice['email'] }}</strong>. Il ne sera plus réaffiché et devra être changé à la première connexion.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <code class="flex-1 rounded-xl bg-background border border-border px-4 py-2.5 text-sm font-mono font-bold text-primary select-all">
                        {{ $notice['password'] }}
                    </code>
                    <x-ui.button
                        type="button"
                        variant="primary"
                        size="sm"
                        @click="navigator.clipboard?.writeText(@js($notice['password'])); copied = true; setTimeout(() => copied = false, 2000)"
                    >
                        <span x-show="!copied">Copier</span>
                        <span x-show="copied" x-cloak>Copié !</span>
                    </x-ui.button>
                </div>
            </div>
        @endif

        @if (session('success'))
            <div class="rounded-xl bg-primary-soft border border-brand/20 px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl bg-destructive/10 border border-destructive/30 px-4 py-3 text-sm font-medium text-destructive">
                {{ session('error') }}
            </div>
        @endif

        <!-- Barre recherche + filtre statut + bouton création -->
        <x-ui.card class="bg-background relative overflow-hidden" padding="p-4 sm:p-5">
            <div data-live-progress class="absolute inset-x-0 top-0 hidden h-0.5 animate-pulse bg-brand" aria-hidden="true"></div>
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <form method="GET" action="{{ route('admin.users.index') }}" data-live-form data-live-target="#users-results" class="flex-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="flex-1">
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            autocomplete="off"
                            placeholder="Rechercher par nom, e-mail ou téléphone..."
                            class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                        >
                    </div>

                    <div class="w-full sm:w-44">
                        <select
                            name="statut"
                            class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="actif" @selected($statut === 'actif')>Actifs</option>
                            <option value="desactive" @selected($statut === 'desactive')>Désactivés</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-ui.button type="submit" variant="outline" size="md">
                            Filtrer
                        </x-ui.button>
                        @if ($search !== '' || $statut !== '')
                            <a href="{{ route('admin.users.index') }}" data-reset class="text-xs font-semibold text-muted-foreground hover:text-foreground px-2">
                                Réinitialiser
                            </a>
                        @endif
                    </div>
                </form>

                <x-ui.button :href="route('admin.users.create')" variant="primary" size="md" :loader="true" loadingText="Ouverture...">
                    <span>+ Nouveau compte</span>
                </x-ui.button>
            </div>
        </x-ui.card>

        <!-- Tableau des comptes -->
        @fragment('results')
        <div id="users-results" aria-live="polite" class="transition-opacity duration-200">
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Utilisateur</th>
                    <th class="px-5 py-3.5">Téléphone</th>
                    <th class="px-5 py-3.5">Rôle</th>
                    <th class="px-5 py-3.5">Statut</th>
                    <th class="px-5 py-3.5">Dernière connexion</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </x-slot:head>

            @forelse ($users as $account)
                @php
                    $roleName = $account->roles->first()?->name;
                @endphp
                <tr class="cv-row hover:bg-surface/70 transition">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-primary-soft text-brand font-bold text-xs flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($account->prenom ?: $account->name, 0, 1)) }}{{ strtoupper(substr($account->nom ?: '', 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-foreground">{{ $account->name }}</p>
                                <p class="text-xs text-muted-foreground">{{ $account->email }}</p>
                            </div>
                        </div>
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap text-xs text-foreground">
                        {{ $account->telephone ?: '—' }}
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap">
                        @php
                            $roleEnum = $roleName ? \App\Enums\UserRole::tryFrom($roleName) : null;
                        @endphp
                        @if ($roleName === 'admin')
                            <x-ui.badge variant="primary">Admin</x-ui.badge>
                        @elseif ($roleEnum)
                            <x-ui.badge variant="soft">{{ $roleEnum->label() }}</x-ui.badge>
                        @elseif ($roleName === 'secretaire')
                            <x-ui.badge variant="soft">Secrétaire</x-ui.badge>
                        @else
                            <x-ui.badge variant="outline">{{ $roleName ?? 'Aucun' }}</x-ui.badge>
                        @endif
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap">
                        <div class="flex flex-col items-start gap-1">
                            @if ($account->is_active)
                                <x-ui.badge variant="soft">Actif</x-ui.badge>
                            @else
                                <x-ui.badge variant="destructive">Désactivé</x-ui.badge>
                            @endif

                            @if ($account->must_change_password)
                                <span class="text-[11px] font-medium text-warning">MDP temporaire</span>
                            @endif
                        </div>
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap text-xs text-muted-foreground">
                        {{ $account->last_login_at?->format('d/m/Y H:i') ?? 'Jamais connecté' }}
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex flex-wrap items-center justify-end gap-2">
                            <x-ui.button :href="route('admin.users.edit', $account)" variant="outline" size="sm">
                                Modifier
                            </x-ui.button>

                            @if ($roleName !== 'admin')
                                <x-ui.button :href="route('admin.users.permissions.edit', $account)" variant="secondary" size="sm">
                                    Droits d'accès
                                </x-ui.button>
                            @endif

                            <form
                                method="POST"
                                action="{{ route('admin.users.reset-password', $account) }}"
                                onsubmit="return confirm('Générer un nouveau mot de passe temporaire et déconnecter {{ addslashes($account->name) }} ?')"
                            >
                                @csrf
                                <x-ui.button type="submit" variant="outline" size="sm">
                                    Réinitialiser MDP
                                </x-ui.button>
                            </form>

                            @if (! $account->is(auth()->user()))
                                <form
                                    method="POST"
                                    action="{{ route('admin.users.toggle-status', $account) }}"
                                    onsubmit="return confirm('Confirmer le changement de statut pour {{ addslashes($account->name) }} ?')"
                                >
                                    @csrf
                                    <x-ui.button
                                        type="submit"
                                        :variant="$account->is_active ? 'destructive' : 'secondary'"
                                        size="sm"
                                    >
                                        {{ $account->is_active ? 'Désactiver' : 'Réactiver' }}
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-10 text-center text-sm text-muted-foreground">
                        Aucun compte utilisateur trouvé.
                    </td>
                </tr>
            @endforelse

            @if ($users->hasPages())
                <x-slot:pagination>
                    {{ $users->links() }}
                </x-slot:pagination>
            @endif
        </x-ui.table>
        </div>
        @endfragment
    </div>

    @push('scripts')
        @vite('resources/js/pages/live-search.js')
    @endpush
</x-admin-layout>
