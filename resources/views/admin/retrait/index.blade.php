<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Module RETRAIT • Motos Thermique à récupérer</h1>
                <p class="text-xs text-muted-foreground">
                    Dossiers VALIDÉS dont la moto Thermique n'a pas encore été retirée physiquement
                </p>
            </div>
            <x-ui.button :href="route('admin.dossiers.index')" variant="outline" size="sm">
                Liste globale
            </x-ui.button>
        </div>
    </x-slot>

    <div class="space-y-6">
        <x-ui.card padding="p-4 sm:p-5" class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                @foreach ([
                    'valide' => 'En attente de retrait',
                    'retrait_fait' => 'Retraits effectués (Bordereaux)',
                    'tous' => 'Tous',
                ] as $key => $label)
                    <a
                        href="{{ route('admin.retrait.index', array_filter(['statut' => $key, 'search' => $search])) }}"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ ($statutFilter ?? 'valide') === $key ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.retrait.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="statut" value="{{ $statutFilter ?? 'valide' }}">
                <div class="flex-1 min-w-[240px]">
                    <label for="retrait_search" class="mb-1 block text-xs font-medium text-muted-foreground">Rechercher</label>
                    <input id="retrait_search" type="search" name="search" value="{{ $search }}" placeholder="N° dossier, N° contrat, client, plaque ou châssis Thermique..." class="w-full rounded-xl border-border bg-surface text-sm">
                </div>
                <x-ui.button type="submit" size="sm">Filtrer</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($dossiers as $dossier)
                <x-ui.card padding="p-4 sm:p-5" class="flex flex-col justify-between gap-4">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold text-foreground">{{ $dossier->client?->nom_complet ?? 'Client' }}</p>
                                <p class="text-xs font-mono text-primary">
                                    {{ $dossier->numero }}
                                    @if ($dossier->numero_contrat) • {{ $dossier->numero_contrat }} @endif
                                </p>
                            </div>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $dossier->statut->badgeClasses() }}">
                                {{ $dossier->statut->shortLabel() }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-border bg-surface p-3 text-xs space-y-1">
                            <p class="font-semibold text-foreground">{{ $dossier->motoThermiq?->modele ?? 'Thermique' }}</p>
                            <p class="font-mono text-primary">
                                Plaque : <strong>{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</strong>
                                • Châssis : <strong>{{ $dossier->motoThermiq?->numero_chassis ?? '—' }}</strong>
                            </p>
                            <p class="text-muted-foreground">Tél : {{ $dossier->client?->telephone ?? '—' }}</p>
                        </div>
                    </div>

                    @php
                        $bordereauDoc = $dossier->activeDocuments->firstWhere('type', \App\Enums\DocumentType::BordereauRetrait);
                    @endphp
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-border">
                        @if ($bordereauDoc)
                            <x-ui.button :href="route('admin.documents.show', $bordereauDoc)" target="_blank" variant="outline" size="sm">
                                Bordereau PDF
                            </x-ui.button>
                        @endif
                        <x-ui.button :href="route('admin.retrait.show', $dossier)" variant="primary" size="sm" :loader="true" loadingText="Ouverture...">
                            {{ $dossier->statut === \App\Enums\DossierStatut::Valide ? 'Contrôler & Retirer →' : 'Voir le retrait →' }}
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                <div class="md:col-span-2">
                    <x-ui.card>
                        <p class="text-sm text-muted-foreground text-center py-8">
                            Aucune moto Thermique en attente de retrait.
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
