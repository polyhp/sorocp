<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a
                    href="{{ route('admin.dossiers.index') }}"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-border bg-background text-foreground hover:border-primary hover:text-primary transition"
                    title="Retour à la liste"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                </a>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-bold text-foreground truncate">Dossier {{ $dossier->numero }}</h1>
                        <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-semibold {{ $dossier->statut->badgeClasses() }}">
                            {{ $dossier->statut->label() }}
                        </span>
                    </div>
                    <p class="text-xs text-muted-foreground truncate">
                        {{ $dossier->client?->nom_complet ?? 'Client non renseigné' }}
                        @if ($dossier->agent)
                            • Enregistré par {{ $dossier->agent->name }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" size="sm" :href="route('admin.dossiers.timeline', $dossier)">
                    Timeline
                </x-ui.button>

                @if ($dossier->statut === \App\Enums\DossierStatut::Brouillon)
                    @can('clients.creer')
                        <x-ui.button variant="outline" size="sm" :href="route('admin.clients.inscription', $dossier)" :loader="true" loadingText="Ouverture...">
                            Poursuivre l'inscription
                        </x-ui.button>
                    @endcan

                    @can('dossiers.visite.soumettre')
                        <x-ui.button variant="outline" size="sm" :href="route('admin.visites.show', $dossier)" :loader="true" loadingText="Ouverture...">
                            Ouvrir la fiche de visite
                        </x-ui.button>
                        <x-ui.button type="button" variant="primary" size="sm" @click="$dispatch('open-visite-modal')">
                            Visite effectuée &amp; Soumettre
                        </x-ui.button>
                    @endcan
                @endif

                @if ($dossier->statut === \App\Enums\DossierStatut::Refuse)
                    @can('dossiers.reouvrir')
                        <form method="POST" action="{{ route('admin.dossiers.reouvrir', $dossier) }}" class="inline">
                            @csrf
                            <x-ui.button type="submit" variant="outline" size="sm" loadingText="Réouverture...">
                                Réouvrir en brouillon
                            </x-ui.button>
                        </form>
                    @endcan
                @endif

                @if ($dossier->statut === \App\Enums\DossierStatut::Soumis)
                    @can('clients.valider')
                        <x-ui.button type="button" variant="primary" size="sm" @click="$dispatch('open-validate-modal')">
                            Valider le dossier
                        </x-ui.button>

                        <x-ui.button type="button" variant="destructive" size="sm" @click="$dispatch('open-refuse-modal')">
                            Refuser
                        </x-ui.button>
                    @endcan
                @endif

                @if ($dossier->statut === \App\Enums\DossierStatut::Valide)
                    @can('dossiers.retrait.effectuer')
                        <x-ui.button type="button" variant="primary" size="sm" @click="$dispatch('open-retrait-modal')">
                            Confirmer retrait moto Thermique
                        </x-ui.button>
                    @endcan
                @endif

                @if ($dossier->statut === \App\Enums\DossierStatut::RetraitFait)
                    @can('dossiers.livraison.effectuer')
                        <x-ui.button type="button" variant="primary" size="sm" @click="$dispatch('open-livraison-modal')">
                            Livrer moto électrique
                        </x-ui.button>
                    @endcan
                @endif

                @if ($dossier->statut === \App\Enums\DossierStatut::Livre)
                    @can('dossiers.cloturer')
                        <form method="POST" action="{{ route('admin.dossiers.cloturer', $dossier) }}" class="inline">
                            @csrf
                            <x-ui.button type="submit" variant="secondary" size="sm" loadingText="Clôture...">
                                Clôturer le dossier
                            </x-ui.button>
                        </form>
                    @endcan
                @endif

                @if (auth()->user()?->hasRole('admin'))
                    <x-ui.button
                        variant="outline"
                        size="sm"
                        @click="$dispatch('open-status-modal')"
                    >
                        Changer statut
                    </x-ui.button>

                    <x-ui.button
                        variant="ghost"
                        size="sm"
                        class="text-destructive hover:bg-destructive/10"
                        @click="$dispatch('open-archive-modal')"
                    >
                        Archiver
                    </x-ui.button>
                @endif
            </div>
        </div>
    </x-slot>

    @php
        $minimumAge = (int) config('soroc.minimum_age', 18);
        $defaultSignatureDate = $dossier->date_signature?->toDateString() ?? now()->toDateString();
        $defaultStartDate = $dossier->date_debut?->toDateString() ?? now()->addDay()->toDateString();

        $documentTypeOptions = collect(\App\Enums\DocumentType::cases())
            ->reject(fn ($type) => $type === \App\Enums\DocumentType::CipClientVerso)
            ->mapWithKeys(fn ($type) => [$type->value => $type->label()])
            ->all();

        $tabs = [
            'informations' => ['label' => 'Client', 'visible' => true],
            'garant' => ['label' => 'Garant', 'visible' => true],
            'moto' => ['label' => 'Motos (Thermique / Élec.)', 'visible' => true],
            'documents' => [
                'label' => 'Documents (' . $dossier->activeDocuments->count() . ')',
                'visible' => auth()->user()?->canAny(['clients.documents.voir', 'clients.modifier', 'clients.voir', 'documents.imprimer']) ?? false,
            ],
            'contrat' => ['label' => 'Contrat', 'visible' => true],
            'historique' => [
                'label' => 'Historique (' . $auditLogs->count() . ')',
                'visible' => auth()->user()?->can('clients.historique.voir') ?? false,
            ],
        ];

        $clientPhotoDoc = $dossier->activeDocuments->first(
            fn ($doc) => ($doc->type instanceof \App\Enums\DocumentType ? $doc->type->value : (string) $doc->type) === \App\Enums\DocumentType::PhotoClient->value
        );
    @endphp

    <div
        x-data="{
            visiteOpen: false,
            validateOpen: false,
            refuseOpen: false,
            retraitOpen: false,
            livraisonOpen: false,
            statusOpen: false,
            archiveOpen: false,
            statusChoice: @js($dossier->statut->value),
            motoSearch: '',
            selectedMotoId: '',
            viewerOpen: false,
            viewerUrl: '',
            viewerTitle: '',
            viewerIsPdf: false,
            openViewer(url, title, isPdf) {
                this.viewerUrl = url;
                this.viewerTitle = title;
                this.viewerIsPdf = Boolean(isPdf);
                this.viewerOpen = true;
            }
        }"
        @open-visite-modal.window="visiteOpen = true"
        @open-validate-modal.window="validateOpen = true"
        @open-refuse-modal.window="refuseOpen = true"
        @open-retrait-modal.window="retraitOpen = true"
        @open-livraison-modal.window="livraisonOpen = true"
        @open-status-modal.window="statusOpen = true"
        @open-archive-modal.window="archiveOpen = true"
        @open-document-viewer.window="openViewer($event.detail.url, $event.detail.title, $event.detail.isPdf)"
        class="space-y-6"
    >
        @if (session('success'))
            <div role="status" class="rounded-xl bg-primary-soft border border-primary/20 px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-xl bg-destructive/10 border border-destructive/20 px-4 py-3 text-sm font-medium text-destructive">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-destructive/10 border border-destructive/20 px-4 py-3 text-sm text-destructive space-y-1">
                <p class="font-semibold">Erreurs de validation :</p>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($dossier->statut === \App\Enums\DossierStatut::Refuse && $dossier->motif_refus)
            <div class="rounded-2xl border border-destructive/30 bg-destructive/10 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-destructive">Motif du refus</p>
                <p class="mt-1 text-sm text-foreground">{{ $dossier->motif_refus }}</p>
                @if ($dossier->validateur)
                    <p class="mt-1 text-xs text-muted-foreground">
                        Par {{ $dossier->validateur->name }} le {{ $dossier->valide_at?->format('d/m/Y à H:i') }}
                    </p>
                @endif
            </div>
        @endif

        <!-- Fiche de synthèse client : photo de profil agrandissable à la place de l'avatar -->
        <div class="rounded-2xl bg-gradient-to-br from-primary-dark to-primary text-white p-5 sm:p-6 shadow-soft">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div class="flex items-start sm:items-center gap-4 sm:gap-5 min-w-0">
                    @if ($clientPhotoDoc && auth()->user()?->can('clients.documents.voir'))
                        <button
                            type="button"
                            data-viewer-trigger
                            data-viewer-url="{{ route('admin.documents.show', $clientPhotoDoc, false) }}"
                            data-viewer-title="Photo complète du client"
                            data-viewer-pdf="0"
                            class="h-16 w-16 rounded-2xl overflow-hidden border-2 border-white/40 bg-white/10 shrink-0 shadow-sm hover:opacity-90 transition"
                            title="Agrandir la photo du client"
                        >
                            <img
                                src="{{ route('admin.documents.show', ['document' => $clientPhotoDoc, 'vue' => 'miniature'], false) }}"
                                alt="{{ $dossier->client?->nom_complet }}"
                                decoding="async"
                                class="h-full w-full object-cover"
                            >
                        </button>
                    @else
                        <div class="h-14 w-14 rounded-2xl bg-white/15 border border-white/20 text-white font-extrabold text-lg flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($dossier->client?->nom_complet ?? $dossier->numero, 0, 2)) }}
                        </div>
                    @endif

                    <div class="min-w-0 space-y-1">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-accent">
                            Client • {{ $dossier->numero }}
                        </p>
                        <h2 class="text-xl font-bold text-white truncate">
                            {{ $dossier->client?->nom_complet ?? 'Client non encore renseigné' }}
                        </h2>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-white/90">
                            <span>Tél :
                                @if ($dossier->client?->telephone)
                                    <a href="tel:{{ preg_replace('/\s+/', '', $dossier->client->telephone) }}" class="font-bold underline-offset-2 hover:underline">{{ $dossier->client->telephone }}</a>
                                @else
                                    <strong>—</strong>
                                @endif
                            </span>
                            <span>CIP : <strong>{{ $dossier->client?->cip ?? '—' }}</strong></span>
                            <span>Droit taxi : <strong>{{ $dossier->client?->numero_droit_taxi ?? '—' }}</strong></span>
                        </div>
                        @unless ($clientPhotoDoc)
                            <p class="text-[11px] text-white/75">Photo complète non enregistrée</p>
                        @endunless
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 lg:min-w-[460px]">
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2.5">
                        <p class="text-[11px] text-white/80">Garant</p>
                        <p class="text-xs font-bold text-white truncate mt-0.5">{{ $dossier->garant?->nom_complet ?? '—' }}</p>
                        <p class="text-[11px] text-accent truncate">{{ $dossier->garant?->telephone ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2.5">
                        <p class="text-[11px] text-white/80">Moto Thermique</p>
                        <p class="text-xs font-bold text-white truncate mt-0.5">{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</p>
                        <p class="text-[11px] text-accent truncate">{{ $dossier->motoThermiq?->modele ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2.5">
                        <p class="text-[11px] text-white/80">Contrat</p>
                        <p class="text-xs font-bold text-white truncate mt-0.5">{{ $dossier->contractType?->libelle ?? '—' }}</p>
                        <p class="text-[11px] text-accent truncate">
                            {{ $dossier->prix_journalier_fige ? number_format((int) $dossier->prix_journalier_fige, 0, ',', ' ') . ' F/j' : '—' }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2.5">
                        <p class="text-[11px] text-white/80">Montant total</p>
                        <p class="text-xs font-bold text-white truncate mt-0.5">
                            {{ $dossier->montant_total > 0 ? number_format((int) $dossier->montant_total, 0, ',', ' ') . ' F' : '—' }}
                        </p>
                        <p class="text-[11px] text-accent truncate">
                            Acompte : {{ number_format((int) ($dossier->acompte ?? 0), 0, ',', ' ') }} F
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre d'onglets -->
        <div class="rounded-2xl bg-background border border-border p-1.5 shadow-sm overflow-x-auto">
            <nav class="flex items-center gap-1 min-w-max" role="tablist" aria-label="Onglets du dossier">
                @foreach ($tabs as $tabKey => $tabMeta)
                    @if ($tabMeta['visible'])
                        @php $isActive = $activeTab === $tabKey; @endphp
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $isActive ? 'true' : 'false' }}"
                            data-tab-btn="{{ $tabKey }}"
                            class="px-4 py-2 text-xs sm:text-sm font-semibold rounded-xl transition whitespace-nowrap {{ $isActive ? 'bg-primary text-white shadow-sm' : 'text-muted-foreground hover:text-foreground hover:bg-surface' }}"
                        >
                            {{ $tabMeta['label'] }}
                        </button>
                    @endif
                @endforeach
            </nav>
        </div>

        @include('admin.dossiers.partials._tab_informations')
        @include('admin.dossiers.partials._tab_garant')
        @include('admin.dossiers.partials._tab_moto')
        @include('admin.dossiers.partials._tab_documents')
        @include('admin.dossiers.partials._tab_contrat')
        @can('clients.historique.voir')
            @include('admin.dossiers.partials._tab_historique')
        @endcan

        @include('admin.dossiers.partials._avis_panel')

        @canany(['clients.documents.voir', 'documents.imprimer'])
            <x-ui.document-viewer
                model="viewerOpen"
                urlExpr="viewerUrl"
                titleExpr="viewerTitle"
                isPdfExpr="viewerIsPdf"
            />
        @endcanany

        @can('dossiers.visite.soumettre')
            @if ($dossier->statut === \App\Enums\DossierStatut::Brouillon)
                <x-ui.dialog model="visiteOpen" title="Soumettre après visite à domicile — {{ $dossier->numero }}">
                    <form method="POST" action="{{ route('admin.dossiers.soumettre-visite', $dossier) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="hidden" name="version" value="{{ $dossier->version }}">
                        <input type="hidden" name="gps_visite_lat" id="visite_gps_lat">
                        <input type="hidden" name="gps_visite_lng" id="visite_gps_lng">
                        <input type="hidden" name="gps_visite_precision_metres" id="visite_gps_precision">
                        <p class="text-xs text-muted-foreground">
                            Rédigez votre compte rendu de visite avant de transmettre le dossier pour validation.
                        </p>
                        <div class="rounded-xl bg-surface border border-border p-3 space-y-2 text-xs">
                            <p class="font-semibold text-foreground">Checklist de visite</p>
                            <label class="flex items-center gap-2"><input type="checkbox" name="checklist[domicile_verifie]" value="1" checked class="rounded border-border text-primary"> Domicile physique vérifié</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="checklist[garant_joignable]" value="1" checked class="rounded border-border text-primary"> Garant contacté / identifié</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="checklist[activite_taxi]" value="1" checked class="rounded border-border text-primary"> Activité taxi-moto confirmée</label>
                        </div>
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="visite_code_unique_map_modal" class="block text-xs font-medium text-muted-foreground">
                                    Code unique Map (auto-rempli via « Ma position »)
                                </label>
                                <button
                                    type="button"
                                    onclick="if (navigator.geolocation) { navigator.geolocation.getCurrentPosition(p => { document.getElementById('visite_gps_lat').value = p.coords.latitude.toFixed(7); document.getElementById('visite_gps_lng').value = p.coords.longitude.toFixed(7); document.getElementById('visite_gps_precision').value = Math.round(p.coords.accuracy); const a='23456789CFGHJMPQRVWX'; let lat=p.coords.latitude+90, lng=p.coords.longitude+180, c='', lv=20, gv=20; for(let i=0;i<10;i+=2){const ld=Math.floor(lat/lv), gd=Math.floor(lng/gv); lat-=ld*lv; lng-=gd*gv; c+=a[ld]+a[gd]; lv/=20; gv/=20; if(i+2===8) c+='+';} document.getElementById('visite_code_unique_map_modal').value = c; }); }"
                                    class="inline-flex items-center rounded-full border border-primary/30 bg-background px-3 py-1 text-xs font-semibold text-primary hover:bg-primary-soft transition"
                                >
                                    Ma position
                                </button>
                            </div>
                            <input
                                id="visite_code_unique_map_modal"
                                type="text"
                                name="code_unique_map"
                                placeholder="Ex: 6FR59C43+7M"
                                class="w-full rounded-xl border-border bg-background text-sm font-mono uppercase tracking-wider"
                            >
                        </div>
                        <div class="space-y-3">
                            <p class="text-xs font-semibold text-foreground">Signatures obligatoires (agent, client, garant)</p>
                            <x-ui.signature-pad name="signature_agent" label="Signature de l'agent de visite *" :required="true" />
                            <x-ui.signature-pad name="signature_client" label="Signature du client *" :required="true" />
                            <x-ui.signature-pad name="signature_garant" label="Signature du garant *" :required="true" />
                        </div>
                        <div class="space-y-1.5">
                            <label for="visite_avis" class="block text-sm font-medium text-foreground">
                                Avis de visite à domicile <span class="text-destructive">*</span>
                            </label>
                            <textarea
                                id="visite_avis"
                                name="avis"
                                rows="3"
                                required
                                minlength="5"
                                placeholder="Domicile vérifié, garant joignable, avis favorable..."
                                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                            ></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <x-ui.button type="button" variant="outline" @click="visiteOpen = false">Annuler</x-ui.button>
                            <x-ui.button type="submit" loadingText="Soumission...">Soumettre le dossier</x-ui.button>
                        </div>
                    </form>
                </x-ui.dialog>
            @endif
        @endcan

        @can('dossiers.retrait.effectuer')
            @if ($dossier->statut === \App\Enums\DossierStatut::Valide)
                <x-ui.dialog model="retraitOpen" title="Confirmer le retrait de la moto Thermique — {{ $dossier->numero }}">
                    <form method="POST" action="{{ route('admin.dossiers.retirer', $dossier) }}" class="space-y-4">
                        @csrf
                        <div class="rounded-xl bg-surface border border-border p-3 text-xs space-y-1">
                            <p><strong>Modèle :</strong> {{ $dossier->motoThermiq?->modele ?? '—' }}</p>
                            <p><strong>Plaque :</strong> {{ $dossier->motoThermiq?->immatriculation ?? '—' }} • <strong>N° Châssis :</strong> {{ $dossier->motoThermiq?->numero_chassis ?? '—' }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <label for="retrait_avis" class="block text-sm font-medium text-foreground">
                                Avis du contrôle de retrait (optionnel)
                            </label>
                            <textarea
                                id="retrait_avis"
                                name="avis"
                                rows="3"
                                placeholder="État de la moto Thermique, concordance châssis et carte grise..."
                                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                            ></textarea>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            La validation générera automatiquement le <strong>Bordereau de retrait PDF</strong> dans l'onglet Documents.
                        </p>
                        <div class="flex justify-end gap-2 pt-2">
                            <x-ui.button type="button" variant="outline" @click="retraitOpen = false">Annuler</x-ui.button>
                            <x-ui.button type="submit" loadingText="Génération bordereau...">Valider le retrait (PDF)</x-ui.button>
                        </div>
                    </form>
                </x-ui.dialog>
            @endif
        @endcan

        @can('dossiers.livraison.effectuer')
            @if ($dossier->statut === \App\Enums\DossierStatut::RetraitFait)
                <x-ui.dialog model="livraisonOpen" title="Livrer la moto électrique — {{ $dossier->numero }}" maxWidth="max-w-2xl">
                    <form method="POST" action="{{ route('admin.dossiers.livrer', $dossier) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="space-y-2">
                            <label for="livraison_moto_search" class="block text-sm font-medium text-foreground">
                                Rechercher &amp; sélectionner une moto électrique libre <span class="text-destructive">*</span>
                            </label>
                            <input
                                id="livraison_moto_search"
                                type="search"
                                x-model="motoSearch"
                                placeholder="Filtrer par châssis, moteur, immatriculation ou modèle..."
                                class="w-full rounded-xl border-border bg-surface text-sm text-foreground focus:border-brand focus:ring-brand"
                            >

                            <select
                                name="moto_electrique_id"
                                x-model="selectedMotoId"
                                required
                                size="4"
                                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                            >
                                @forelse ($availableElectricMotos as $elec)
                                    <option
                                        value="{{ $elec->id }}"
                                        x-show="motoSearch === '' || '{{ strtolower($elec->numero_chassis . ' ' . $elec->modele . ' ' . ($elec->immatriculation ?? '') . ' ' . ($elec->numero_moteur ?? '')) }}'.includes(motoSearch.toLowerCase())"
                                    >
                                        {{ $elec->marque }} {{ $elec->modele }} — Châssis : {{ $elec->numero_chassis }} ({{ $elec->immatriculation ?: 'Sans plaque' }})
                                    </option>
                                @empty
                                    <option value="" disabled>Aucune moto électrique disponible en stock</option>
                                @endforelse
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label for="droit_taxi_electrique" class="block text-sm font-medium text-foreground">
                                Photo du droit taxi de la moto électrique <span class="text-destructive">*</span>
                            </label>
                            <input
                                id="droit_taxi_electrique"
                                type="file"
                                name="droit_taxi_electrique"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                class="block w-full text-xs text-muted-foreground file:mr-3 file:rounded-full file:border-0 file:bg-primary-soft file:px-4 file:py-2 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary/15"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="livraison_avis" class="block text-sm font-medium text-foreground">
                                Avis de livraison (optionnel)
                            </label>
                            <textarea
                                id="livraison_avis"
                                name="avis"
                                rows="2"
                                placeholder="Livraison conforme, batterie et documents vérifiés..."
                                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                            ></textarea>
                        </div>

                        <p class="text-xs text-muted-foreground">
                            Génère automatiquement l'<strong>Attestation de mise à disposition</strong> et le <strong>Bordereau de livraison</strong> en PDF.
                        </p>

                        <div class="flex justify-end gap-2 pt-2">
                            <x-ui.button type="button" variant="outline" @click="livraisonOpen = false">Annuler</x-ui.button>
                            <x-ui.button type="submit" loadingText="Attribution & PDF...">Attribuer et valider la livraison</x-ui.button>
                        </div>
                    </form>
                </x-ui.dialog>
            @endif
        @endcan

        @can('clients.valider')
            @if ($dossier->statut === \App\Enums\DossierStatut::Soumis)
                <x-ui.dialog model="validateOpen" title="Valider le dossier {{ $dossier->numero }}">
                    <form method="POST" action="{{ route('admin.dossiers.valider', $dossier) }}" class="space-y-4">
                        @csrf
                        <p class="text-xs text-muted-foreground">
                            La validation passera le dossier à l'état <strong>Validé</strong> et générera automatiquement le <strong>Contrat de leasing PDF</strong>.
                        </p>
                        <div class="space-y-1.5">
                            <label for="validate_avis" class="block text-sm font-medium text-foreground">
                                Avis de validation (optionnel)
                            </label>
                            <textarea
                                id="validate_avis"
                                name="avis"
                                rows="3"
                                placeholder="Dossier conforme aux avis Accueil et Visite..."
                                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                            ></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <x-ui.button type="button" variant="outline" @click="validateOpen = false">Annuler</x-ui.button>
                            <x-ui.button type="submit" loadingText="Validation & Contrat PDF...">Valider et générer contrat</x-ui.button>
                        </div>
                    </form>
                </x-ui.dialog>

                <x-ui.dialog model="refuseOpen" title="Refuser le dossier {{ $dossier->numero }}">
                    <form method="POST" action="{{ route('admin.dossiers.refuser', $dossier) }}" class="space-y-4">
                        @csrf
                        <div class="space-y-1.5">
                            <label for="motif_refus_modal" class="block text-sm font-medium text-foreground">
                                Motif du refus <span class="text-destructive">*</span>
                            </label>
                            <textarea
                                id="motif_refus_modal"
                                name="motif_refus"
                                rows="4"
                                required
                                minlength="5"
                                placeholder="Expliquez la raison du refus (minimum 5 caractères)..."
                                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                            ></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <x-ui.button variant="outline" @click="refuseOpen = false">Annuler</x-ui.button>
                            <x-ui.button type="submit" variant="destructive" loadingText="Refus...">Confirmer le refus</x-ui.button>
                        </div>
                    </form>
                </x-ui.dialog>
            @endif

            <x-ui.dialog model="statusOpen" title="Changer le statut du dossier">
                <form method="POST" action="{{ route('admin.dossiers.statut', $dossier) }}" class="space-y-4">
                    @csrf
                    <div class="space-y-1.5">
                        <label for="statut_modal" class="block text-sm font-medium text-foreground">
                            Nouveau statut <span class="text-destructive">*</span>
                        </label>
                        <select
                            id="statut_modal"
                            name="statut"
                            x-model="statusChoice"
                            class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                        >
                            @foreach (\App\Enums\DossierStatut::cases() as $statutCase)
                                <option value="{{ $statutCase->value }}">{{ $statutCase->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="statusChoice === 'refuse'" x-cloak class="space-y-1.5">
                        <label for="motif_statut_refus" class="block text-sm font-medium text-foreground">
                            Motif du refus <span class="text-destructive">*</span>
                        </label>
                        <textarea
                            id="motif_statut_refus"
                            name="motif_refus"
                            rows="3"
                            x-bind:required="statusChoice === 'refuse'"
                            placeholder="Obligatoire lors du passage au statut Refusé..."
                            class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-ui.button variant="outline" @click="statusOpen = false">Annuler</x-ui.button>
                        <x-ui.button type="submit" loadingText="Mise à jour...">Mettre à jour</x-ui.button>
                    </div>
                </form>
            </x-ui.dialog>

            <x-ui.dialog model="archiveOpen" title="Archiver le dossier {{ $dossier->numero }}">
                <form method="POST" action="{{ route('admin.dossiers.archiver', $dossier) }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-muted-foreground">
                        Aucune suppression définitive n'est effectuée : le dossier et son historique d'audit sont archivés (SoftDeletes).
                    </p>

                    <div class="space-y-1.5">
                        <label for="motif_archivage" class="block text-sm font-medium text-foreground">
                            Motif de l'archivage <span class="text-destructive">*</span>
                        </label>
                        <textarea
                            id="motif_archivage"
                            name="motif_archivage"
                            rows="3"
                            required
                            minlength="5"
                            placeholder="Précisez la raison de l'archivage (minimum 5 caractères)..."
                            class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-ui.button variant="outline" @click="archiveOpen = false">Annuler</x-ui.button>
                        <x-ui.button type="submit" variant="destructive" loadingText="Archivage...">Archiver le dossier</x-ui.button>
                    </div>
                </form>
            </x-ui.dialog>
        @endcan
    </div>

    @push('scripts')
        @vite(['resources/js/pages/dossier-show.js', 'resources/js/components/signature-pad.js'])
    @endpush
</x-admin-layout>