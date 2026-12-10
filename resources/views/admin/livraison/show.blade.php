<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Livraison Moto Électrique • {{ $dossier->numero }}</h1>
                <p class="text-xs text-muted-foreground">
                    {{ $dossier->client?->nom_complet ?? 'Client' }} • Statut {{ $dossier->statut->label() }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button :href="route('admin.livraison.index')" variant="outline" size="sm">&larr; Liste Livraison</x-ui.button>
                <x-ui.button :href="route('admin.dossiers.show', $dossier)" variant="outline" size="sm">Fiche complète</x-ui.button>
            </div>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-primary/20 bg-primary-soft px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-destructive/30 bg-destructive/10 px-4 py-3 text-xs font-medium text-destructive space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($attestationDoc || $bordereauLivraisonDoc)
            <div class="rounded-2xl border border-primary/30 bg-primary-soft/50 p-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-primary">Documents contractuels de livraison générés</p>
                    <p class="text-xs text-muted-foreground">
                        Moto électrique attribuée : <strong>{{ $dossier->motoElectrique?->numero_chassis ?? '—' }}</strong>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($attestationDoc)
                        <x-ui.button :href="route('admin.documents.show', $attestationDoc)" target="_blank" variant="primary" size="sm">
                            Attestation de mise à disposition PDF
                        </x-ui.button>
                    @endif
                    @if ($bordereauLivraisonDoc)
                        <x-ui.button :href="route('admin.documents.show', $bordereauLivraisonDoc)" target="_blank" variant="outline" size="sm">
                            Bordereau de livraison PDF
                        </x-ui.button>
                    @endif
                </div>
            </div>
        @endif

        @if ($dossier->statut === \App\Enums\DossierStatut::RetraitFait)
            <!-- Recherche rapide dans le stock libre (filtres modèle, plaque, châssis + pagination) -->
            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-base font-bold text-foreground">1. Recherche rapide dans le stock (LIBRE)</h2>
                </x-slot:header>

                <form method="GET" action="{{ route('admin.livraison.show', $dossier) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-4">
                    <input type="text" name="modele" value="{{ $modeleFilter }}" placeholder="Modèle (ex: Spiro...)" class="rounded-xl border-border bg-surface text-sm">
                    <input type="text" name="immatriculation" value="{{ $plaqueFilter }}" placeholder="Plaque..." class="rounded-xl border-border bg-surface text-sm">
                    <input type="text" name="numero_chassis" value="{{ $chassisFilter }}" placeholder="N° châssis..." class="rounded-xl border-border bg-surface text-sm">
                    <div class="flex items-center gap-2">
                        <x-ui.button type="submit" size="sm" class="w-full">Rechercher</x-ui.button>
                        <a href="{{ route('admin.livraison.show', $dossier) }}" class="text-xs font-semibold text-primary hover:underline">Reset</a>
                    </div>
                </form>

                <div class="overflow-x-auto rounded-xl border border-border">
                    <table class="min-w-full text-xs text-left">
                        <thead class="bg-surface text-muted-foreground border-b border-border">
                            <tr>
                                <th class="px-3 py-2.5">Sélection</th>
                                <th class="px-3 py-2.5">Marque / Modèle</th>
                                <th class="px-3 py-2.5">N° Châssis</th>
                                <th class="px-3 py-2.5">Plaque</th>
                                <th class="px-3 py-2.5">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($availableMotos as $moto)
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <form method="POST" action="{{ route('admin.livraison.reserver', $dossier) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="moto_electrique_id" value="{{ $moto->id }}">
                                            <button type="submit" class="rounded-full border border-primary/40 px-2.5 py-1 text-[11px] font-semibold text-primary hover:bg-primary-soft transition">
                                                {{ $moto->statut === \App\Enums\MotoElectriqueStatut::Reservee ? 'Réservée ✓' : 'Réserver' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-3 py-2.5 font-semibold text-foreground">{{ $moto->marque }} {{ $moto->modele }}</td>
                                    <td class="px-3 py-2.5 font-mono font-bold text-primary">{{ $moto->numero_chassis }}</td>
                                    <td class="px-3 py-2.5 font-mono">{{ $moto->immatriculation ?? 'En cours' }}</td>
                                    <td class="px-3 py-2.5">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $moto->statut->badgeClasses() }}">
                                            {{ $moto->statut->label() }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">Aucune moto libre correspondant à ces critères.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($availableMotos->hasPages())
                    <div class="mt-3">{{ $availableMotos->links() }}</div>
                @endif
            </x-ui.card>

            <!-- Vérification documents + attribution finale + droit taxi + signature + 2 PDF -->
            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-base font-bold text-foreground">2. Contrôle des documents &amp; Validation de livraison</h2>
                </x-slot:header>

                <form method="POST" action="{{ route('admin.livraison.valider', $dossier) }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <!-- Vérification des documents inscrits et générés avec case "vérifié" -->
                    <div class="space-y-2">
                        <p class="text-xs font-bold text-foreground">Documents du dossier (cochez chaque pièce vérifiée) *</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach ($dossier->activeDocuments as $doc)
                                <label class="flex items-center justify-between gap-2 rounded-xl border border-border bg-surface px-3 py-2 text-xs cursor-pointer">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="verified_documents[]" value="{{ $doc->id }}" checked class="rounded border-border text-primary">
                                        <span class="font-semibold text-foreground">{{ $doc->type->label() }}</span>
                                    </span>
                                    <a href="{{ route('admin.documents.show', $doc) }}" target="_blank" class="text-primary font-semibold hover:underline">Voir</a>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="liv_moto_id" class="mb-1 block text-xs font-semibold text-muted-foreground">Moto électrique à attribuer *</label>
                            <select id="liv_moto_id" name="moto_electrique_id" required class="w-full rounded-xl border-border bg-surface text-sm">
                                <option value="">Sélectionnez une moto libre ou réservée...</option>
                                @foreach ($availableMotos as $moto)
                                    <option value="{{ $moto->id }}" @selected($moto->statut === \App\Enums\MotoElectriqueStatut::Reservee && $moto->dossier_id === $dossier->id)>
                                        {{ $moto->marque }} {{ $moto->modele }} — {{ $moto->numero_chassis }} ({{ $moto->statut->label() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <x-ui.mobile-photo-input
                            id="liv_droit_taxi"
                            name="droit_taxi_electrique"
                            label="Photo du droit taxi de la moto électrique *"
                            :required="true"
                        />
                    </div>

                    <div>
                        <label for="liv_avis" class="mb-1 block text-xs font-semibold text-muted-foreground">Avis de livraison</label>
                        <textarea id="liv_avis" name="avis" rows="3" placeholder="Batterie chargée, équipements remis, explications effectuées..." class="w-full rounded-xl border-border bg-surface text-sm"></textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-ui.signature-pad
                            name="signature_agent"
                            label="Signature de l'agent de livraison (optionnelle)"
                        />
                        <x-ui.signature-pad
                            name="signature_client"
                            label="Signature du client (optionnelle)"
                        />
                    </div>

                    <div class="flex justify-end pt-3 border-t border-border">
                        <x-ui.button type="submit" variant="primary" size="md">
                            Attribuer la moto, livrer &amp; générer Attestation + Bordereau PDF
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </div>

    @push('scripts')
        @vite(['resources/js/components/signature-pad.js'])
    @endpush
</x-admin-layout>
