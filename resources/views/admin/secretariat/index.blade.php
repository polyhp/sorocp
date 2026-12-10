<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Module SECRÉTARIAT • Lecture seule &amp; Impression</h1>
                <p class="text-xs text-muted-foreground">
                    Recherche d'un client, consultation de toutes ses pièces et fusion PDF du dossier complet
                </p>
            </div>
            <x-ui.badge variant="soft">Accès Lecture seule</x-ui.badge>
        </div>
    </x-slot>

    <div class="space-y-6">
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.secretariat.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[240px]">
                    <label for="sec_search" class="mb-1 block text-xs font-medium text-muted-foreground">Rechercher un client ou dossier</label>
                    <input id="sec_search" type="search" name="search" value="{{ $search }}" placeholder="Nom, prénom, téléphone, CIP, plaque ou N° dossier..." class="w-full rounded-xl border-border bg-surface text-sm">
                </div>
                <x-ui.button type="submit" size="sm">Rechercher</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($dossiers as $dossier)
                <x-ui.card padding="p-4 sm:p-5" class="flex flex-col justify-between gap-4">
                    <div class="space-y-2">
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
                        <p class="text-xs text-muted-foreground">
                            Tél : {{ $dossier->client?->telephone ?? '—' }} • {{ $dossier->activeDocuments->count() }} pièce(s) au dossier
                        </p>
                    </div>

                    <div class="flex justify-end pt-2 border-t border-border">
                        <x-ui.button :href="route('admin.secretariat.show', $dossier)" variant="primary" size="sm" :loader="true" loadingText="Ouverture...">
                            Consulter &amp; Imprimer &rarr;
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                <div class="md:col-span-2">
                    <x-ui.card>
                        <p class="text-sm text-muted-foreground text-center py-8">Aucun dossier trouvé.</p>
                    </x-ui.card>
                </div>
            @endforelse
        </div>

        @if ($dossiers->hasPages())
            <div>{{ $dossiers->links() }}</div>
        @endif
    </div>
</x-admin-layout>
