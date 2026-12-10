<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Affectation des visites</h1>
                <p class="text-xs text-muted-foreground">
                    Seuls les dossiers Brouillon peuvent être affectés à un agent Visite.
                </p>
            </div>
            <x-ui.button :href="route('admin.visites.index')" variant="outline" size="sm">
                File des visites
            </x-ui.button>
        </div>
    </x-slot>

    <div class="space-y-5">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-primary/20 bg-primary-soft px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-destructive/30 bg-destructive/10 px-4 py-3 text-xs font-medium text-destructive">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($visiteurs->isNotEmpty() && $dossiers->count() > 0)
            <form id="bulk-visite-assignment" method="POST" action="{{ route('admin.visites.affecter-multiple') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-primary/20 bg-primary-soft/40 p-4">
                @csrf
                <div class="min-w-56 flex-1">
                    <label for="visiteur-multiple" class="mb-1 block text-xs font-medium text-muted-foreground">
                        Agent Visite pour les dossiers sélectionnés
                    </label>
                    <select id="visiteur-multiple" name="visiteur_id" required class="w-full rounded-xl border-border bg-background text-sm">
                        <option value="">Choisir un agent</option>
                        @foreach ($visiteurs as $visiteur)
                            <option value="{{ $visiteur->id }}" @selected((string) old('visiteur_id') === (string) $visiteur->id)>
                                {{ $visiteur->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="inline-flex min-h-10 items-center rounded-full bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark transition">
                    Affecter les dossiers sélectionnés
                </button>
                <p class="w-full text-xs text-muted-foreground">
                    Cochez un ou plusieurs dossiers dans la liste ci-dessous. Maximum : 100 dossiers par affectation.
                </p>
            </form>
        @endif

        <div class="space-y-3">
            @forelse ($dossiers as $dossier)
                <x-ui.card padding="p-4 sm:p-5" class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div class="flex items-start gap-3">
                        @if ($visiteurs->isNotEmpty())
                            <input
                                id="dossier-visite-{{ $dossier->id }}"
                                type="checkbox"
                                name="dossier_ids[]"
                                value="{{ $dossier->id }}"
                                form="bulk-visite-assignment"
                                @checked(in_array($dossier->id, (array) old('dossier_ids', [])))
                                aria-label="Sélectionner le dossier {{ $dossier->numero }}"
                                class="mt-1 rounded border-border text-primary"
                            >
                        @endif
                        <div class="space-y-1">
                            <p class="text-sm font-bold text-foreground">
                                {{ $dossier->client?->nom_complet ?: 'Client à compléter' }}
                            </p>
                            <p class="text-xs font-mono font-semibold text-primary">{{ $dossier->numero }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ $dossier->statut->shortLabel() }}
                                @if ($dossier->motoThermiq?->immatriculation)
                                    • {{ $dossier->motoThermiq->immatriculation }}
                                @endif
                                • Agent actuel : {{ $dossier->visiteAgent?->name ?? 'Non affecté' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        @if ($visiteurs->isNotEmpty())
                            <form method="POST" action="{{ route('admin.visites.affecter', $dossier) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <div>
                                    <label for="visiteur-{{ $dossier->id }}" class="mb-1 block text-xs font-medium text-muted-foreground">
                                        Agent visiteur
                                    </label>
                                    <select id="visiteur-{{ $dossier->id }}" name="visiteur_id" required class="min-w-56 rounded-xl border-border bg-surface text-sm">
                                        <option value="">Choisir un agent</option>
                                        @foreach ($visiteurs as $visiteur)
                                            <option value="{{ $visiteur->id }}" @selected($dossier->visite_agent_id === $visiteur->id)>
                                                {{ $visiteur->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <x-ui.button type="submit" size="sm">
                                    {{ $dossier->visite_agent_id ? 'Réassigner' : 'Affecter' }}
                                </x-ui.button>
                            </form>
                        @else
                            <p class="text-xs font-medium text-amber-800">Aucun agent Visite actif n'est disponible.</p>
                        @endif

                        @if ($dossier->visite_agent_id !== null)
                            <form method="POST" action="{{ route('admin.visites.desaffecter', $dossier) }}">
                                @csrf
                                <x-ui.button type="submit" variant="outline" size="sm" class="text-destructive border-destructive/30 hover:bg-destructive/10">
                                    Désassigner
                                </x-ui.button>
                            </form>
                        @endif
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card>
                    <p class="py-6 text-center text-sm text-muted-foreground">
                        Aucun dossier Brouillon à affecter.
                    </p>
                </x-ui.card>
            @endforelse
        </div>

        @if ($dossiers->hasPages())
            <div>{{ $dossiers->links() }}</div>
        @endif
    </div>
</x-admin-layout>
