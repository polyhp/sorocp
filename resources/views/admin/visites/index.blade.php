<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Module VISITE • Terrain &amp; Domiciles</h1>
                <p class="text-xs text-muted-foreground">
                    Dossiers BROUILLON à visiter à domicile (compatible hors ligne IndexedDB)
                </p>
            </div>

            <x-ui.button :href="route('admin.dossiers.index')" variant="outline" size="sm">
                Liste globale des dossiers
            </x-ui.button>
        </div>
    </x-slot>

    @php
        $sortUrl = function (string $col) use ($sort, $direction): string {
            $nextDir = ($sort === $col && $direction === 'asc') ? 'desc' : 'asc';
            return route('admin.visites.index', array_merge(request()->query(), [
                'sort' => $col,
                'direction' => $nextDir,
                'cursor' => null,
            ]));
        };
    @endphp

    <div class="space-y-6" data-visite-dashboard>
        <!-- Indicateur réseau & file de synchronisation hors ligne -->
        <div data-visite-sync-banner class="rounded-2xl border border-border bg-background p-4 shadow-soft flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span data-sync-dot class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                <div>
                    <p data-sync-status-text class="text-xs font-bold text-foreground">En ligne • Prêt pour les visites terrain</p>
                    <p data-sync-queue-text class="text-[11px] text-muted-foreground">0 fiche en attente de synchronisation hors ligne</p>
                </div>
            </div>
            <button
                type="button"
                data-sync-trigger
                class="hidden rounded-full bg-primary px-4 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark transition"
            >
                Synchroniser maintenant
            </button>
        </div>

        <!-- Compteurs Visite -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-ui.stat-card
                title="À visiter (BROUILLON)"
                :value="(string) $counts['a_visiter']"
                subtitle="Dossiers en attente de visite"
            />
            <x-ui.stat-card
                title="Visites aujourd'hui"
                :value="(string) $counts['visites_aujourdhui']"
                subtitle="Comptes rendus enregistrés"
            />
            <x-ui.stat-card
                title="Soumis ce mois"
                :value="(string) $counts['soumis_ce_mois']"
                subtitle="Transmis à la Validation"
            />
            <x-ui.stat-card
                title="Seuil d'écart GPS"
                :value="$counts['seuil_ecart_metres'].' m'"
                subtitle="Commentaire obligatoire au-delà"
            />
        </div>

        <!-- Onglets Brouillon / Soumis -->
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.visites.index', array_filter(['search' => $search ?: null, 'commune' => $communeFilter ?: null])) }}"
                class="rounded-full px-4 py-1.5 text-xs font-semibold transition {{ ($statutFilter ?? 'brouillon') === 'brouillon' ? 'bg-primary text-white shadow-soft' : 'border border-border bg-background text-muted-foreground hover:text-foreground' }}"
            >
                À visiter (Brouillon) • {{ $counts['a_visiter'] }}
            </a>
            <a
                href="{{ route('admin.visites.index', array_filter(['statut' => 'soumis', 'search' => $search ?: null, 'commune' => $communeFilter ?: null])) }}"
                class="rounded-full px-4 py-1.5 text-xs font-semibold transition {{ ($statutFilter ?? 'brouillon') === 'soumis' ? 'bg-primary text-white shadow-soft' : 'border border-border bg-background text-muted-foreground hover:text-foreground' }}"
            >
                Visites soumises (PV PDF)
            </a>
        </div>

        <!-- Recherche, filtre commune et tri -->
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.visites.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="statut" value="{{ $statutFilter ?? 'brouillon' }}">
                <div class="sm:col-span-2">
                    <label for="visite_search" class="mb-1 block text-xs font-medium text-muted-foreground">Rechercher</label>
                    <input
                        id="visite_search"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="N° dossier, nom client, téléphone, plaque, quartier..."
                        class="w-full rounded-xl border-border bg-surface text-sm"
                    >
                </div>
                <div>
                    <label for="visite_commune" class="mb-1 block text-xs font-medium text-muted-foreground">Commune</label>
                    <input
                        id="visite_commune"
                        type="text"
                        name="commune"
                        value="{{ $communeFilter }}"
                        placeholder="Ex: Cotonou, Calavi..."
                        class="w-full rounded-xl border-border bg-surface text-sm"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" size="sm" class="w-full">Filtrer</x-ui.button>
                    @if ($search !== '' || $communeFilter !== '')
                        <a href="{{ route('admin.visites.index') }}" class="text-xs font-semibold text-primary hover:underline whitespace-nowrap">Réinitialiser</a>
                    @endif
                </div>
            </form>

            <div class="mt-3 pt-3 border-t border-border flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                <span class="font-semibold">Trier par :</span>
                <a href="{{ $sortUrl('created_at') }}" class="hover:text-primary {{ $sort === 'created_at' ? 'font-bold text-primary' : '' }}">
                    Date {{ $sort === 'created_at' ? ($direction === 'asc' ? '↑' : '↓') : '' }}
                </a>
                <a href="{{ $sortUrl('numero') }}" class="hover:text-primary {{ $sort === 'numero' ? 'font-bold text-primary' : '' }}">
                    N° dossier {{ $sort === 'numero' ? ($direction === 'asc' ? '↑' : '↓') : '' }}
                </a>
                <a href="{{ $sortUrl('commune') }}" class="hover:text-primary {{ $sort === 'commune' ? 'font-bold text-primary' : '' }}">
                    Commune {{ $sort === 'commune' ? ($direction === 'asc' ? '↑' : '↓') : '' }}
                </a>
            </div>
        </x-ui.card>

        <!-- Liste des dossiers BROUILLON à visiter -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($dossiers as $dossier)
                @php
                    $loc = $dossier->client?->localisation;
                @endphp
                <x-ui.card padding="p-4 sm:p-5" class="flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-admin.profile-photo :dossier="$dossier" size="md" :enlargeable="false" />
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-foreground truncate">
                                        {{ $dossier->client?->nom_complet ?? 'Client non renseigné' }}
                                    </p>
                                    <p class="text-xs font-mono font-semibold text-primary">
                                        {{ $dossier->numero }} • v{{ $dossier->version }}
                                    </p>
                                </div>
                            </div>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $dossier->statut->badgeClasses() }}">
                                {{ $dossier->statut->shortLabel() }}
                            </span>
                        </div>

                        <div class="rounded-xl bg-surface border border-border p-3 text-xs space-y-1">
                            <p class="font-semibold text-foreground">
                                {{ collect([$loc?->quartier, $loc?->commune])->filter()->implode(' • ') ?: ($dossier->client?->adresse ?? 'Localisation non renseignée') }}
                            </p>
                            @if ($loc?->point_de_repere)
                                <p class="text-muted-foreground">Repère : {{ $loc->point_de_repere }}</p>
                            @endif
                            <p class="text-muted-foreground">
                                Tél : {{ $dossier->client?->telephone ?? '—' }}
                                @if ($dossier->motoThermiq?->immatriculation)
                                    • Thermique {{ $dossier->motoThermiq->immatriculation }}
                                @endif
                            </p>
                        </div>
                    </div>

                    @php
                        $pvDoc = $dossier->activeDocuments->firstWhere('type', \App\Enums\DocumentType::DocumentVisiteSigne);
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($loc)
                                <a href="{{ $loc->googleMapsUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-full border border-border bg-surface px-3 py-1 text-xs font-semibold text-primary hover:bg-primary-soft transition">
                                    Itinéraire
                                </a>
                            @endif
                            @if ($pvDoc)
                                <a href="{{ route('admin.documents.show', ['document' => $pvDoc, 'action' => 'print']) }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-full border border-primary/30 bg-primary-soft px-3 py-1 text-xs font-semibold text-primary hover:bg-primary/15 transition">
                                    Visionner PV
                                </a>
                                <a href="{{ route('admin.documents.show', ['document' => $pvDoc, 'action' => 'download']) }}" class="inline-flex items-center rounded-full border border-border bg-surface px-3 py-1 text-xs font-semibold text-foreground hover:bg-primary-soft transition">
                                    Télécharger PV
                                </a>
                            @endif
                        </div>

                        <x-ui.button :href="route('admin.visites.show', $dossier)" :variant="$dossier->statut === \App\Enums\DossierStatut::Brouillon ? 'primary' : 'outline'" size="sm" :loader="true" loadingText="Ouverture...">
                            {{ $dossier->statut === \App\Enums\DossierStatut::Brouillon ? 'Démarrer la visite →' : 'Voir la fiche / PV' }}
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                <div class="md:col-span-2">
                    <x-ui.card>
                        <p class="text-sm text-muted-foreground text-center py-8">
                            Aucun dossier BROUILLON en attente de visite selon vos filtres.
                        </p>
                    </x-ui.card>
                </div>
            @endforelse
        </div>

        @if ($dossiers->hasPages())
            <div>{{ $dossiers->links() }}</div>
        @endif
    </div>

    @push('scripts')
        @vite(['resources/js/pages/visite-offline.js'])
    @endpush
</x-admin-layout>
