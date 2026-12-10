<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">
                    Décision Validation • {{ $dossier->numero }}
                </h1>
                <p class="text-xs text-muted-foreground">
                    {{ $dossier->client?->nom_complet ?? 'Client' }} • Statut {{ $dossier->statut->label() }}
                    @if ($dossier->numero_contrat)
                        • Contrat {{ $dossier->numero_contrat }}
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2">
                <x-ui.button :href="route('admin.validation.index')" variant="outline" size="sm">
                    &larr; File Validation
                </x-ui.button>
                <x-ui.button :href="route('admin.dossiers.show', $dossier)" variant="outline" size="sm">
                    Fiche complète
                </x-ui.button>
            </div>
        </div>
    </x-slot>

    @php
        $clientLoc = $dossier->client?->localisation;
        $garantLoc = $dossier->garant?->localisation;
        $mapPoints = [
            'client' => $clientLoc ? [
                'lat' => (float) $clientLoc->latitude,
                'lng' => (float) $clientLoc->longitude,
                'desc' => $clientLoc->point_de_repere,
            ] : null,
            'garant' => $garantLoc ? [
                'lat' => (float) $garantLoc->latitude,
                'lng' => (float) $garantLoc->longitude,
                'desc' => $garantLoc->point_de_repere,
            ] : null,
            'visite' => ($visiteAvis && $visiteAvis->gps_visite_lat && $visiteAvis->gps_visite_lng) ? [
                'lat' => (float) $visiteAvis->gps_visite_lat,
                'lng' => (float) $visiteAvis->gps_visite_lng,
                'desc' => "Visite GPS (±{$visiteAvis->gps_visite_precision_metres} m)",
            ] : null,
        ];
    @endphp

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

        @if (! empty($pvVisitePdf))
            <div class="rounded-2xl border border-emerald-300 bg-emerald-50/70 p-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-emerald-900">PV de visite signé (PDF) disponible (v{{ $pvVisitePdf->version }})</p>
                    <p class="text-xs text-emerald-800">Contient le récapitulatif du checking terrain et les 3 signatures (agent, client, garant).</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button :href="route('admin.documents.show', ['document' => $pvVisitePdf, 'action' => 'print'])" target="_blank" variant="primary" size="sm">
                        Visionner le PV de visite (PDF)
                    </x-ui.button>
                    <x-ui.button :href="route('admin.documents.show', ['document' => $pvVisitePdf, 'action' => 'download'])" variant="outline" size="sm">
                        Télécharger le PV (PDF)
                    </x-ui.button>
                </div>
            </div>
        @endif

        <!-- Carte en lecture seule + indicateur d'écart Vert / Orange / Rouge -->
        <x-ui.card>
            <x-slot:header>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-foreground">Carte de contrôle géographique (lecture seule)</h2>
                        <p class="text-xs text-muted-foreground">
                            Comparaison domicile client, domicile garant et position GPS de l'agent Visite
                        </p>
                    </div>
                    <div class="rounded-full border px-3.5 py-1 text-xs font-bold {{ $ecartIndicator['classes'] }}">
                        {{ $ecartIndicator['label'] }}
                    </div>
                </div>
            </x-slot:header>

            <div class="space-y-4" data-validation-map data-points='@json($mapPoints)'>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <div class="rounded-xl border border-border bg-surface p-3 space-y-1">
                        <p class="font-bold text-primary">● Domicile client</p>
                        <p class="font-medium text-foreground">{{ $clientLoc?->point_de_repere ?? 'Non renseigné' }}</p>
                        <p class="text-muted-foreground">{{ collect([$clientLoc?->quartier, $clientLoc?->commune])->filter()->implode(' • ') }}</p>
                    </div>
                    <div class="rounded-xl border border-border bg-surface p-3 space-y-1">
                        <p class="font-bold text-indigo-700">● Domicile garant</p>
                        <p class="font-medium text-foreground">{{ $garantLoc?->point_de_repere ?? 'Non renseigné' }}</p>
                        <p class="text-muted-foreground">{{ collect([$garantLoc?->quartier, $garantLoc?->commune])->filter()->implode(' • ') }}</p>
                    </div>
                    <div class="rounded-xl border border-border bg-surface p-3 space-y-1">
                        <p class="font-bold text-destructive">● GPS Visite terrain</p>
                        @if ($visiteAvis && $visiteAvis->gps_visite_lat)
                            <p class="font-mono text-foreground">{{ number_format($visiteAvis->gps_visite_lat, 6) }}, {{ number_format($visiteAvis->gps_visite_lng, 6) }}</p>
                            <p class="text-muted-foreground">
                                Écart : {{ $visiteAvis->distance_ecart_metres ?? '—' }} m
                                @if ($visiteAvis->commentaire_ecart) — {{ $visiteAvis->commentaire_ecart }} @endif
                            </p>
                        @else
                            <p class="text-muted-foreground">Coordonnées GPS de visite absentes</p>
                        @endif
                    </div>
                </div>

                <div>
                    <button
                        type="button"
                        data-validation-map-toggle
                        class="inline-flex items-center rounded-full bg-primary px-4 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark transition"
                    >
                        Afficher la carte comparative
                    </button>
                </div>

                <div data-validation-map-wrap class="hidden">
                    <div data-validation-map-canvas class="h-72 w-full rounded-xl border border-border"></div>
                </div>
            </div>
        </x-ui.card>

        <!-- Avis Accueil + Avis Visite (checklist & note) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-base font-bold text-foreground">Avis de l'Accueil</h2>
                </x-slot:header>
                @forelse ($accueilAvis as $avis)
                    <div class="rounded-xl border border-border bg-surface p-3.5 text-xs space-y-1 mb-3">
                        <p class="font-semibold text-foreground">{{ $avis->user?->name ?? 'Agent Accueil' }} • {{ $avis->created_at?->format('d/m/Y H:i') }}</p>
                        <p class="text-sm text-foreground">{{ $avis->contenu }}</p>
                    </div>
                @empty
                    <p class="text-xs text-muted-foreground">Aucun avis Accueil saisi.</p>
                @endforelse
            </x-ui.card>

            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-base font-bold text-foreground">Rapport &amp; Avis de Visite</h2>
                </x-slot:header>
                @if ($visiteAvis)
                    <div class="space-y-3 text-xs">
                        <p class="font-semibold text-foreground">
                            {{ $visiteAvis->user?->name ?? 'Agent Visite' }} • {{ $visiteAvis->created_at?->format('d/m/Y H:i') }}
                            @if ($visiteAvis->note) • Note : <strong>{{ $visiteAvis->note }}/5</strong> @endif
                        </p>
                        <p class="text-sm text-foreground rounded-xl border border-border bg-surface p-3.5">{{ $visiteAvis->contenu }}</p>
                        @if (is_array($visiteAvis->checklist) && $visiteAvis->checklist !== [])
                            <div class="flex flex-wrap gap-2">
                                @foreach ($visiteAvis->checklist as $key => $val)
                                    @if ($val)
                                        <span class="inline-flex rounded-full bg-primary-soft px-2.5 py-0.5 text-[11px] font-semibold text-primary">
                                            ✓ {{ str_replace('_', ' ', $key) }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <p class="text-xs text-muted-foreground">Aucun rapport de visite enregistré.</p>
                @endif
            </x-ui.card>
        </div>

        <!-- Photos (pièces client, garant, moto, carte grise & photos de visite terrain) -->
        <x-ui.card>
            <x-slot:header>
                <h2 class="text-base font-bold text-foreground">Photos du dossier &amp; de la visite ({{ $photoDocs->count() }})</h2>
            </x-slot:header>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($photoDocs as $doc)
                    <a
                        href="{{ route('admin.documents.show', $doc) }}"
                        target="_blank"
                        rel="noopener"
                        class="group rounded-xl border border-border bg-surface overflow-hidden block"
                    >
                        <img
                            src="{{ route('admin.documents.show', ['document' => $doc, 'vue' => 'miniature'], false) }}"
                            alt="{{ $doc->type->label() }}"
                            loading="lazy"
                            class="h-32 w-full object-cover group-hover:scale-105 transition-transform"
                        >
                        <p class="p-2 text-[11px] font-semibold text-foreground truncate">{{ $doc->type->label() }}</p>
                    </a>
                @endforeach
            </div>
        </x-ui.card>

        <!-- Actions VALIDER ou REFUSER -->
        @if ($dossier->statut === \App\Enums\DossierStatut::Soumis)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <x-ui.card>
                    <x-slot:header>
                        <h2 class="text-base font-bold text-primary">Valider le dossier</h2>
                    </x-slot:header>
                    <form method="POST" action="{{ route('admin.dossiers.valider', $dossier) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="version" value="{{ $dossier->version }}">
                        <input type="hidden" name="redirect_to" value="validation">
                        <div>
                            <label for="valider_avis" class="mb-1 block text-xs font-semibold text-muted-foreground">Avis de validation (optionnel)</label>
                            <textarea id="valider_avis" name="avis" rows="3" placeholder="Dossier complet et conforme..." class="w-full rounded-xl border-border bg-surface text-sm"></textarea>
                        </div>
                        <x-ui.button type="submit" variant="primary" size="md">
                            Valider et transmettre au Retrait
                        </x-ui.button>
                    </form>
                </x-ui.card>

                <x-ui.card>
                    <x-slot:header>
                        <h2 class="text-base font-bold text-destructive">Refuser &amp; Renvoyer en correction</h2>
                    </x-slot:header>
                    <form method="POST" action="{{ route('admin.dossiers.refuser', $dossier) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="refus_motif" class="mb-1 block text-xs font-semibold text-muted-foreground">Motif du refus (obligatoire, min. 5 caractères) *</label>
                            <textarea id="refus_motif" name="motif_refus" rows="3" required minlength="5" placeholder="Expliquez la correction attendue par l'Accueil..." class="w-full rounded-xl border-border bg-surface text-sm"></textarea>
                        </div>
                        <x-ui.button type="submit" variant="destructive" size="md">
                            Refuser &amp; Notifier l'Accueil
                        </x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endif
    </div>

    @push('scripts')
        @vite(['resources/js/pages/validation-map.js'])
    @endpush
</x-admin-layout>
