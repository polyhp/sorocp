<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Module LIVRAISON • Motos électriques</h1>
                <p class="text-xs text-muted-foreground">
                    Dossiers prêts pour attribution de moto électrique et livraison ({{ $stockFreeCount }} unités libres en stock)
                </p>
            </div>
            <div class="flex items-center gap-2">
                @can('motos_electriques.voir')
                    <x-ui.button :href="route('admin.motos-electriques.index')" variant="outline" size="sm">
                        Stock motos électriques ({{ $stockFreeCount }})
                    </x-ui.button>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.livraison.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[240px]">
                    <label for="liv_search" class="mb-1 block text-xs font-medium text-muted-foreground">Rechercher</label>
                    <input id="liv_search" type="search" name="search" value="{{ $search }}" placeholder="N° dossier, client, téléphone..." class="w-full rounded-xl border-border bg-surface text-sm">
                </div>
                <x-ui.button type="submit" size="sm">Filtrer</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($dossiers as $dossier)
                <x-ui.card padding="p-4 sm:p-5" class="flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold text-foreground">{{ $dossier->client?->nom_complet ?? 'Client' }}</p>
                                <p class="text-xs font-mono text-primary">{{ $dossier->numero }}</p>
                            </div>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $dossier->statut->badgeClasses() }}">
                                {{ $dossier->statut->shortLabel() }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-border bg-surface p-3 text-xs space-y-1">
                            <p class="text-muted-foreground">Thermique retirée : <strong class="text-foreground">{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</strong></p>
                            @if ($dossier->motoElectrique)
                                <p class="text-primary font-semibold">Électrique livrée : {{ $dossier->motoElectrique->numero_chassis }}</p>
                            @endif
                        </div>
                    </div>

                    @php
                        $attestationDoc = $dossier->activeDocuments->firstWhere('type', \App\Enums\DocumentType::AttestationMiseDisposition);
                        $bordereauLivraisonDoc = $dossier->activeDocuments->firstWhere('type', \App\Enums\DocumentType::BordereauLivraison);
                    @endphp
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-border">
                        @if ($attestationDoc)
                            <x-ui.button :href="route('admin.documents.show', $attestationDoc)" target="_blank" variant="outline" size="sm">
                                Attestation PDF
                            </x-ui.button>
                        @endif
                        @if ($bordereauLivraisonDoc)
                            <x-ui.button :href="route('admin.documents.show', $bordereauLivraisonDoc)" target="_blank" variant="outline" size="sm">
                                Fiche livraison PDF
                            </x-ui.button>
                        @endif
                        <x-ui.button :href="route('admin.livraison.show', $dossier)" variant="primary" size="sm" :loader="true" loadingText="Ouverture...">
                            {{ $dossier->statut === \App\Enums\DossierStatut::RetraitFait ? 'Gérer la livraison →' : 'Voir la livraison →' }}
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                <div class="md:col-span-2">
                    <x-ui.card>
                        <p class="text-sm text-muted-foreground text-center py-8">
                            Aucun dossier prêt pour livraison pour le moment.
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
