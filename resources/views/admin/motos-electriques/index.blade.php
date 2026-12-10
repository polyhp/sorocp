<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Parc des motos électriques</h1>
                <p class="hidden text-xs text-muted-foreground sm:block">
                    Stock disponible pour attribution lors des livraisons et suivi des unités attribuées
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @canany(['exports.pdf', 'documents.imprimer', 'motos_electriques.voir'])
                    <x-ui.button
                        :href="route('admin.exports.motos-electriques', request()->query())"
                        variant="outline"
                        size="sm"
                        target="_blank"
                    >
                        Exporter le parc (PDF)
                    </x-ui.button>
                @endcanany

                @can('motos_electriques.gerer')
                    <x-ui.button
                        type="button"
                        variant="primary"
                        size="sm"
                        x-data
                        @click="$dispatch('open-add-moto-modal')"
                    >
                        + Ajouter une moto électrique
                    </x-ui.button>
                @endcan
            </div>
        </div>
    </x-slot>

    <div
        x-data="{
            addOpen: {{ $errors->hasAny(['marque', 'modele', 'numero_chassis', 'numero_moteur', 'immatriculation']) ? 'true' : 'false' }},
            editOpen: false,
            editAction: '',
            editForm: { marque: 'SPIRO', modele: '', numero_chassis: '', numero_moteur: '', immatriculation: '', statut: 'disponible', notes: '' },
            openEdit(moto) {
                this.editAction = '{{ url('/admin/motos-electriques') }}/' + moto.id;
                this.editForm = {
                    marque: moto.marque || 'SPIRO',
                    modele: moto.modele || '',
                    numero_chassis: moto.numero_chassis || '',
                    numero_moteur: moto.numero_moteur || '',
                    immatriculation: moto.immatriculation || '',
                    statut: moto.statut || 'disponible',
                    notes: moto.notes || '',
                };
                this.editOpen = true;
            }
        }"
        @open-add-moto-modal.window="addOpen = true"
        class="space-y-5"
    >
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

        <x-ui.card padding="p-4 sm:p-5" class="relative overflow-hidden">
            <div data-live-progress class="absolute inset-x-0 top-0 hidden h-0.5 animate-pulse bg-brand" aria-hidden="true"></div>

            <form method="GET" action="{{ route('admin.motos-electriques.index') }}" data-live-form data-live-target="#motos-electriques-results" class="space-y-4">
                <input type="hidden" name="statut" value="{{ $statutFilter }}" data-live-statut>

                <div data-status-chips class="-mx-1 flex snap-x gap-2 overflow-x-auto px-1 pb-1" role="group" aria-label="Filtrer le parc par statut">
                    <a href="{{ route('admin.motos-electriques.index', array_filter(['search' => $search])) }}" data-chip=""
                       class="snap-start whitespace-nowrap rounded-full px-4 py-2 text-xs font-semibold transition {{ $statutFilter === '' ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}">
                        Toutes ({{ array_sum($counts) }})
                    </a>
                    @foreach ($statuts as $st)
                        <a href="{{ route('admin.motos-electriques.index', array_filter(['search' => $search, 'statut' => $st->value])) }}" data-chip="{{ $st->value }}"
                           class="snap-start whitespace-nowrap rounded-full px-4 py-2 text-xs font-semibold transition {{ $statutFilter === $st->value ? 'bg-primary text-white shadow-soft' : 'border border-border bg-surface text-muted-foreground hover:bg-primary-soft hover:text-primary' }}">
                            {{ $st->label() }} ({{ $counts[$st->value] ?? 0 }})
                        </a>
                    @endforeach
                </div>

                <div class="relative">
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        autocomplete="off"
                        placeholder="Rechercher par N° de châssis, N° moteur, immatriculation ou modèle…"
                        class="w-full rounded-xl border-border bg-surface py-3 pl-4 pr-12 text-sm text-foreground focus:border-brand focus:bg-background focus:ring-brand"
                    >
                    @if ($search !== '' || $statutFilter !== '')
                        <a href="{{ route('admin.motos-electriques.index') }}" data-reset class="mt-2 inline-block text-xs font-semibold text-brand hover:underline">
                            Réinitialiser les filtres
                        </a>
                    @endif
                </div>
            </form>
        </x-ui.card>

        @fragment('results')
        <div id="motos-electriques-results" aria-live="polite" class="transition-opacity duration-200">
            <x-ui.table>
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Marque &amp; Modèle</th>
                        <th class="px-5 py-3.5">N° Châssis</th>
                        <th class="px-5 py-3.5">N° Moteur &amp; Plaque</th>
                        <th class="px-5 py-3.5">Statut</th>
                        <th class="px-5 py-3.5">Attribution client</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @forelse ($motos as $moto)
                    <tr class="cv-row hover:bg-surface/70 transition">
                        <td class="px-5 py-4">
                            <p class="font-bold text-foreground">{{ $moto->marque }}</p>
                            <p class="text-xs text-muted-foreground">{{ $moto->modele }}</p>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs font-bold text-primary">
                            {{ $moto->numero_chassis }}
                        </td>
                        <td class="px-5 py-4 text-xs">
                            <p class="font-medium text-foreground">Moteur : {{ $moto->numero_moteur ?: '—' }}</p>
                            <p class="text-muted-foreground">Plaque : {{ $moto->immatriculation ?: 'Non immatriculée' }}</p>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $moto->statut->badgeClasses() }}">
                                {{ $moto->statut->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-xs">
                            @if ($moto->dossier)
                                <a href="{{ route('admin.dossiers.show', $moto->dossier) }}" class="font-bold text-primary hover:underline">
                                    {{ $moto->dossier->numero }}
                                </a>
                                <p class="text-muted-foreground">{{ $moto->dossier->client?->nom_complet ?? '—' }}</p>
                            @else
                                <span class="text-muted-foreground">Libre en stock</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right">
                            @can('motos_electriques.gerer')
                                @if ($moto->statut !== \App\Enums\MotoElectriqueStatut::Attribuee)
                                    <x-ui.button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="openEdit(@js([
                                            'id' => $moto->id,
                                            'marque' => $moto->marque,
                                            'modele' => $moto->modele,
                                            'numero_chassis' => $moto->numero_chassis,
                                            'numero_moteur' => $moto->numero_moteur,
                                            'immatriculation' => $moto->immatriculation,
                                            'statut' => $moto->statut->value,
                                            'notes' => $moto->notes,
                                        ]))"
                                    >
                                        Modifier
                                    </x-ui.button>
                                @else
                                    <span class="text-xs text-muted-foreground">Verrouillée</span>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-muted-foreground">
                            Aucune moto électrique enregistrée pour ces critères.
                        </td>
                    </tr>
                @endforelse

                @if ($motos->hasPages())
                    <x-slot:pagination>
                        {{ $motos->links() }}
                    </x-slot:pagination>
                @endif
            </x-ui.table>
        </div>
        @endfragment

        @can('motos_electriques.gerer')
            <x-ui.dialog model="addOpen" title="Ajouter une moto électrique au stock">
                <form method="POST" action="{{ route('admin.motos-electriques.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input name="marque" label="Marque" value="{{ old('marque', 'SPIRO') }}" required />
                        <x-ui.input name="modele" label="Modèle" value="{{ old('modele', 'SPIRO Commando') }}" required />
                    </div>
                    <x-ui.input name="numero_chassis" label="Numéro de châssis" value="{{ old('numero_chassis') }}" required />
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input name="numero_moteur" label="Numéro de moteur" value="{{ old('numero_moteur') }}" />
                        <x-ui.input name="immatriculation" label="Immatriculation (optionnelle)" value="{{ old('immatriculation') }}" />
                    </div>
                    <x-ui.input name="notes" label="Notes" value="{{ old('notes') }}" />
                    <div class="flex justify-end gap-2 pt-2">
                        <x-ui.button type="button" variant="outline" @click="addOpen = false">Annuler</x-ui.button>
                        <x-ui.button type="submit" loadingText="Enregistrement...">Enregistrer</x-ui.button>
                    </div>
                </form>
            </x-ui.dialog>

            <x-ui.dialog model="editOpen" title="Modifier la moto électrique">
                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-muted-foreground">Marque</label>
                            <input type="text" name="marque" x-model="editForm.marque" required class="w-full rounded-xl border-border text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-muted-foreground">Modèle</label>
                            <input type="text" name="modele" x-model="editForm.modele" required class="w-full rounded-xl border-border text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-muted-foreground">Numéro de châssis</label>
                        <input type="text" name="numero_chassis" x-model="editForm.numero_chassis" required class="w-full rounded-xl border-border text-sm">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-muted-foreground">Numéro de moteur</label>
                            <input type="text" name="numero_moteur" x-model="editForm.numero_moteur" class="w-full rounded-xl border-border text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-muted-foreground">Immatriculation</label>
                            <input type="text" name="immatriculation" x-model="editForm.immatriculation" class="w-full rounded-xl border-border text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-muted-foreground">Statut stock</label>
                        <select name="statut" x-model="editForm.statut" class="w-full rounded-xl border-border text-sm">
                            <option value="disponible">Libre / Disponible</option>
                            <option value="reservee">Réservée</option>
                            <option value="maintenance">En maintenance</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-muted-foreground">Notes</label>
                        <input type="text" name="notes" x-model="editForm.notes" class="w-full rounded-xl border-border text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-ui.button type="button" variant="outline" @click="editOpen = false">Annuler</x-ui.button>
                        <x-ui.button type="submit" loadingText="Mise à jour...">Mettre à jour</x-ui.button>
                    </div>
                </form>
            </x-ui.dialog>
        @endcan
    </div>

    @push('scripts')
        @vite('resources/js/pages/live-search.js')
    @endpush
</x-admin-layout>
