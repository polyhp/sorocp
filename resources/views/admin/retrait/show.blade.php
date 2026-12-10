<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Contrôle physique au Retrait • {{ $dossier->numero }}</h1>
                <p class="text-xs text-muted-foreground">
                    {{ $dossier->client?->nom_complet ?? 'Client' }} • Statut {{ $dossier->statut->label() }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button :href="route('admin.retrait.index')" variant="outline" size="sm">&larr; Liste Retrait</x-ui.button>
                <x-ui.button :href="route('admin.dossiers.show', $dossier)" variant="outline" size="sm">Fiche complète</x-ui.button>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-primary/20 bg-primary-soft px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif
        @if (session('warning'))
            <div role="alert" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-950">
                {{ session('warning') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-destructive/30 bg-destructive/10 px-4 py-3 text-xs font-medium text-destructive space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($bordereauDoc)
            <div class="rounded-2xl border border-primary/30 bg-primary-soft/50 p-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-primary">Bordereau de retrait PDF généré (v{{ $bordereauDoc->version }})</p>
                    <p class="text-[11px] font-mono text-muted-foreground">SHA-256 : {{ $bordereauDoc->sha256 }}</p>
                </div>
                <x-ui.button :href="route('admin.documents.show', $bordereauDoc)" target="_blank" variant="primary" size="sm">
                    Télécharger le bordereau de retrait PDF
                </x-ui.button>
            </div>
        @endif

        <!-- Données et photos enregistrées pour comparaison physique -->
        <x-ui.card>
            <x-slot:header>
                <h2 class="text-base font-bold text-foreground">Informations et photos enregistrées (à comparer avec la moto physique)</h2>
            </x-slot:header>

            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm mb-5">
                <div class="rounded-xl border border-border bg-surface p-3.5">
                    <dt class="text-xs text-muted-foreground">Modèle Thermique</dt>
                    <dd class="mt-1 font-bold text-foreground">{{ $dossier->motoThermiq?->modele ?? '—' }}</dd>
                </div>
                <div class="rounded-xl border border-border bg-surface p-3.5">
                    <dt class="text-xs text-muted-foreground">Plaque d'immatriculation</dt>
                    <dd class="mt-1 font-mono font-bold text-primary">{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</dd>
                </div>
                <div class="rounded-xl border border-border bg-surface p-3.5">
                    <dt class="text-xs text-muted-foreground">Numéro de châssis</dt>
                    <dd class="mt-1 font-mono font-bold text-foreground">{{ $dossier->motoThermiq?->numero_chassis ?? '—' }}</dd>
                </div>
                <div class="rounded-xl border border-border bg-surface p-3.5">
                    <dt class="text-xs text-muted-foreground">Droit taxi du client</dt>
                    <dd class="mt-1 font-bold text-foreground">{{ $dossier->client?->numero_droit_taxi ?: 'Non renseigné' }}</dd>
                    <dd class="mt-1 text-xs text-muted-foreground">
                        Expire le {{ $dossier->client?->date_expiration_droit_taxi?->format('d/m/Y') ?? 'date non renseignée' }}
                    </dd>
                    @if ($droitTaxiDoc)
                        <dd class="mt-2">
                            <a href="{{ route('admin.documents.show', $droitTaxiDoc) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-primary hover:underline">
                                Voir la photo du droit taxi
                            </a>
                        </dd>
                    @endif
                </div>
            </dl>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                @foreach ($motoDocs as $doc)
                    <a href="{{ route('admin.documents.show', $doc) }}" target="_blank" rel="noopener" class="rounded-xl border border-border bg-surface overflow-hidden block">
                        <img
                            src="{{ route('admin.documents.show', ['document' => $doc, 'vue' => 'miniature'], false) }}"
                            alt="{{ $doc->type->label() }}"
                            class="h-40 w-full object-cover"
                        >
                        <p class="p-2.5 text-xs font-semibold text-foreground">{{ $doc->type->label() }}</p>
                    </a>
                @endforeach
            </div>
        </x-ui.card>

        @if ($dossier->statut === \App\Enums\DossierStatut::Valide)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Valider conformité -> RETRAIT_FAIT + Bordereau PDF -->
                <x-ui.card>
                    <x-slot:header>
                        <h2 class="text-base font-bold text-primary">Conforme / Valider le retrait</h2>
                    </x-slot:header>
                    <form method="POST" action="{{ route('admin.retrait.valider', $dossier) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <div class="rounded-xl border border-border bg-surface p-3.5 space-y-2 text-xs">
                            <p class="font-bold text-foreground">Checklist de conformité physique *</p>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="checklist[plaque_conforme]" value="1" checked class="rounded border-border text-primary"> Plaque d'immatriculation identique</label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="checklist[chassis_conforme]" value="1" checked class="rounded border-border text-primary"> Numéro de châssis gravé conforme</label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="checklist[etat_general_ok]" value="1" checked class="rounded border-border text-primary"> État mécanique / cadre conforme</label>
                        </div>

                        <x-ui.mobile-photo-input
                            id="retrait_photos"
                            name="photos[]"
                            label="Photos de l'état de la moto au retrait"
                            :multiple="true"
                            :max-files="5"
                        />

                        <div>
                            <label for="retrait_avis" class="mb-1 block text-xs font-semibold text-muted-foreground">Avis du service Retrait</label>
                            <textarea id="retrait_avis" name="avis" rows="3" placeholder="Moto Thermique réceptionnée au parc, numéros conformes..." class="w-full rounded-xl border-border bg-surface text-sm"></textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-ui.signature-pad
                                name="signature_agent"
                                label="Signature de l'agent de retrait (optionnelle)"
                            />
                            <x-ui.signature-pad
                                name="signature_client"
                                label="Signature du client (optionnelle)"
                            />
                        </div>

                        <x-ui.button type="submit" variant="primary" size="md">
                            Conforme / Valider le retrait &amp; Générer Bordereau PDF
                        </x-ui.button>
                    </form>
                </x-ui.card>

                <!-- Signalement non conforme + Notification Validation -->
                <x-ui.card>
                    <x-slot:header>
                        <h2 class="text-base font-bold text-destructive">Signaler une non-conformité</h2>
                    </x-slot:header>
                    <form method="POST" action="{{ route('admin.retrait.non-conforme', $dossier) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <p class="text-xs text-muted-foreground">
                            En cas d'anomalie physique (châssis différent, fausse plaque, pièce manquante), signalez-la pour notifier immédiatement le rôle Validation.
                        </p>

                        <div>
                            <label for="nc_motif" class="mb-1 block text-xs font-semibold text-muted-foreground">Motif détaillé de non-conformité *</label>
                            <textarea id="nc_motif" name="motif" rows="4" required minlength="5" placeholder="Décrivez précisément l'écart ou l'anomalie constatée..." class="w-full rounded-xl border-border bg-surface text-sm"></textarea>
                        </div>

                        <x-ui.mobile-photo-input
                            id="nc_photos"
                            name="photos[]"
                            label="Photos justificatives (optionnel)"
                            :multiple="true"
                            :max-files="5"
                        />

                        <x-ui.button type="submit" variant="destructive" size="md">
                            Signaler non conforme &amp; Notifier la Validation
                        </x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endif
    </div>

    @push('scripts')
        @vite(['resources/js/components/signature-pad.js'])
    @endpush
</x-admin-layout>
