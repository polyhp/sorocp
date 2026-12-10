<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Inscription d'un client</h1>
            </div>

            @if ($dossier)
                <div class="flex items-center gap-2">
                    <x-ui.badge variant="primary">{{ $dossier->numero }}</x-ui.badge>
                    <x-ui.badge variant="soft">{{ $dossier->statut->label() }}</x-ui.badge>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-xl bg-primary-soft border border-primary/20 px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl bg-destructive/10 border border-destructive/20 px-4 py-3 text-sm font-medium text-destructive">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-destructive/10 border border-destructive/20 px-4 py-3 text-sm text-destructive space-y-1">
                <p class="font-semibold">Veuillez corriger les erreurs suivantes avant de continuer :</p>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Barre de progression en 6 étapes -->
        <x-ui.card padding="p-4 sm:p-5">
            @php
                $progressPercent = (int) round(($currentStep / count($steps)) * 100);
            @endphp

            <div class="flex items-center justify-between text-xs font-semibold text-muted-foreground mb-2">
                <span>Étape {{ $currentStep }} sur {{ count($steps) }} : <span class="text-foreground">{{ $steps[$currentStep] }}</span></span>
                <span class="text-primary">{{ $progressPercent }} %</span>
            </div>

            <div class="w-full h-2 rounded-full bg-background border border-border overflow-hidden mb-4">
                <div class="h-full bg-primary transition-all duration-300" style="width: {{ $progressPercent }}%"></div>
            </div>

            <nav aria-label="Étapes d'inscription" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                @foreach ($steps as $stepNumber => $stepLabel)
                    @php
                        $isCurrent = $stepNumber === $currentStep;
                        $isCompleted = $stepNumber < $maxReachableStep || ($dossier && $stepNumber < $currentStep);
                        $isReachable = $dossier !== null && $stepNumber <= $maxReachableStep;
                    @endphp

                    @if ($isReachable)
                        <a
                            href="{{ route('admin.clients.inscription', ['dossier' => $dossier, 'step' => $stepNumber]) }}"
                            class="flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition {{ $isCurrent ? 'border-primary bg-primary text-white shadow-sm' : ($isCompleted ? 'border-primary/30 bg-primary-soft/60 text-primary hover:bg-primary-soft' : 'border-border bg-background text-foreground hover:border-brand') }}"
                        >
                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $isCurrent ? 'bg-white/20 text-white' : 'bg-primary text-white' }}">
                                {{ $stepNumber }}
                            </span>
                            <span class="truncate">{{ $stepLabel }}</span>
                        </a>
                    @else
                        <div class="flex items-center gap-2 rounded-xl border border-border bg-background/60 px-3 py-2 text-xs font-medium text-muted-foreground opacity-70">
                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-border text-[11px] font-bold text-muted-foreground">
                                {{ $stepNumber }}
                            </span>
                            <span class="truncate">{{ $stepLabel }}</span>
                        </div>
                    @endif
                @endforeach
            </nav>
        </x-ui.card>

        <!-- Étape 1 : Éligibilité -->
        @if ($currentStep === 1)
            @php
                $hasThermiq = old('possede_moto_thermiq', $dossier ? ($dossier->possede_moto_thermiq ? '1' : '0') : '');
                $hasTaxi = old('a_droit_taxi', $dossier ? ($dossier->a_droit_taxi ? '1' : '0') : '');
            @endphp

            <x-ui.card>
                <x-slot name="header">
                    <div>
                        <h2 class="text-base font-bold text-foreground">Étape 1 — Vérification d'éligibilité</h2>

                    </div>
                </x-slot>

                <form
                    method="POST"
                    action="{{ route('admin.clients.inscription.step1', ['dossier' => $dossier]) }}"
                    x-data="{
                        possedeMoto: @js((string) $hasThermiq),
                        aDroitTaxi: @js((string) $hasTaxi),
                    }"
                    class="space-y-6"
                >
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-2xl border border-border bg-background p-4 space-y-3">
                            <p class="text-sm font-semibold text-foreground">
                                1. Le client possède-t-il une moto à remettre ?
                            </p>
                            <div class="flex items-center gap-4">
                                <label class="inline-flex items-center gap-2 text-sm text-foreground cursor-pointer">
                                    <input type="radio" name="possede_moto_thermiq" value="1" x-model="possedeMoto" class="text-primary focus:ring-brand">
                                    <span>Oui</span>
                                </label>
                                <label class="inline-flex items-center gap-2 text-sm text-foreground cursor-pointer">
                                    <input type="radio" name="possede_moto_thermiq" value="0" x-model="possedeMoto" class="text-destructive focus:ring-destructive">
                                    <span>Non</span>
                                </label>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-border bg-background p-4 space-y-3">
                            <p class="text-sm font-semibold text-foreground">
                                2. Le client est-il zémidjan (titulaire du droit taxi) ?
                            </p>
                            <div class="flex items-center gap-4">
                                <label class="inline-flex items-center gap-2 text-sm text-foreground cursor-pointer">
                                    <input type="radio" name="a_droit_taxi" value="1" x-model="aDroitTaxi" class="text-primary focus:ring-brand">
                                    <span>Oui</span>
                                </label>
                                <label class="inline-flex items-center gap-2 text-sm text-foreground cursor-pointer">
                                    <input type="radio" name="a_droit_taxi" value="0" x-model="aDroitTaxi" class="text-destructive focus:ring-destructive">
                                    <span>Non</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-border">
                        <x-ui.button variant="outline" :href="route('admin.dossiers.index')">
                            Annuler
                        </x-ui.button>

                        <x-ui.button
                            type="submit"
                        >
                            Enregistrer et continuer
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <!-- Étape 2 : Client -->
        @if ($currentStep === 2 && $dossier)
            <x-ui.card>
                <x-slot name="header">
                    <div>
                        <h2 class="text-base font-bold text-foreground">Étape 2 — Informations et pièces du client</h2>
                        <p class="text-xs text-muted-foreground">
                            Le numéro CIP et le téléphone sont contrôlés contre les doublons lorsqu'ils sont renseignés.
                        </p>
                    </div>
                </x-slot>

                <form
                    method="POST"
                    action="{{ route('admin.clients.inscription.step2', $dossier) }}"
                    enctype="multipart/form-data"
                    class="space-y-6"
                >
                    @csrf

                    @include('admin.clients.partials._step2_client', [
                        'dossier' => $dossier,
                        'minimumAge' => $minimumAge,
                    ])

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border">
                        <x-ui.button variant="outline" :href="route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 1])">
                            Précédent
                        </x-ui.button>

                        <x-ui.button type="submit">
                            Enregistrer en brouillon et continuer
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <!-- Étape 3 : Garant -->
        @if ($currentStep === 3 && $dossier)
            <x-ui.card>
                <x-slot name="header">
                    <div>
                        <h2 class="text-base font-bold text-foreground">Étape 3 — Informations et pièces du garant</h2>
                        <p class="text-xs text-muted-foreground">
                            Si renseigné, le garant doit être majeur et son CIP distinct de celui du client.
                        </p>
                    </div>
                </x-slot>

                <form
                    method="POST"
                    action="{{ route('admin.clients.inscription.step3', $dossier) }}"
                    enctype="multipart/form-data"
                    class="space-y-6"
                >
                    @csrf

                    @include('admin.clients.partials._step3_garant', [
                        'dossier' => $dossier,
                        'minimumAge' => $minimumAge,
                    ])

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border">
                        <x-ui.button variant="outline" :href="route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 2])">
                            Précédent
                        </x-ui.button>

                        <x-ui.button type="submit">
                            Enregistrer en brouillon et continuer
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <!-- Étape 4 : Moto Thermique -->
        @if ($currentStep === 4 && $dossier)
            <x-ui.card>
                <x-slot name="header">
                    <div>
                        <h2 class="text-base font-bold text-foreground">Étape 4 — Moto Thermique à remettre</h2>
                        <p class="text-xs text-muted-foreground">
                            Les justificatifs complémentaires s'affichent automatiquement si la moto est de deuxième main.
                        </p>
                    </div>
                </x-slot>

                <form
                    method="POST"
                    action="{{ route('admin.clients.inscription.step4', $dossier) }}"
                    enctype="multipart/form-data"
                    class="space-y-6"
                >
                    @csrf

                    @include('admin.clients.partials._step4_moto', [
                        'dossier' => $dossier,
                    ])

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border">
                        <x-ui.button variant="outline" :href="route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 3])">
                            Précédent
                        </x-ui.button>

                        <x-ui.button type="submit">
                            Enregistrer en brouillon et continuer
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <!-- Étape 5 : Contrat -->
        @if ($currentStep === 5 && $dossier)
            <x-ui.card>
                <x-slot name="header">
                    <div>
                        <h2 class="text-base font-bold text-foreground">Étape 5 — Paramètres du contrat de leasing</h2>
                        <p class="text-xs text-muted-foreground">
                            Le tarif journalier actuel est figé au moment de la signature ; les dimanches ne sont pas facturés.
                        </p>
                    </div>
                </x-slot>

                <form
                    method="POST"
                    action="{{ route('admin.clients.inscription.step5', $dossier) }}"
                    class="space-y-6"
                >
                    @csrf

                    @include('admin.clients.partials._step5_contract', [
                        'dossier' => $dossier,
                        'contractTypes' => $contractTypes,
                        'defaultSignatureDate' => $defaultSignatureDate,
                        'defaultStartDate' => $defaultStartDate,
                        'hasPayments' => false,
                    ])

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border">
                        <x-ui.button variant="outline" :href="route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 4])">
                            Précédent
                        </x-ui.button>

                        <x-ui.button type="submit">
                            Enregistrer en brouillon et voir le récapitulatif
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <!-- Étape 6 : Récapitulatif et soumission -->
        @if ($currentStep === 6 && $dossier)
            <div class="space-y-6">
                @if ($missingDocuments !== [])
                    <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 space-y-2">
                        <p class="text-sm font-bold text-amber-950">Pièces à compléter plus tard ({{ count($missingDocuments) }})</p>
                        <ul class="list-disc list-inside text-xs text-destructive space-y-1">
                            @foreach ($missingDocuments as $docLabel)
                                <li>{{ $docLabel }}</li>
                            @endforeach
                        </ul>
                        <p class="text-xs text-muted-foreground pt-1">
                            Le dossier sera enregistré dans la liste des incomplets. Aucune visite ne peut être effectuée tant que ces pièces ne sont pas ajoutées. Il passera automatiquement en Brouillon à la réception de toutes les pièces obligatoires.
                        </p>
                    </div>
                @else
                    <div class="rounded-2xl border border-primary/20 bg-primary-soft p-4 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-primary">Dossier prêt à être enregistré</p>
                            <p class="text-xs text-foreground">
                                Le dossier peut être enregistré comme Brouillon et affecté à un agent Visite.
                            </p>
                        </div>
                        <x-ui.badge variant="soft">Dossier complet</x-ui.badge>
                    </div>
                @endif

                @if ($missingDocuments === [])
                    <x-ui.card>
                        <x-slot:header>
                            <h2 class="text-sm font-bold text-foreground">Affectation de la visite</h2>
                        </x-slot:header>
                        <div class="space-y-2">
                            <label for="visite_agent_id" class="block text-sm font-medium text-foreground">
                                Agent Visite (facultatif)
                            </label>
                            <select
                                id="visite_agent_id"
                                name="visite_agent_id"
                                form="inscription-submit-form"
                                class="w-full rounded-xl border-border bg-background text-sm text-foreground"
                            >
                                <option value="">Aucun agent — dossier Brouillon non affecté</option>
                                @foreach ($visiteurs as $visiteur)
                                    <option value="{{ $visiteur->id }}" @selected((string) old('visite_agent_id', $dossier->visite_agent_id) === (string) $visiteur->id)>
                                        {{ $visiteur->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('visite_agent_id')
                                <p class="text-xs font-medium text-destructive">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-ui.card>
                @else
                    <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-950">
                        Toutes les pièces obligatoires doivent être jointes avant toute affectation à un agent Visite.
                    </div>
                @endif

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <x-ui.card>
                        <x-slot name="header">
                            <div class="flex items-center justify-between">
                                <h2 class="text-sm font-bold text-foreground">Client</h2>
                                <a href="{{ route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 2]) }}" class="text-xs font-semibold text-primary hover:underline">Modifier</a>
                            </div>
                        </x-slot>

                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-muted-foreground">Nom & Prénoms</dt>
                                <dd class="font-semibold text-foreground">{{ $dossier->client?->nom_complet }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Date de naissance</dt>
                                <dd class="text-foreground">{{ $dossier->client?->date_naissance?->format('d/m/Y') }} ({{ $dossier->client?->age }} ans)</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Téléphone</dt>
                                <dd class="text-foreground">{{ $dossier->client?->telephone }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">N° Droit taxi</dt>
                                <dd class="font-medium text-foreground">{{ $dossier->client?->numero_droit_taxi ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Expiration du droit taxi</dt>
                                <dd class="font-medium text-foreground">{{ $dossier->client?->date_expiration_droit_taxi?->format('d/m/Y') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">N° CIP</dt>
                                <dd class="font-medium text-foreground">{{ $dossier->client?->cip }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Adresse</dt>
                                <dd class="text-foreground">{{ $dossier->client?->adresse }}</dd>
                            </div>
                        </dl>
                    </x-ui.card>

                    <x-ui.card>
                        <x-slot name="header">
                            <div class="flex items-center justify-between">
                                <h2 class="text-sm font-bold text-foreground">Garant</h2>
                                <a href="{{ route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 3]) }}" class="text-xs font-semibold text-primary hover:underline">Modifier</a>
                            </div>
                        </x-slot>

                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-muted-foreground">Nom & Prénoms</dt>
                                <dd class="font-semibold text-foreground">{{ $dossier->garant?->nom_complet }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Lien avec le client</dt>
                                <dd class="font-medium text-foreground">{{ $dossier->garant?->lien_avec_client }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Téléphone</dt>
                                <dd class="text-foreground">{{ $dossier->garant?->telephone }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">N° CIP</dt>
                                <dd class="text-foreground">{{ $dossier->garant?->cip }}</dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-xs text-muted-foreground">Adresse</dt>
                                <dd class="text-foreground">{{ $dossier->garant?->adresse }}</dd>
                            </div>
                        </dl>
                    </x-ui.card>

                    <x-ui.card>
                        <x-slot name="header">
                            <div class="flex items-center justify-between">
                                <h2 class="text-sm font-bold text-foreground">Moto Thermique</h2>
                                <a href="{{ route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 4]) }}" class="text-xs font-semibold text-primary hover:underline">Modifier</a>
                            </div>
                        </x-slot>

                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-muted-foreground">Modèle</dt>
                                <dd class="font-semibold text-foreground">{{ $dossier->motoThermiq?->modele }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Immatriculation</dt>
                                <dd class="font-semibold text-foreground">{{ $dossier->motoThermiq?->immatriculation }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">État</dt>
                                <dd class="text-foreground">{{ $dossier->motoThermiq?->etat_acquisition === 'deuxieme_main' ? 'Deuxième main' : 'Première main' }}</dd>
                            </div>
                            @if ($dossier->motoThermiq?->carte_grise_ancien_proprietaire)
                                <div>
                                    <dt class="text-xs text-muted-foreground">Ancien propriétaire (carte grise)</dt>
                                    <dd class="text-foreground">{{ $dossier->motoThermiq?->nom_ancien_proprietaire }}</dd>
                                </div>
                            @endif
                        </dl>
                    </x-ui.card>

                    <x-ui.card>
                        <x-slot name="header">
                            <div class="flex items-center justify-between">
                                <h2 class="text-sm font-bold text-foreground">Contrat retenu</h2>
                                <a href="{{ route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 5]) }}" class="text-xs font-semibold text-primary hover:underline">Modifier</a>
                            </div>
                        </x-slot>

                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-muted-foreground">Formule</dt>
                                <dd class="font-semibold text-foreground">{{ $dossier->contractType?->libelle }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Prix journalier figé</dt>
                                <dd class="font-semibold text-primary">{{ number_format((int) $dossier->prix_journalier_fige, 0, ',', ' ') }} FCFA</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Acompte</dt>
                                <dd class="text-foreground">{{ number_format((int) $dossier->acompte, 0, ',', ' ') }} FCFA</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Montant total</dt>
                                <dd class="font-bold text-foreground">{{ number_format((int) $dossier->montant_total, 0, ',', ' ') }} FCFA</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Date de signature</dt>
                                <dd class="text-foreground">{{ $dossier->date_signature?->format('d/m/Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Début / 1er jour payant</dt>
                                <dd class="text-foreground">
                                    {{ $dossier->date_debut?->format('d/m/Y') }}
                                    <span class="text-xs text-muted-foreground">(1er paiement : {{ \Carbon\Carbon::parse($firstPayingDay)->format('d/m/Y') }})</span>
                                </dd>
                            </div>
                        </dl>
                    </x-ui.card>
                </div>

                <x-ui.card>
                    <x-slot name="header">
                        <h2 class="text-sm font-bold text-foreground">Pièces justificatives enregistrées ({{ $dossier->activeDocuments->count() }})</h2>
                    </x-slot>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach ($dossier->activeDocuments as $doc)
                            @php $isPdf = strtolower((string) $doc->format) === 'pdf'; @endphp
                            <div class="flex items-center justify-between gap-2.5 rounded-xl border border-border bg-surface px-3.5 py-2.5 text-xs">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if (auth()->user()?->can('clients.documents.voir') && ! $isPdf)
                                        <button
                                            type="button"
                                            data-viewer-trigger
                                            data-viewer-url="{{ route('admin.documents.show', $doc, false) }}"
                                            data-viewer-title="{{ $doc->type->label() }}"
                                            data-viewer-pdf="0"
                                            class="h-10 w-10 rounded-lg overflow-hidden border border-border shrink-0 hover:opacity-85 transition"
                                            title="Agrandir"
                                        >
                                            <img
                                                src="{{ route('admin.documents.show', ['document' => $doc, 'vue' => 'miniature'], false) }}"
                                                alt="{{ $doc->type->label() }}"
                                                loading="lazy"
                                                decoding="async"
                                                class="h-full w-full object-cover"
                                            >
                                        </button>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-foreground truncate">{{ $doc->type->label() }}</p>
                                        <p class="text-muted-foreground uppercase">{{ $doc->format }} • {{ number_format((int) ceil($doc->taille_octets / 1024), 0, ',', ' ') }} Ko</p>
                                    </div>
                                </div>
                                @can('clients.documents.voir')
                                    <button
                                        type="button"
                                        data-viewer-trigger
                                        data-viewer-url="{{ route('admin.documents.show', $doc, false) }}"
                                        data-viewer-title="{{ $doc->type->label() }}"
                                        data-viewer-pdf="{{ $isPdf ? '1' : '0' }}"
                                        class="shrink-0 font-semibold text-primary hover:underline"
                                    >
                                        Agrandir
                                    </button>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>

                <form id="inscription-submit-form" method="POST" action="{{ route('admin.clients.inscription.submit', $dossier) }}" class="space-y-4">
                    @csrf

                    <x-ui.card>
                        <x-slot:header>
                            <div>
                                <h2 class="text-base font-bold text-foreground">Avis de l'Accueil &amp; enregistrement du dossier</h2>
                                <p class="text-xs text-muted-foreground">
                                    Le statut dépend des pièces jointes : les dossiers complets sont enregistrés en <strong>Brouillon</strong>, les dossiers incomplets en <strong>Incomplet</strong>.
                                </p>
                            </div>
                        </x-slot:header>

                        <div class="space-y-1.5">
                            <label for="avis_accueil" class="block text-sm font-medium text-foreground">
                                Avis de l'Accueil (observations initiales)
                            </label>
                            <textarea
                                id="avis_accueil"
                                name="avis_accueil"
                                rows="3"
                                maxlength="2000"
                                placeholder="Notez vos observations d'accueil (comportement, complétude des originaux, disponibilité pour visite à domicile)..."
                                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                            >{{ old('avis_accueil') }}</textarea>
                            @error('avis_accueil')
                                <p class="text-xs font-medium text-destructive">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-ui.card>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-ui.button variant="outline" :href="route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 5])">
                            Précédent
                        </x-ui.button>

                        <x-ui.button
                            type="submit"
                            size="lg"
                            loadingText="Enregistrement..."
                        >
                            Enregistrer le dossier incomplet
                        </x-ui.button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-admin-layout>
