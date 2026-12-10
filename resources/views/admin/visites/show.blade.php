<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">
                    Fiche de visite • {{ $dossier->numero }}
                </h1>
                <p class="text-xs text-muted-foreground">
                    {{ $dossier->client?->nom_complet ?? 'Client' }} • Version dossier v{{ $dossier->version }} • Statut {{ $dossier->statut->shortLabel() }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <x-ui.button :href="route('admin.visites.index')" variant="outline" size="sm">
                    &larr; File Visite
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
    @endphp

    <div
        class="max-w-5xl mx-auto space-y-6"
        data-visite-sheet
        data-dossier-id="{{ $dossier->id }}"
        data-dossier-numero="{{ $dossier->numero }}"
        data-dossier-version="{{ $dossier->version }}"
        data-sync-url="{{ route('admin.api.visites.sync', $dossier, false) }}"
        data-client-lat="{{ $clientLoc?->latitude ?? '' }}"
        data-client-lng="{{ $clientLoc?->longitude ?? '' }}"
        data-max-distance="{{ $maxDistanceMeters }}"
    >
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
            <div class="rounded-2xl border border-primary/30 bg-primary-soft/50 p-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-primary">PV de visite signé (PDF) généré (v{{ $pvVisitePdf->version }})</p>
                    <p class="text-[11px] font-mono text-muted-foreground">SHA-256 : {{ $pvVisitePdf->sha256 }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button :href="route('admin.documents.show', ['document' => $pvVisitePdf, 'action' => 'print'])" target="_blank" variant="primary" size="sm">
                        Visionner le PV (PDF)
                    </x-ui.button>
                    <x-ui.button :href="route('admin.documents.show', ['document' => $pvVisitePdf, 'action' => 'download'])" variant="outline" size="sm">
                        Télécharger le PV (PDF)
                    </x-ui.button>
                </div>
            </div>
        @endif

        <!-- Indicateur de synchronisation & mode hors ligne -->
        <div data-visite-sync-banner class="rounded-2xl border border-border bg-background p-4 shadow-soft flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span data-sync-dot class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                <div>
                    <p data-sync-status-text class="text-xs font-bold text-foreground">En ligne • Sauvegarde locale IndexedDB activée</p>
                    <p data-sync-queue-text class="text-[11px] text-muted-foreground">Aucune modification hors ligne en attente</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    data-sync-trigger
                    class="hidden rounded-full bg-primary px-4 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark transition"
                >
                    Synchroniser maintenant
                </button>
            </div>
        </div>

        <!-- Correction éventuelle de la localisation (journalisée avant / après) -->
        @if ($dossier->statut === \App\Enums\DossierStatut::Brouillon)
            <x-ui.card>
                <details>
                    <summary class="cursor-pointer text-sm font-bold text-foreground hover:text-primary">
                        Corriger la localisation du client
                    </summary>

                    <form method="POST" action="{{ route('admin.visites.localisation', $dossier) }}" class="mt-4 pt-4 border-t border-border space-y-4">
                        @csrf
                        @method('PUT')

                        <x-location-picker
                            prefix=""
                            :localisation="$clientLoc"
                            :visitorCompact="true"
                            title="Nouvelle position du domicile client"
                            :required="false"
                        />

                        <div>
                            <label for="motif_correction" class="mb-1 block text-xs font-semibold text-muted-foreground">
                                Motif de correction (optionnel)
                            </label>
                            <input
                                id="motif_correction"
                                type="text"
                                name="motif_correction"
                                placeholder="Ex: Point GPS saisi au bureau corrigé devant la concession réelle"
                                class="min-h-12 w-full rounded-xl border-2 border-emerald-500/70 bg-background px-4 py-3 text-base text-foreground shadow-sm transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30"
                            >
                        </div>

                        <div class="flex justify-end">
                            <x-ui.button type="submit" variant="outline" size="sm">
                                Enregistrer la correction de localisation
                            </x-ui.button>
                        </div>
                    </form>
                </details>
            </x-ui.card>

            <!-- Formulaire principal de la Fiche de visite -->
            <x-ui.card>
                <x-slot name="header">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-foreground">Compte rendu de visite à domicile</h2>
                            <p class="text-xs text-muted-foreground">
                                Capture GPS agent, checklist terrain, photos et soumission vers Validation
                            </p>
                        </div>
                        <span class="inline-flex rounded-full bg-primary-soft px-3 py-1 text-xs font-bold text-primary">
                            Seuil d'écart : {{ $maxDistanceMeters }} m
                        </span>
                    </div>
                </x-slot>

                <form
                    data-visite-form
                    method="POST"
                    action="{{ route('admin.dossiers.soumettre-visite', $dossier) }}"
                    enctype="multipart/form-data"
                    class="space-y-5"
                >
                    @csrf
                    <input type="hidden" name="version" value="{{ $dossier->version }}" data-field="version">
                    <input type="hidden" name="sync_token" value="{{ \Illuminate\Support\Str::uuid()->toString() }}" data-field="sync_token">
                    <input type="hidden" name="gps_visite_captured_at" value="" data-field="gps_captured_at">

                    <div
                        data-validation-summary
                        role="alert"
                        aria-live="assertive"
                        class="hidden rounded-xl border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive"
                    ></div>

                    <!-- Position chez le client et chez le garant (Codes uniques Map auto-remplis) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-2xl border border-border bg-surface p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold uppercase text-primary">Position chez le client</p>
                                    <p data-gps-status class="text-xs text-muted-foreground">Cliquez sur « Ma position » lorsque vous êtes chez le client.</p>
                                </div>
                                <button
                                    type="button"
                                    data-capture-gps
                                    class="inline-flex items-center rounded-full border border-primary/30 bg-background px-3.5 py-1.5 text-xs font-semibold text-primary hover:bg-primary-soft transition"
                                >
                                    Ma position
                                </button>
                            </div>

                            <input type="hidden" name="gps_visite_lat" data-field="gps_lat">
                            <input type="hidden" name="gps_visite_lng" data-field="gps_lng">
                            <input type="hidden" name="gps_visite_precision_metres" data-field="gps_precision">

                            <div>
                                <label for="visite_code_unique_map" class="mb-1 block text-xs font-medium text-muted-foreground">
                                    Code unique Map — Client (saisi automatiquement via « Ma position »)
                                </label>
                                <input
                                    id="visite_code_unique_map"
                                    type="text"
                                    name="code_unique_map"
                                    data-field="code_unique_map"
                                    placeholder="Ex: 6FR59C43+7M"
                                    class="min-h-12 w-full rounded-xl border-2 border-emerald-500/70 bg-background px-4 py-3 font-mono text-base uppercase tracking-wider text-foreground shadow-sm transition placeholder:font-sans placeholder:normal-case placeholder:tracking-normal focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30"
                                >
                            </div>

                            <div data-distance-badge class="hidden rounded-xl border px-3.5 py-2.5 text-xs font-semibold"></div>
                        </div>

                        <div class="rounded-2xl border border-border bg-surface p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold uppercase text-primary">Position chez le garant</p>
                                    <p data-garant-gps-status class="text-xs text-muted-foreground">Cliquez sur « Ma position » lorsque vous êtes chez le garant.</p>
                                </div>
                                <button
                                    type="button"
                                    data-capture-garant-gps
                                    class="inline-flex items-center rounded-full border border-primary/30 bg-background px-3.5 py-1.5 text-xs font-semibold text-primary hover:bg-primary-soft transition"
                                >
                                    Ma position
                                </button>
                            </div>

                            <input type="hidden" name="gps_garant_lat" data-field="gps_garant_lat">
                            <input type="hidden" name="gps_garant_lng" data-field="gps_garant_lng">
                            <input type="hidden" name="gps_garant_precision_metres" data-field="gps_garant_precision">

                            <div>
                                <label for="visite_code_unique_map_garant" class="mb-1 block text-xs font-medium text-muted-foreground">
                                    Code unique Map — Garant (saisi automatiquement via « Ma position »)
                                </label>
                                <input
                                    id="visite_code_unique_map_garant"
                                    type="text"
                                    name="code_unique_map_garant"
                                    data-field="code_unique_map_garant"
                                    placeholder="Ex: 6FR59C43+7M"
                                    class="min-h-12 w-full rounded-xl border-2 border-emerald-500/70 bg-background px-4 py-3 font-mono text-base uppercase tracking-wider text-foreground shadow-sm transition placeholder:font-sans placeholder:normal-case placeholder:tracking-normal focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-border bg-surface p-4 space-y-3" data-agent-position-map-card>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase text-primary">Carte des positions capturées</p>
                                <p class="text-xs text-muted-foreground">
                                    Cliquez sur « Ma position » pour placer automatiquement votre position sur la carte.
                                </p>
                            </div>
                            <button
                                type="button"
                                data-agent-map-toggle
                                class="inline-flex items-center rounded-full border border-primary/30 bg-background px-3.5 py-1.5 text-xs font-semibold text-primary hover:bg-primary-soft transition"
                            >
                                Afficher la carte
                            </button>
                        </div>
                        <div data-agent-map-wrap class="hidden">
                            <div data-agent-map class="h-72 w-full rounded-xl border border-border"></div>
                            <p data-agent-map-status class="mt-2 text-xs text-muted-foreground">
                                Carte en attente de position GPS.
                            </p>
                        </div>
                    </div>

                    <!-- Checklist structurée -->
                    <div class="rounded-2xl border border-border bg-surface p-4 space-y-2.5 text-xs">
                        <p class="font-bold text-foreground">Checklist terrain structurée</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="checklist[domicile_verifie]" value="1" checked data-checklist="domicile_verifie" class="rounded border-border text-primary">
                                <span>Domicile physique identifié et conforme</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="checklist[garant_joignable]" value="1" checked data-checklist="garant_joignable" class="rounded border-border text-primary">
                                <span>Domicile garant identifié</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="checklist[activite_taxi]" value="1" checked data-checklist="activite_taxi" class="rounded border-border text-primary">
                                <span>Activité taxi-moto confirmée</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="checklist[voisinage_confirme]" value="1" data-checklist="voisinage_confirme" class="rounded border-border text-primary">
                                <span>Confirmation domicile par le voisinage</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="checklist[moto_thermiq_presente]" value="1" data-checklist="moto_thermiq_presente" class="rounded border-border text-primary">
                                <span>Moto thermique inspectée et en marche</span>
                            </label>
                        </div>
                    </div>

                    <!-- Note & photos de visite -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="visite_note" class="mb-1 block text-xs font-semibold text-muted-foreground">Note globale de visite (1 à 5)</label>
                            <select id="visite_note" name="note" data-field="note" class="min-h-12 w-full rounded-xl border-2 border-emerald-500/70 bg-background px-4 py-3 text-base font-semibold text-foreground shadow-sm transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30">
                                <option value="5">5 / 5 — Très favorable</option>
                                <option value="4" selected>4 / 5 — Favorable</option>
                                <option value="3">3 / 5 — Moyen / Sous réserve</option>
                                <option value="2">2 / 5 — Risque élevé</option>
                                <option value="1">1 / 5 — Défavorable</option>
                            </select>
                            <p class="mt-1 text-[11px] text-muted-foreground">
                                La note se met à jour selon le nombre de points cochés (1 point par case, minimum 1/5).
                            </p>
                        </div>

                        <div>
                            <label for="visite_photos" class="mb-1 block text-xs font-semibold text-muted-foreground">
                                Photos de visite (domicile, moto, environnement — max 5)
                            </label>
                            <input
                                id="visite_photos"
                                type="file"
                                name="photos[]"
                                accept="image/*"
                                multiple
                                data-field="photos"
                                class="block min-h-12 w-full rounded-xl border-2 border-emerald-500/70 bg-background px-3 py-2 text-sm text-foreground shadow-sm transition file:mr-3 file:rounded-full file:border-0 file:bg-emerald-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-emerald-700 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30"
                            >
                        </div>
                    </div>

                    <!-- 3 Signatures sur écran (Agent de visite, Client, Garant) -->
                    <div class="space-y-3">
                        <div>
                            <p class="text-xs font-bold uppercase text-primary">Signatures obligatoires sur l'écran</p>
                            <p class="text-[11px] text-muted-foreground">
                                Faites signer l'agent de visite, le client et le garant directement sur l'écran. Le PV de visite PDF avec le récapitulatif du checking sera généré automatiquement lors de la soumission.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                            <x-ui.signature-pad
                                name="signature_agent"
                                label="Signature de l'agent de visite *"
                                :required="true"
                            />
                            <x-ui.signature-pad
                                name="signature_client"
                                label="Signature du client *"
                                :required="true"
                            />
                            <x-ui.signature-pad
                                name="signature_garant"
                                label="Signature du garant *"
                                :required="true"
                            />
                        </div>
                    </div>

                    <!-- Commentaire obligatoire si écart > seuil -->
                    <div data-ecart-comment-wrap class="hidden rounded-2xl border border-amber-300 bg-amber-50 p-4 space-y-2">
                        <label for="commentaire_ecart" class="block text-xs font-bold text-amber-950">
                            Justification obligatoire de l'écart GPS (&gt; {{ $maxDistanceMeters }} m) <span class="text-destructive">*</span>
                        </label>
                        <textarea
                            id="commentaire_ecart"
                            name="commentaire_ecart"
                            rows="2"
                            data-field="commentaire_ecart"
                            placeholder="Expliquez la différence entre la position capturée et le domicile déclaré..."
                            class="min-h-28 w-full rounded-xl border-2 border-emerald-500/70 bg-background px-4 py-3 text-base text-foreground shadow-sm transition placeholder:text-muted-foreground focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30"
                        ></textarea>
                    </div>

                    <!-- Avis de visite -->
                    <div>
                        <label for="visite_avis" class="mb-1 block text-xs font-semibold text-muted-foreground">
                            Avis de visite à domicile <span class="text-destructive">*</span>
                        </label>
                        <textarea
                            id="visite_avis"
                            name="avis"
                            rows="4"
                            required
                            minlength="5"
                            data-field="avis"
                            placeholder="Décrivez l'environnement du domicile, la présence du client et du garant, et votre recommandation..."
                            class="min-h-36 w-full rounded-xl border-2 border-emerald-500/70 bg-background px-4 py-3 text-base text-foreground shadow-sm transition placeholder:text-muted-foreground focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border">
                        <p class="text-[11px] text-muted-foreground">
                            Si la connexion tombe, la visite et les photos restent enregistrées sur cet appareil et se synchronisent automatiquement.
                        </p>
                        <x-ui.button type="submit" variant="primary" size="md">
                            Soumettre le dossier
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @else
            <x-ui.card>
                <p class="text-sm font-medium text-foreground">
                    Ce dossier est déjà au statut <strong>{{ $dossier->statut->label() }}</strong> et ne peut plus être soumis par le rôle Visite.
                </p>
            </x-ui.card>
        @endif
    </div>

    @push('scripts')
        @vite(['resources/js/components/location-picker.js', 'resources/js/components/signature-pad.js', 'resources/js/pages/visite-offline.js'])
    @endpush
</x-admin-layout>
