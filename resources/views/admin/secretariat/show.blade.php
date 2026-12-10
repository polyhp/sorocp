<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">
                    Dossier Secrétariat • {{ $dossier->numero }}
                </h1>
                <p class="text-xs text-muted-foreground">
                    {{ $dossier->client?->nom_complet ?? 'Client' }} • Consultation et impression en lecture seule
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button :href="route('admin.secretariat.index')" variant="outline" size="sm">&larr; Recherche client</x-ui.button>
                <x-ui.button :href="route('admin.dossiers.timeline', $dossier)" variant="outline" size="sm">Timeline</x-ui.button>
            </div>
        </div>
    </x-slot>

    <div
        class="max-w-6xl mx-auto space-y-6"
        x-data="{
            merging: false,
            statusUrl: null,
            downloadUrl: null,
            errorMsg: null,
            async requestFullPrint() {
                this.merging = true;
                this.errorMsg = null;
                this.downloadUrl = null;
                try {
                    const resp = await fetch('{{ route('admin.secretariat.full-print', $dossier, false) }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            'Accept': 'application/json',
                        },
                    });
                    const data = await resp.json();
                    if (!resp.ok) {
                        throw new Error(data.message || 'Erreur lors de la fusion PDF.');
                    }
                    if (data.status === 'ready' && data.download_url) {
                        this.merging = false;
                        this.downloadUrl = data.download_url;
                        return;
                    }
                    this.statusUrl = data.status_url;
                    this.pollMerge();
                } catch (error) {
                    this.merging = false;
                    this.errorMsg = error.message || 'Erreur lors du lancement de la fusion PDF.';
                }
            },
            pollMerge() {
                const timer = setInterval(async () => {
                    if (!this.statusUrl) return clearInterval(timer);
                    const r = await fetch(this.statusUrl, { headers: { 'Accept': 'application/json' } });
                    const d = await r.json().catch(() => ({}));
                    if (d.status === 'ready' && d.download_url) {
                        clearInterval(timer);
                        this.merging = false;
                        this.downloadUrl = d.download_url;
                    } else if (d.status === 'failed') {
                        clearInterval(timer);
                        this.merging = false;
                        this.errorMsg = 'Échec de la fusion PDF.';
                    }
                }, 2000);
            }
        }"
    >
        <!-- Bandeau Lecture seule + Bouton "Imprimer le dossier complet" -->
        <x-ui.card>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <p class="text-sm font-bold text-foreground">
                        {{ $dossier->client?->nom_complet ?? 'Client' }} • {{ $dossier->client?->telephone ?? '—' }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Thermique {{ $dossier->motoThermiq?->immatriculation ?? '—' }} • {{ $dossier->documents->count() }} document(s) • Lecture seule stricte
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="requestFullPrint()"
                        :disabled="merging"
                        class="inline-flex items-center rounded-full bg-primary px-5 py-2 text-xs font-semibold text-white hover:bg-primary-dark transition disabled:opacity-50"
                    >
                        <span x-show="!merging">Imprimer le dossier complet (PDF fusionné)</span>
                        <span x-show="merging">Fusion PDF en cours...</span>
                    </button>

                    <template x-if="downloadUrl">
                        <div class="flex items-center gap-2">
                            <a :href="downloadUrl + '?action=print'" target="_blank" rel="noopener" class="inline-flex items-center rounded-full border border-primary bg-primary-soft px-4 py-2 text-xs font-semibold text-primary hover:bg-primary/15 transition">
                                Ouvrir / Imprimer PDF complet
                            </a>
                            <a :href="downloadUrl" class="inline-flex items-center rounded-full border border-border bg-surface px-4 py-2 text-xs font-semibold text-foreground hover:bg-primary-soft transition">
                                Télécharger PDF complet
                            </a>
                        </div>
                    </template>
                </div>
            </div>

            <template x-if="errorMsg">
                <p class="mt-2 text-xs font-semibold text-destructive" x-text="errorMsg"></p>
            </template>
        </x-ui.card>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <x-ui.card>
                <h2 class="mb-4 text-base font-bold text-foreground">Client et droit taxi</h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-xs text-muted-foreground">Nom complet</dt><dd class="font-semibold">{{ $dossier->client?->nom_complet ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Téléphone</dt><dd class="font-semibold">{{ $dossier->client?->telephone ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Date de naissance</dt><dd class="font-semibold">{{ $dossier->client?->date_naissance?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Adresse</dt><dd class="font-semibold">{{ $dossier->client?->adresse ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Numéro du droit taxi</dt><dd class="font-semibold">{{ $dossier->client?->numero_droit_taxi ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Expiration du droit taxi</dt><dd class="font-semibold">{{ $dossier->client?->date_expiration_droit_taxi?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Localisation du domicile</dt><dd class="font-semibold">{{ collect([$dossier->client?->localisation?->quartier, $dossier->client?->localisation?->commune, $dossier->client?->localisation?->departement])->filter()->join(', ') ?: 'Non renseignée' }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card>
                <h2 class="mb-4 text-base font-bold text-foreground">Garant</h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-xs text-muted-foreground">Nom complet</dt><dd class="font-semibold">{{ $dossier->garant?->nom_complet ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Téléphone</dt><dd class="font-semibold">{{ $dossier->garant?->telephone ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Lien avec le client</dt><dd class="font-semibold">{{ $dossier->garant?->lien_avec_client ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Profession</dt><dd class="font-semibold">{{ $dossier->garant?->profession ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Adresse</dt><dd class="font-semibold">{{ $dossier->garant?->adresse ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Localisation</dt><dd class="font-semibold">{{ collect([$dossier->garant?->localisation?->quartier, $dossier->garant?->localisation?->commune, $dossier->garant?->localisation?->departement])->filter()->join(', ') ?: 'Non renseignée' }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card>
                <h2 class="mb-4 text-base font-bold text-foreground">Moto et contrat</h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-xs text-muted-foreground">Moto Thermique</dt><dd class="font-semibold">{{ $dossier->motoThermiq?->modele ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Immatriculation</dt><dd class="font-semibold">{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Numéro de châssis</dt><dd class="font-semibold">{{ $dossier->motoThermiq?->numero_chassis ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Acquisition</dt><dd class="font-semibold">{{ $dossier->motoThermiq?->etatAcquisitionLabel() ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Type de contrat</dt><dd class="font-semibold">{{ $dossier->contractType?->libelle ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Numéro de contrat</dt><dd class="font-semibold">{{ $dossier->numero_contrat ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Montant journalier</dt><dd class="font-semibold">{{ $dossier->prix_journalier_fige ? number_format($dossier->prix_journalier_fige, 0, ',', ' ').' FCFA' : '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Acompte</dt><dd class="font-semibold">{{ $dossier->acompte ? number_format($dossier->acompte, 0, ',', ' ').' FCFA' : '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Date de signature</dt><dd class="font-semibold">{{ $dossier->date_signature?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Début du contrat</dt><dd class="font-semibold">{{ $dossier->date_debut?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Fin estimée</dt><dd class="font-semibold">{{ $dossier->date_fin_estimee?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-muted-foreground">Statut du dossier</dt><dd class="font-semibold">{{ $dossier->statut->label() }}</dd></div>
                    @if ($dossier->motoElectrique)
                        <div><dt class="text-xs text-muted-foreground">Moto électrique</dt><dd class="font-semibold">{{ $dossier->motoElectrique->marque }} {{ $dossier->motoElectrique->modele }}</dd></div>
                        <div><dt class="text-xs text-muted-foreground">Immatriculation électrique</dt><dd class="font-semibold">{{ $dossier->motoElectrique->immatriculation ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-muted-foreground">Châssis électrique</dt><dd class="font-semibold">{{ $dossier->motoElectrique->numero_chassis }}</dd></div>
                    @endif
                </dl>
            </x-ui.card>

            @if ($dossier->motoThermiq?->carte_grise_images)
                <x-ui.card>
                    <h2 class="mb-4 text-base font-bold text-foreground">Photos historiques de carte grise</h2>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach (array_keys($dossier->motoThermiq->carte_grise_images) as $index)
                            @php
                                $carteGriseUrl = route('admin.dossiers.carte-grise', ['dossier' => $dossier, 'index' => $index], false);
                            @endphp
                            <a href="{{ $carteGriseUrl }}" target="_blank" rel="noopener" class="overflow-hidden rounded-xl border border-border">
                                <img src="{{ $carteGriseUrl }}" alt="Photo de carte grise {{ $index + 1 }}" loading="lazy" class="h-40 w-full object-cover">
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>

        <!-- Liste des documents actifs et archivés avec aperçu et téléchargement -->
        <section class="space-y-3">
            <h2 class="text-base font-bold text-foreground">Documents et photos du dossier</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse ($dossier->documents as $doc)
                    @php
                        $isPdf = strtolower((string) $doc->format) === 'pdf';
                        $previewUrl = route('admin.documents.show', ['document' => $doc, 'vue' => 'miniature'], false);
                        $printUrl = route('admin.documents.show', ['document' => $doc, 'action' => 'print'], false);
                        $downloadUrl = route('admin.documents.show', ['document' => $doc, 'action' => 'download'], false);
                    @endphp

                    <x-ui.card padding="p-0" class="overflow-hidden flex flex-col justify-between">
                        <div>
                            @if ($isPdf)
                                <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="h-44 flex flex-col items-center justify-center gap-2 bg-surface border-b border-border text-primary hover:bg-primary-soft/50 transition">
                                    <span class="text-xs font-bold uppercase tracking-wider">Document PDF • v{{ $doc->version }}</span>
                                    <span class="text-[11px] text-muted-foreground">Cliquer pour aperçu</span>
                                </a>
                            @else
                                <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="block h-44 bg-surface border-b border-border overflow-hidden">
                                    <img src="{{ $previewUrl }}" alt="{{ $doc->type->label() }}" loading="lazy" class="h-full w-full object-cover">
                                </a>
                            @endif

                            <div class="p-4 space-y-1">
                                <p class="text-sm font-bold text-foreground">{{ $doc->type->label() }}</p>
                                <p class="text-[11px] font-mono text-muted-foreground truncate">
                                    v{{ $doc->version }} • {{ strtoupper((string) $doc->format) }}
                                    @if ($doc->sha256)
                                        • {{ substr($doc->sha256, 0, 12) }}…
                                    @endif
                                </p>
                                @if ($doc->est_archive)
                                    <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Version archivée</span>
                                @endif
                            </div>
                        </div>

                        <div class="px-4 pb-4 pt-2 border-t border-border flex items-center justify-between gap-2">
                            <a href="{{ $downloadUrl }}" class="inline-flex items-center rounded-full border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-foreground hover:bg-primary-soft hover:text-primary transition">
                                Télécharger
                            </a>
                            <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-full bg-primary px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark transition">
                                Visionner
                            </a>
                            @if ($doc->verification_token)
                                <a href="{{ route('documents.verify', $doc->verification_token) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-primary hover:underline">Vérifier QR</a>
                            @endif
                        </div>
                    </x-ui.card>
                @empty
                    <div class="md:col-span-3">
                        <x-ui.card>
                            <p class="text-sm text-muted-foreground text-center py-8">Aucun document disponible sur ce dossier.</p>
                        </x-ui.card>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-admin-layout>