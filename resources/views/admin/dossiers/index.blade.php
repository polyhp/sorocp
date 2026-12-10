<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Clients & Dossiers</h1>
                <p class="hidden text-xs text-muted-foreground sm:block">
                    Consultez les fiches clients, suivez les validations et gérez les dossiers SOROC-P
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @canany(['exports.pdf', 'documents.imprimer', 'clients.voir'])
                    <x-ui.button :href="route('admin.exports.dossiers', request()->query())" variant="outline" size="sm" target="_blank">
                        PDF Clients
                    </x-ui.button>
                    <x-ui.button :href="route('admin.exports.motos-thermiq', request()->query())" variant="outline" size="sm" target="_blank">
                        PDF Motos Thermique
                    </x-ui.button>
                @endcanany

                @can('clients.creer')
                    <x-ui.button :href="route('admin.clients.accueil-wizard')" variant="secondary" size="sm" :loader="true" loadingText="Ouverture...">
                        Assistant Accueil
                    </x-ui.button>
                    <x-ui.button :href="route('admin.clients.inscription')" size="sm" :loader="true" loadingText="Ouverture...">
                        + Nouvelle inscription
                    </x-ui.button>
                @endcan
            </div>
        </div>
    </x-slot>

    @php
        $commune = $commune ?? '';
        $quartier = $quartier ?? '';
        $hasActiveFilters = $search !== '' || $statutFilter !== '' || $commune !== '' || $quartier !== '' || $contractTypeId !== '' || $dateDebut !== '' || $dateFin !== '';
        $hasSecondaryFilters = $commune !== '' || $quartier !== '' || $contractTypeId !== '' || $dateDebut !== '' || $dateFin !== '';

        // Compteurs par statut (facultatif : voir INSTALLATION.md). Sans eux, les pastilles s'affichent sans nombre.
        $counts = $statutCounts ?? null;

        $sortUrl = function (string $column) use ($sort, $direction): string {
            $nextDirection = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';

            return route('admin.dossiers.index', array_merge(request()->query(), [
                'sort' => $column,
                'direction' => $nextDirection,
                'cursor' => null,
                'page' => null,
            ]));
        };

        $sortIndicator = fn (string $column): string => $sort !== $column ? '' : ($direction === 'asc' ? '↑' : '↓');

        // Lien d'une pastille de statut : on garde la recherche et les autres filtres
        $chipUrl = fn (string $value): string => route('admin.dossiers.index', array_filter(
            array_merge(request()->except(['page', 'cursor', 'statut']), ['statut' => $value]),
            fn ($v) => $v !== null && $v !== ''
        ));

        $inputClass = 'w-full rounded-xl border-border bg-surface text-sm text-foreground placeholder:text-muted-foreground focus:border-brand focus:bg-background focus:ring-brand';
    @endphp

    <div class="space-y-5">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-primary/20 bg-primary-soft px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-xl border border-destructive/20 bg-destructive/10 px-4 py-3 text-sm font-medium text-destructive">
                {{ session('error') }}
            </div>
        @endif

        @canany(['dossiers.visite.assigner', 'clients.creer', 'clients.modifier'])
            <div class="flex flex-wrap items-center gap-2 border-b border-border pb-3" role="tablist" aria-label="Vue des dossiers">
                <a
                    href="{{ route('admin.dossiers.index') }}"
                    role="tab"
                    aria-selected="{{ $activeTab === 'liste' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition {{ $activeTab === 'liste' ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}"
                >
                    Liste des clients
                </a>
                @can('dossiers.visite.assigner')
                    <a
                        href="{{ route('admin.dossiers.index', ['tab' => 'assignation']) }}"
                        role="tab"
                        aria-selected="{{ $activeTab === 'assignation' ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition {{ $activeTab === 'assignation' ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}"
                    >
                        Assignation des dossiers
                        @if (($unassignedCount ?? 0) > 0)
                            <span class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-[11px] font-bold {{ $activeTab === 'assignation' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">
                                {{ $unassignedCount }} non assigné{{ $unassignedCount > 1 ? 's' : '' }}
                            </span>
                        @endif
                    </a>
                @endcan
                <a
                    href="{{ route('admin.dossiers.index', ['tab' => 'incomplets']) }}"
                    role="tab"
                    aria-selected="{{ $activeTab === 'incomplets' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition {{ $activeTab === 'incomplets' ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}"
                >
                    Dossiers incomplets
                    @if (($incompleteCount ?? 0) > 0)
                        <span class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-[11px] font-bold {{ $activeTab === 'incomplets' ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-800' }}">
                            {{ $incompleteCount }}
                        </span>
                    @endif
                </a>
            </div>
        @endcanany

        @if ($activeTab === 'assignation')
            <x-ui.card padding="p-4 sm:p-5" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ([
                            'non_assignes' => 'Non assignés',
                            'assignes' => 'Déjà assignés',
                            'tous' => 'Tous les brouillons',
                        ] as $filterKey => $filterLabel)
                            <a
                                href="{{ route('admin.dossiers.index', array_filter(['tab' => 'assignation', 'assign_filter' => $filterKey, 'search' => $search])) }}"
                                class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $assignFilter === $filterKey ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}"
                            >
                                {{ $filterLabel }}
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('admin.dossiers.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="tab" value="assignation">
                        <input type="hidden" name="assign_filter" value="{{ $assignFilter }}">
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Rechercher un dossier ou client..."
                            class="w-64 rounded-xl border-border bg-surface text-xs text-foreground focus:border-brand focus:ring-brand"
                        >
                        <x-ui.button type="submit" size="sm" variant="outline">Rechercher</x-ui.button>
                    </form>
                </div>

                <div class="space-y-3">
                    @forelse ($assignDossiers as $dossier)
                        <div class="rounded-2xl border border-border bg-surface/60 p-4 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.dossiers.show', $dossier) }}" class="text-sm font-bold text-foreground hover:text-primary hover:underline">
                                        {{ $dossier->client?->nom_complet ?: 'Client à compléter' }}
                                    </a>
                                    <span class="text-xs font-mono font-semibold text-primary">{{ $dossier->numero }}</span>
                                    @if ($dossier->visiteAgent)
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">
                                            Assigné à : {{ $dossier->visiteAgent->name }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                            Non assigné
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ $dossier->client?->telephone ?? 'Téléphone —' }}
                                    @if ($dossier->motoThermiq?->immatriculation)
                                        • {{ $dossier->motoThermiq->immatriculation }}
                                    @endif
                                    • Créé le {{ $dossier->created_at?->format('d/m/Y') }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-end gap-2">
                                @if ($visiteurs->isNotEmpty())
                                    <form method="POST" action="{{ route('admin.visites.affecter', $dossier) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        <input type="hidden" name="redirect_to" value="dossiers">
                                        <input type="hidden" name="assign_filter" value="{{ $assignFilter }}">
                                        <select name="visiteur_id" required class="min-w-52 rounded-xl border-border bg-background text-xs sm:text-sm">
                                            <option value="">Choisir un visiteur...</option>
                                            @foreach ($visiteurs as $visiteur)
                                                <option value="{{ $visiteur->id }}" @selected($dossier->visite_agent_id === $visiteur->id)>
                                                    {{ $visiteur->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-ui.button type="submit" size="sm">
                                            {{ $dossier->visite_agent_id ? 'Réassigner' : 'Assigner' }}
                                        </x-ui.button>
                                    </form>
                                @else
                                    <p class="text-xs font-medium text-amber-800">Aucun visiteur actif disponible.</p>
                                @endif

                                @if ($dossier->visite_agent_id !== null)
                                    <form method="POST" action="{{ route('admin.visites.desaffecter', $dossier) }}">
                                        @csrf
                                        <input type="hidden" name="redirect_to" value="dossiers">
                                        <input type="hidden" name="assign_filter" value="{{ $assignFilter }}">
                                        <x-ui.button type="submit" variant="outline" size="sm" class="text-destructive border-destructive/30 hover:bg-destructive/10">
                                            Désassigner
                                        </x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-muted-foreground">
                            @if ($assignFilter === 'non_assignes')
                                Tous les dossiers Brouillon sont actuellement assignés.
                            @elseif ($assignFilter === 'assignes')
                                Aucun dossier Brouillon assigné pour le moment.
                            @else
                                Aucun dossier Brouillon à afficher.
                            @endif
                        </p>
                    @endforelse
                </div>

                @if ($assignDossiers && $assignDossiers->hasPages())
                    <div>{{ $assignDossiers->links() }}</div>
                @endif
            </x-ui.card>
        @else

        <!-- ============ RECHERCHE ET FILTRES (mise à jour instantanée) ============ -->
        <x-ui.card padding="p-4 sm:p-5" class="relative overflow-hidden">
            <div data-live-progress class="absolute inset-x-0 top-0 hidden h-0.5 animate-pulse bg-brand" aria-hidden="true"></div>

            <form method="GET" action="{{ route('admin.dossiers.index') }}" data-live-form data-live-target="#dossiers-results" class="space-y-4">
                @if ($activeTab === 'incomplets')
                    <input type="hidden" name="tab" value="incomplets">
                @endif
                <input type="hidden" name="statut" value="{{ $statutFilter }}" data-live-statut>
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="direction" value="{{ $direction }}">

                <!-- Pastilles de statut -->
                <div data-status-chips class="-mx-1 flex snap-x gap-2 overflow-x-auto px-1 pb-1" role="group" aria-label="Filtrer par statut">
                    <a href="{{ $chipUrl('') }}" data-chip=""
                       class="snap-start whitespace-nowrap rounded-full px-4 py-2 text-xs font-semibold transition {{ $statutFilter === '' ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}">
                        Tous @if ($counts !== null)<span class="ml-1 opacity-80">{{ collect($statuts)->sum(fn ($s) => $counts[$s->value] ?? 0) }}</span>@endif
                    </a>
                    @foreach ($statuts as $statut)
                        <a href="{{ $chipUrl($statut->value) }}" data-chip="{{ $statut->value }}"
                           class="snap-start whitespace-nowrap rounded-full px-4 py-2 text-xs font-semibold transition {{ $statutFilter === $statut->value ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}">
                            {{ $statut->shortLabel() }} @if ($counts !== null)<span class="ml-1 opacity-80">{{ $counts[$statut->value] ?? 0 }}</span>@endif
                        </a>
                    @endforeach
                </div>

                <!-- Recherche -->
                <div class="relative">
                    <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input id="search" type="search" name="search" value="{{ $search }}" autocomplete="off"
                           placeholder="Nom, téléphone, CIP, plaque Thermique ou N° de dossier…"
                           class="{{ $inputClass }} py-3 pl-11 pr-12">
                    <kbd class="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded-md border border-border bg-background px-2 py-0.5 text-[11px] font-semibold text-muted-foreground sm:block" title="Appuyez sur / pour rechercher">/</kbd>
                </div>

                <!-- Filtres avancés -->
                <details class="group border-t border-border pt-3" @if ($hasSecondaryFilters) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-xs font-semibold text-foreground hover:text-primary [&::-webkit-details-marker]:hidden">
                        <span class="inline-flex items-center gap-1.5">
                            Plus de filtres
                            @if ($hasSecondaryFilters)<span class="h-1.5 w-1.5 rounded-full bg-brand" aria-label="Filtres actifs"></span>@endif
                            <svg class="h-3.5 w-3.5 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                        </span>
                        @if ($hasActiveFilters)
                            <a href="{{ route('admin.dossiers.index') }}" data-reset class="text-xs font-semibold text-brand hover:underline">Réinitialiser</a>
                        @endif
                    </summary>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <div>
                            <label for="commune" class="mb-1 block text-xs font-medium text-muted-foreground">Commune</label>
                            <input id="commune" type="text" name="commune" value="{{ $commune }}" placeholder="Ex: Cotonou, Calavi..." class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="quartier" class="mb-1 block text-xs font-medium text-muted-foreground">Quartier</label>
                            <input id="quartier" type="text" name="quartier" value="{{ $quartier }}" placeholder="Ex: Cadjèhoun, Akpakpa..." class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="contract_type_id" class="mb-1 block text-xs font-medium text-muted-foreground">Type de contrat</label>
                            <select id="contract_type_id" name="contract_type_id" class="{{ $inputClass }}">
                                <option value="">Toutes les formules</option>
                                @foreach ($contractTypes as $type)
                                    <option value="{{ $type->id }}" @selected($contractTypeId === (string) $type->id)>{{ $type->libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="date_debut" class="mb-1 block text-xs font-medium text-muted-foreground">Créé du</label>
                            <input id="date_debut" type="date" name="date_debut" value="{{ $dateDebut }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="date_fin" class="mb-1 block text-xs font-medium text-muted-foreground">Au</label>
                            <input id="date_fin" type="date" name="date_fin" value="{{ $dateFin }}" class="{{ $inputClass }}">
                        </div>
                    </div>
                </details>

                <noscript>
                    <x-ui.button type="submit" size="sm">Filtrer</x-ui.button>
                </noscript>
            </form>
        </x-ui.card>

        <!-- ============ RÉSULTATS (zone remplacée à chaque filtre) ============ -->
        @fragment('results')
        <div id="dossiers-results" aria-live="polite" class="transition-opacity duration-200">

            <div class="mb-3 flex items-center justify-between px-1 text-xs text-muted-foreground">
                <p>
                    <span class="font-bold text-foreground">{{ $dossiers->count() }}</span>
                    dossier{{ $dossiers->count() > 1 ? 's' : '' }} affiché{{ $dossiers->count() > 1 ? 's' : '' }} sur cette page
                    @if ($hasActiveFilters) (filtres actifs) @endif
                </p>
                <p class="hidden sm:block">Cliquez sur une ligne pour ouvrir le dossier</p>
            </div>

            <!-- Cartes mobile (< md) -->
            <div class="grid grid-cols-1 gap-3 md:hidden">
                @forelse ($dossiers as $dossier)
                    <div data-href="{{ route('admin.dossiers.show', $dossier) }}" class="cv-row cursor-pointer">
                        <x-ui.card padding="p-4" class="space-y-3 transition active:scale-[0.99] motion-reduce:transform-none">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-admin.profile-photo :dossier="$dossier" size="md" :enlargeable="true" />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-foreground">
                                            {{ $dossier->client?->nom_complet ?? 'Brouillon sans client' }}
                                        </p>
                                        <p class="text-xs font-semibold text-primary">{{ $dossier->numero }}</p>
                                    </div>
                                </div>
                                <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $dossier->statut->badgeClasses() }}">
                                    {{ $dossier->statut->label() }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 rounded-xl bg-surface p-3 text-xs">
                                <div>
                                    <span class="block text-muted-foreground">Téléphone</span>
                                    @if ($dossier->client?->telephone)
                                        <a href="tel:{{ preg_replace('/\s+/', '', $dossier->client->telephone) }}" class="font-semibold text-primary">{{ $dossier->client->telephone }}</a>
                                    @else <span class="font-semibold text-foreground">—</span> @endif
                                </div>
                                <div>
                                    <span class="block text-muted-foreground">Moto Thermique</span>
                                    <span class="font-semibold text-foreground">{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="block text-muted-foreground">Contrat</span>
                                    <span class="font-semibold text-foreground">{{ $dossier->contractType?->libelle ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="block text-muted-foreground">Début</span>
                                    <span class="font-semibold text-foreground">{{ $dossier->date_debut?->format('d/m/Y') ?? '—' }}</span>
                                </div>
                            </div>

                            @if (in_array($dossier->statut, [\App\Enums\DossierStatut::Brouillon, \App\Enums\DossierStatut::Incomplet], true))
                                @can('clients.creer')
                                    <div class="flex justify-end">
                                        <x-ui.button variant="secondary" size="sm" :href="route('admin.clients.inscription', $dossier)" :loader="true" loadingText="Ouverture...">
                                            Reprendre la saisie
                                        </x-ui.button>
                                    </div>
                                @endcan
                            @endif
                        </x-ui.card>
                    </div>
                @empty
                    @include('admin.dossiers.partials._empty', ['hasActiveFilters' => $hasActiveFilters])
                @endforelse

                @if ($dossiers->hasPages())
                    <div>{{ $dossiers->links() }}</div>
                @endif
            </div>

            <!-- Tableau desktop (>= md) -->
            <div class="hidden md:block">
                @if ($dossiers->isEmpty())
                    @include('admin.dossiers.partials._empty', ['hasActiveFilters' => $hasActiveFilters])
                @else
                    <x-ui.table>
                        <x-slot name="head">
                            <tr>
                                <th class="px-5 py-3.5">
                                    <a href="{{ $sortUrl('numero') }}" class="inline-flex items-center gap-1 hover:text-primary">Dossier <span class="text-primary">{{ $sortIndicator('numero') }}</span></a>
                                </th>
                                <th class="px-5 py-3.5">Client</th>
                                <th class="px-5 py-3.5">Contacts & CIP</th>
                                <th class="px-5 py-3.5">Moto Thermique</th>
                                <th class="px-5 py-3.5">
                                    <a href="{{ $sortUrl('date_debut') }}" class="inline-flex items-center gap-1 hover:text-primary">Contrat <span class="text-primary">{{ $sortIndicator('date_debut') }}</span></a>
                                </th>
                                <th class="px-5 py-3.5">
                                    <a href="{{ $sortUrl('statut') }}" class="inline-flex items-center gap-1 hover:text-primary">Statut <span class="text-primary">{{ $sortIndicator('statut') }}</span></a>
                                </th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </x-slot>

                        @foreach ($dossiers as $dossier)
                            <tr data-href="{{ route('admin.dossiers.show', $dossier) }}" class="cv-row group cursor-pointer transition hover:bg-primary-soft/40">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <a href="{{ route('admin.dossiers.show', $dossier) }}" class="font-bold text-primary hover:underline">{{ $dossier->numero }}</a>
                                    <p class="mt-0.5 text-[11px] text-muted-foreground">{{ ($dossier->soumis_at ?? $dossier->created_at)?->format('d/m/Y') }}</p>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <x-admin.profile-photo :dossier="$dossier" size="md" :enlargeable="true" />
                                        <div class="min-w-0">
                                            <p class="font-semibold text-foreground">{{ $dossier->client?->nom_complet ?? 'Brouillon en cours' }}</p>
                                            <p class="text-xs text-muted-foreground">
                                                @if ($dossier->client?->date_naissance)
                                                    {{ $dossier->client->age }} ans
                                                @else
                                                    Identité non renseignée
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    @if ($dossier->client?->telephone)
                                        <a href="tel:{{ preg_replace('/\s+/', '', $dossier->client->telephone) }}" class="font-medium text-foreground hover:text-primary hover:underline">{{ $dossier->client->telephone }}</a>
                                    @else
                                        <span class="font-medium text-foreground">—</span>
                                    @endif
                                    <p class="text-xs text-muted-foreground">CIP : {{ $dossier->client?->cip ?? '—' }}</p>
                                </td>

                                 <td class="px-5 py-4">
                                    <p class="font-medium text-foreground">{{ $dossier->motoThermiq?->modele ?? '—' }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ $dossier->motoThermiq?->immatriculation ?? '—' }}
                                        @if ($dossier->motoThermiq?->numero_chassis)
                                            • {{ $dossier->motoThermiq->numero_chassis }}
                                        @endif
                                    </p>
                                    @if ($dossier->motoElectrique)
                                        <p class="text-[11px] font-semibold text-primary mt-0.5">
                                            Électrique : {{ $dossier->motoElectrique->numero_chassis }}
                                        </p>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-medium text-foreground">{{ $dossier->contractType?->libelle ?? '—' }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ $dossier->date_debut ? 'Début : '.$dossier->date_debut->format('d/m/Y') : 'Non planifié' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $dossier->statut->badgeClasses() }}">{{ $dossier->statut->shortLabel() }}</span>
                                    @if (in_array($dossier->statut, [\App\Enums\DossierStatut::Brouillon, \App\Enums\DossierStatut::Incomplet], true))
                                        @can('dossiers.visite.assigner')
                                            <p class="mt-1 text-[11px] {{ $dossier->visiteAgent ? 'text-emerald-700 font-medium' : 'text-amber-700 font-medium' }}">
                                                {{ $dossier->visiteAgent ? 'Visiteur : '.$dossier->visiteAgent->name : 'Non assigné' }}
                                            </p>
                                        @endcan
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($dossier->statut === \App\Enums\DossierStatut::Brouillon)
                                            @can('clients.creer')
                                                <x-ui.button variant="secondary" size="sm" :href="route('admin.clients.inscription', $dossier)" :loader="true" loadingText="Ouverture...">Reprendre</x-ui.button>
                                            @endcan
                                        @endif
                                        <x-ui.button variant="outline" size="sm" :href="route('admin.dossiers.show', $dossier)" :loader="true" loadingText="Chargement...">Consulter</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        @if ($dossiers->hasPages())
                            <x-slot name="pagination">
                                {{ $dossiers->links() }}
                            </x-slot>
                        @endif
                    </x-ui.table>
                @endif
            </div>
        </div>
        @endfragment
        @endif
    </div>

    @push('scripts')
        @vite('resources/js/pages/live-search.js')
    @endpush
</x-admin-layout>