<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Exports PDF &amp; Excel • Pilotage</h1>
                <p class="text-xs text-muted-foreground">
                    Génération immédiate selon filtres combinables et téléchargement dès disponibilité
                </p>
            </div>
            <x-ui.button :href="route('dashboard')" variant="outline" size="sm">Tableau de bord</x-ui.button>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-primary/20 bg-primary-soft px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-xl border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm font-medium text-destructive">
                {{ session('error') }}
            </div>
        @endif

        <!-- Filtres favoris enregistrés -->
        <x-ui.card>
            <x-slot:header>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-foreground">Filtres favoris enregistrés</h2>
                    <span class="text-xs text-muted-foreground">{{ $savedFilters->count() }} favori(s)</span>
                </div>
            </x-slot:header>

            @if ($savedFilters->isNotEmpty())
                <div class="flex flex-wrap gap-2 mb-4">
                    @foreach ($savedFilters as $fav)
                        <div class="inline-flex items-center gap-2 rounded-full border border-border bg-surface px-3 py-1 text-xs">
                            <a href="{{ route('admin.exports.index', $fav->filters ?? []) }}" class="font-semibold text-primary hover:underline">
                                ★ {{ $fav->name }}
                            </a>
                            <form method="POST" action="{{ route('admin.filtres-favoris.destroy', $fav) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-muted-foreground hover:text-destructive" title="Supprimer ce favori">&times;</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.filtres-favoris.store') }}" class="flex flex-wrap items-end gap-3 pt-3 border-t border-border">
                @csrf
                <input type="hidden" name="scope" value="exports">
                @foreach ($currentFilters as $fk => $fv)
                    @if ($fv !== null && $fv !== '')
                        <input type="hidden" name="filters[{{ $fk }}]" value="{{ $fv }}">
                    @endif
                @endforeach
                <div class="flex-1 min-w-[200px]">
                    <label for="fav_name" class="mb-1 block text-xs font-medium text-muted-foreground">Nom du filtre favori (à partir de la sélection courante)</label>
                    <input id="fav_name" type="text" name="name" required placeholder="Ex: Soumis Cotonou ce mois" class="w-full rounded-xl border-border bg-surface text-sm">
                </div>
                <x-ui.button type="submit" variant="outline" size="sm">Enregistrer en favori</x-ui.button>
            </form>
        </x-ui.card>

        <!-- Formulaire d'export multi-critères (PDF & Excel XLSX) -->
        <x-ui.card>
            <x-slot:header>
                <h2 class="text-base font-bold text-foreground">Générer un export PDF ou Excel (.xlsx)</h2>
            </x-slot:header>

            <form method="POST" action="{{ route('admin.exports.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="exp_domain" class="mb-1 block text-xs font-semibold text-muted-foreground">Données à exporter *</label>
                        <select id="exp_domain" name="domain" class="w-full rounded-xl border-border bg-surface text-sm">
                            @foreach ($domains as $key => $label)
                                <option value="{{ $key }}" @selected(($currentFilters['domain'] ?? 'dossiers') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="exp_format" class="mb-1 block text-xs font-semibold text-muted-foreground">Format *</label>
                        <select id="exp_format" name="format" class="w-full rounded-xl border-border bg-surface text-sm">
                            <option value="pdf" @selected(($currentFilters['format'] ?? 'pdf') === 'pdf')>PDF (En-tête &amp; pied SOROC-P)</option>
                            <option value="xlsx" @selected(($currentFilters['format'] ?? 'pdf') === 'xlsx')>Excel (.xlsx)</option>
                        </select>
                    </div>

                    <div>
                        <label for="exp_statut" class="mb-1 block text-xs font-semibold text-muted-foreground">Statut</label>
                        <select id="exp_statut" name="statut" class="w-full rounded-xl border-border bg-surface text-sm">
                            <option value="">Tous les statuts</option>
                            @foreach ($statuts as $st)
                                <option value="{{ $st->value }}" @selected(($currentFilters['statut'] ?? '') === $st->value)>{{ $st->shortLabel() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="exp_agent" class="mb-1 block text-xs font-semibold text-muted-foreground">Agent</label>
                        <select id="exp_agent" name="agent_id" class="w-full rounded-xl border-border bg-surface text-sm">
                            <option value="">Tous les agents</option>
                            @foreach ($agents as $ag)
                                <option value="{{ $ag->id }}" @selected((string) ($currentFilters['agent_id'] ?? '') === (string) $ag->id)>{{ $ag->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="exp_modele" class="mb-1 block text-xs font-semibold text-muted-foreground">Modèle moto</label>
                        <input id="exp_modele" type="text" name="modele" value="{{ $currentFilters['modele'] ?? '' }}" placeholder="Ex: Thermique, Spiro..." class="w-full rounded-xl border-border bg-surface text-sm">
                    </div>

                    <div>
                        <label for="exp_commune" class="mb-1 block text-xs font-semibold text-muted-foreground">Commune</label>
                        <input id="exp_commune" type="text" name="commune" value="{{ $currentFilters['commune'] ?? '' }}" placeholder="Ex: Cotonou..." class="w-full rounded-xl border-border bg-surface text-sm">
                    </div>

                    <div>
                        <label for="exp_debut" class="mb-1 block text-xs font-semibold text-muted-foreground">Date début</label>
                        <input id="exp_debut" type="date" name="date_debut" value="{{ $currentFilters['date_debut'] ?? '' }}" class="w-full rounded-xl border-border bg-surface text-sm">
                    </div>

                    <div>
                        <label for="exp_fin" class="mb-1 block text-xs font-semibold text-muted-foreground">Date fin</label>
                        <input id="exp_fin" type="date" name="date_fin" value="{{ $currentFilters['date_fin'] ?? '' }}" class="w-full rounded-xl border-border bg-surface text-sm">
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <x-ui.button type="submit" variant="primary" size="md">
                        Générer l’export
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <!-- Historique des exports générés -->
        <x-ui.card>
            <x-slot:header>
                <h2 class="text-base font-bold text-foreground">Fichiers générés ({{ $exports->count() }})</h2>
            </x-slot:header>

            <div class="overflow-x-auto rounded-xl border border-border">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-surface text-muted-foreground border-b border-border">
                        <tr>
                            <th class="px-3 py-2.5">Domaine</th>
                            <th class="px-3 py-2.5">Format</th>
                            <th class="px-3 py-2.5">Statut</th>
                            <th class="px-3 py-2.5">Lignes</th>
                            <th class="px-3 py-2.5">Date</th>
                            <th class="px-3 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($exports as $export)
                            <tr>
                                <td class="px-3 py-2.5 font-semibold text-foreground">{{ $domains[$export->domain] ?? $export->domain }}</td>
                                <td class="px-3 py-2.5 uppercase font-mono">{{ $export->format }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $export->status === 'ready' ? 'bg-primary-soft text-primary' : ($export->status === 'failed' ? 'bg-destructive/10 text-destructive' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $export->status === 'ready' ? 'Prêt' : ($export->status === 'failed' ? 'Échec' : 'En cours...') }}
                                    </span>
                                    @if ($export->status === 'failed' && $export->error_message)
                                        <p class="mt-1 text-[11px] text-destructive">{{ $export->error_message }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">{{ $export->row_count }}</td>
                                <td class="px-3 py-2.5 text-muted-foreground">{{ $export->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-2.5 text-right">
                                    @if ($export->status === 'ready')
                                        <a href="{{ route('admin.exports.download', $export) }}" class="inline-flex items-center rounded-full bg-primary px-3 py-1 text-[11px] font-semibold text-white hover:bg-primary-dark transition">
                                            Télécharger
                                        </a>
                                    @else
                                        <span class="text-muted-foreground">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-muted-foreground">Aucun export généré pour le moment.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-admin-layout>
