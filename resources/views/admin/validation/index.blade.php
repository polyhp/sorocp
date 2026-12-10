<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Module VALIDATION • Comité d'approbation</h1>
                <p class="text-xs text-muted-foreground">
                    Dossiers soumis et suivants, revue des avis (Accueil + Visite) et génération des contrats PDF
                </p>
            </div>

            <x-ui.button :href="route('admin.dossiers.index')" variant="outline" size="sm">
                Liste globale
            </x-ui.button>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-ui.stat-card
                title="À valider (SOUMIS)"
                :value="(string) $counts['soumis']"
                subtitle="En attente de décision"
            />
            <x-ui.stat-card
                title="Validés"
                :value="(string) $counts['valides']"
                subtitle="Contrats générés prêts pour retrait"
            />
            <x-ui.stat-card
                title="Refusés"
                :value="(string) $counts['refuses']"
                subtitle="Renvoyés à l'Accueil pour correction"
            />
        </div>

        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.validation.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label for="val_search" class="mb-1 block text-xs font-medium text-muted-foreground">Rechercher</label>
                    <input id="val_search" type="search" name="search" value="{{ $search }}" placeholder="N° dossier, nom client, plaque..." class="w-full rounded-xl border-border bg-surface text-sm">
                </div>
                <div>
                    <label for="val_statut" class="mb-1 block text-xs font-medium text-muted-foreground">Statut</label>
                    <select id="val_statut" name="statut" class="rounded-xl border-border bg-surface text-sm">
                        @foreach ($allowedStatuses as $st)
                            <option value="{{ $st->value }}" @selected($statutFilter === $st->value)>{{ $st->shortLabel() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.button type="submit" size="sm">Filtrer</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($dossiers as $dossier)
                @php
                    $visiteAvis = $dossier->avis->where('etape', \App\Enums\DossierEtapeAvis::Visite)->sortByDesc('id')->first();
                @endphp
                <x-ui.card padding="p-4 sm:p-5" class="flex flex-col justify-between gap-4">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold text-foreground">{{ $dossier->client?->nom_complet ?? 'Client' }}</p>
                                <p class="text-xs font-mono text-primary">
                                    {{ $dossier->numero }}
                                    @if ($dossier->numero_contrat)
                                        • Contrat {{ $dossier->numero_contrat }}
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $dossier->statut->badgeClasses() }}">
                                {{ $dossier->statut->shortLabel() }}
                            </span>
                        </div>

                        <div class="rounded-xl bg-surface border border-border p-3 text-xs space-y-1">
                            <p class="text-muted-foreground">
                                Thermique : <strong class="text-foreground">{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</strong>
                                • {{ $dossier->contractType?->libelle ?? '—' }}
                            </p>
                            @if ($visiteAvis)
                                <p class="text-muted-foreground">
                                    Écart GPS visite : <strong class="text-foreground">{{ $visiteAvis->distance_ecart_metres !== null ? $visiteAvis->distance_ecart_metres . ' m' : 'Non mesuré' }}</strong>
                                    @if ($visiteAvis->note) • Note {{ $visiteAvis->note }}/5 @endif
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-end pt-2 border-t border-border">
                        <x-ui.button :href="route('admin.validation.show', $dossier)" variant="primary" size="sm" :loader="true" loadingText="Ouverture...">
                            Examiner &amp; Décider &rarr;
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                <div class="md:col-span-2">
                    <x-ui.card>
                        <p class="text-sm text-muted-foreground text-center py-8">
                            Aucun dossier dans cette file de validation.
                        </p>
                    </x-ui.card>
                </div>
            @endforelse
        </div>

        @if ($dossiers->hasPages())
            <div>{{ $dossiers->links() }}</div>
        @endif
    </div>
</x-admin-layout>
