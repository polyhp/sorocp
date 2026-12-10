<div class="space-y-6">
    <!-- En-tête progression & statut auto-sauvegarde -->
    <div class="rounded-2xl border border-border bg-background p-4 sm:p-5 shadow-soft space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">
                    Module ACCUEIL • Étape {{ $step }} / 6
                </p>
                <h2 class="text-base sm:text-lg font-bold text-foreground">
                    {{ $steps[$step] ?? 'Inscription client' }}
                    @if ($dossierNumero)
                        <span class="ml-2 inline-flex rounded-full bg-primary-soft px-2.5 py-0.5 text-xs font-mono font-bold text-primary">
                            {{ $dossierNumero }} • BROUILLON
                        </span>
                    @endif
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($lastSavedAt)
                    <span class="text-xs text-muted-foreground">Brouillon sauvegardé à {{ $lastSavedAt }}</span>
                @endif
                <button
                    type="button"
                    wire:click="autoSaveDraft"
                    class="inline-flex items-center rounded-full border border-border bg-surface px-3.5 py-1.5 text-xs font-semibold text-foreground hover:bg-primary-soft hover:text-primary transition"
                >
                    Sauvegarder le brouillon
                </button>
            </div>
        </div>

        <!-- Stepper 6 étapes -->
        <nav aria-label="Progression de l'inscription" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
            @foreach ($steps as $num => $label)
                <button
                    type="button"
                    wire:click="goToStep({{ $num }})"
                    class="flex items-center gap-2 rounded-xl border px-3 py-2 text-left text-xs font-semibold transition {{ $step === $num ? 'border-primary bg-primary text-white shadow-sm' : ($num < $step ? 'border-primary/30 bg-primary-soft/60 text-primary' : 'border-border bg-surface text-muted-foreground hover:text-foreground') }}"
                >
                    <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $step === $num ? 'bg-white text-primary' : 'bg-background text-foreground' }}">
                        {{ $num }}
                    </span>
                    <span class="truncate">{{ $label }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-destructive/30 bg-destructive/10 p-4 text-xs font-medium text-destructive space-y-1">
            <p class="font-bold">Veuillez corriger les points suivants :</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Contenu de l'étape active -->
    <div class="rounded-2xl border border-border bg-background p-4 sm:p-6 shadow-soft space-y-6">
        @if ($step === 1)
            <!-- ÉTAPE 1 : Identité du client + Droit taxi -->
            <div class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 rounded-xl border border-border bg-surface p-4">
                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-foreground cursor-pointer">
                        <input type="checkbox" wire:model.live="possede_moto_thermiq" class="rounded border-border text-primary focus:ring-primary">
                        <span>Le client possède une moto Thermique</span>
                    </label>
                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-foreground cursor-pointer">
                        <input type="checkbox" wire:model.live="a_droit_taxi" class="rounded border-border text-primary focus:ring-primary">
                        <span>Le client détient un droit taxi</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="client_nom" class="mb-1 block text-xs font-semibold text-muted-foreground">Nom</label>
                        <input id="client_nom" type="text" wire:model.blur="nom" wire:change="autoSaveDraft" placeholder="Ex: HOUNSOU" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('nom') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="client_prenom" class="mb-1 block text-xs font-semibold text-muted-foreground">Prénoms</label>
                        <input id="client_prenom" type="text" wire:model.blur="prenom" placeholder="Ex: Koffi Jean" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('prenom') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="client_dob" class="mb-1 block text-xs font-semibold text-muted-foreground">Date de naissance (min. {{ $minimumAge }} ans si renseignée)</label>
                        <input id="client_dob" type="date" wire:model.blur="date_naissance" max="{{ now()->subYears($minimumAge)->toDateString() }}" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('date_naissance') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="client_tel" class="mb-1 block text-xs font-semibold text-muted-foreground">Téléphone (contrôle doublon en temps réel)</label>
                        <input id="client_tel" type="text" wire:model.live.debounce.400ms="telephone" placeholder="Ex: +229 01 97 00 00 01" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('telephone') <p class="mt-1 text-xs font-semibold text-destructive">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="client_cip" class="mb-1 block text-xs font-semibold text-muted-foreground">Numéro CIP</label>
                        <input id="client_cip" type="text" wire:model.live.debounce.400ms="cip" placeholder="Numéro CIP unique" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('cip') <p class="mt-1 text-xs font-semibold text-destructive">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="client_taxi_num" class="mb-1 block text-xs font-semibold text-muted-foreground">Numéro du droit taxi</label>
                        <input id="client_taxi_num" type="text" wire:model.blur="numero_droit_taxi" placeholder="Ex: TAXI-COT-2026-001" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('numero_droit_taxi') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="client_taxi_expiry" class="mb-1 block text-xs font-semibold text-muted-foreground">Date d'expiration du droit taxi</label>
                        <input id="client_taxi_expiry" type="date" wire:model.blur="date_expiration_droit_taxi" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('date_expiration_droit_taxi') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="client_adresse" class="mb-1 block text-xs font-semibold text-muted-foreground">Adresse (la localisation précise sera définie par l'agent Visite)</label>
                        <input id="client_adresse" type="text" wire:model.blur="adresse" placeholder="Quartier, maison, commune..." class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('adresse') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-border">
                    @include('livewire.partials.upload-field', [
                        'property' => 'droitTaxiFile',
                        'label' => 'Photo du droit taxi du client',
                        'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::DroitTaxi->value),
                        'file' => $droitTaxiFile,
                        'required' => false,
                    ])
                    @include('livewire.partials.upload-field', [
                        'property' => 'photoClientFile',
                        'label' => 'Photo complète du client',
                        'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::PhotoClient->value),
                        'file' => $photoClientFile,
                        'required' => false,
                    ])
                    @include('livewire.partials.upload-field', [
                        'property' => 'cipRectoFile',
                        'label' => 'Photo CIP du client',
                        'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::CipClientRecto->value) ?? $activeDocs->get(\App\Enums\DocumentType::CipClient->value),
                        'file' => $cipRectoFile,
                        'required' => false,
                    ])
                </div>
            </div>
        @elseif ($step === 2)
            <div wire:key="wizard-step-2-client-location-note" class="rounded-xl border border-primary/20 bg-primary-soft/50 p-4 text-sm text-foreground">
                La localisation précise du domicile ne se renseigne pas pendant l'inscription. L'agent Visite l'ajoutera lors de son déplacement chez le client.
            </div>
        @elseif ($step === 3)
            <!-- ÉTAPE 3 : Garant -->
            <div class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="garant_nom" class="mb-1 block text-xs font-semibold text-muted-foreground">Nom du garant</label>
                        <input id="garant_nom" type="text" wire:model.blur="garant_nom" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('garant_nom') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="garant_prenom" class="mb-1 block text-xs font-semibold text-muted-foreground">Prénoms du garant</label>
                        <input id="garant_prenom" type="text" wire:model.blur="garant_prenom" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('garant_prenom') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="garant_dob" class="mb-1 block text-xs font-semibold text-muted-foreground">Date de naissance (min. {{ $minimumAge }} ans si renseignée)</label>
                        <input id="garant_dob" type="date" wire:model.blur="garant_date_naissance" max="{{ now()->subYears($minimumAge)->toDateString() }}" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('garant_date_naissance') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="garant_tel" class="mb-1 block text-xs font-semibold text-muted-foreground">Téléphone du garant</label>
                        <input id="garant_tel" type="text" wire:model.blur="garant_telephone" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('garant_telephone') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="garant_lien" class="mb-1 block text-xs font-semibold text-muted-foreground">Lien avec le client</label>
                        <input id="garant_lien" type="text" wire:model.blur="garant_lien_avec_client" placeholder="Ex: Frère, Oncle, Collègue..." class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('garant_lien_avec_client') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="garant_profession" class="mb-1 block text-xs font-semibold text-muted-foreground">Profession</label>
                        <input id="garant_profession" type="text" wire:model.blur="garant_profession" placeholder="Ex: Commerçant, Artisan..." class="w-full rounded-xl border-border bg-surface text-sm">
                    </div>
                    <div>
                        <label for="garant_cip" class="mb-1 block text-xs font-semibold text-muted-foreground">Numéro CIP du garant</label>
                        <input id="garant_cip" type="text" wire:model.live.debounce.400ms="garant_cip" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('garant_cip') <p class="mt-1 text-xs font-semibold text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="garant_travail" class="mb-1 block text-xs font-semibold text-muted-foreground">Lieu de travail (optionnel)</label>
                        <input id="garant_travail" type="text" wire:model.blur="garant_lieu_travail" placeholder="Ex: Marché Dantokpa..." class="w-full rounded-xl border-border bg-surface text-sm">
                    </div>

                    <div class="md:col-span-2 rounded-xl border border-border bg-surface p-3.5">
                        <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-foreground cursor-pointer">
                            <input type="checkbox" wire:model.live="sameAsClientAddress" class="rounded border-border text-primary focus:ring-primary">
                            <span>Même adresse que le client</span>
                        </label>
                    </div>

                    <div class="md:col-span-2">
                        <label for="garant_adresse" class="mb-1 block text-xs font-semibold text-muted-foreground">Adresse du domicile du garant {{ $sameAsClientAddress ? '(copiée du client)' : '' }}</label>
                        <input id="garant_adresse" type="text" wire:model.blur="garant_adresse" @disabled($sameAsClientAddress) class="w-full rounded-xl border-border bg-surface text-sm disabled:opacity-60">
                        @error('garant_adresse') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-border">
                    @include('livewire.partials.upload-field', [
                        'property' => 'cipGarantFile',
                        'label' => 'Photo de la pièce d\'identité (CIP) du garant',
                        'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::CipGarant->value),
                        'file' => $cipGarantFile,
                        'required' => false,
                    ])
                    @include('livewire.partials.upload-field', [
                        'property' => 'photoGarantFile',
                        'label' => 'Photo complète du garant',
                        'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::PhotoGarant->value),
                        'file' => $photoGarantFile,
                        'required' => false,
                    ])
                </div>

            </div>
        @elseif ($step === 4)
            <!-- ÉTAPE 4 : Moto Thermique & Formule de contrat -->
            <div class="space-y-5" @if ($ocrStatus === 'pending') wire:poll.2s="pollCarteGriseOcr" @endif>
                @if ($ocrStatus !== 'idle')
                    <div
                        role="status"
                        class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-3 text-xs font-medium {{ match ($ocrStatus) {
                            'pending' => 'border-primary/30 bg-primary-soft/60 text-primary',
                            'completed' => 'border-amber-300 bg-amber-50 text-amber-950',
                            'rate_limited', 'failed', 'unavailable' => 'border-border bg-surface text-muted-foreground',
                            default => 'border-border bg-surface text-foreground',
                        } }}"
                    >
                        <span>
                            @if ($ocrStatus === 'pending')
                                ⏳ {{ $ocrMessage ?: 'Extraction OCR Gemini Vision en cours...' }}
                            @else
                                {{ $ocrMessage }}
                            @endif
                        </span>

                        @if ($ocrStatus === 'pending')
                            <span class="text-[11px] font-semibold">Le formulaire reste modifiable</span>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="moto_modele" class="mb-1 block text-xs font-semibold text-muted-foreground">Modèle moto Thermique</label>
                        <input id="moto_modele" type="text" wire:model.blur="modele" class="w-full rounded-xl border-border bg-surface text-sm">
                        @error('modele') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label for="moto_immat" class="block text-xs font-semibold text-muted-foreground">Plaque d'immatriculation (unicité temps réel)</label>
                            @if ($immatriculationNeedsVerification)
                                <button
                                    type="button"
                                    wire:click="confirmOcrField('immatriculation')"
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900 hover:bg-amber-200 transition"
                                    title="Valeur pré-remplie par OCR — cliquez pour marquer comme vérifiée"
                                >
                                    <span>À vérifier</span>
                                    <span class="underline">OK</span>
                                </button>
                            @endif
                        </div>
                        <input id="moto_immat" type="text" wire:model.live.debounce.400ms="immatriculation" placeholder="Ex: BJ-1234-RB" class="w-full rounded-xl border-border bg-surface text-sm uppercase font-mono {{ $immatriculationNeedsVerification ? 'border-amber-400 ring-1 ring-amber-300' : '' }}">
                        @error('immatriculation') <p class="mt-1 text-xs font-semibold text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label for="moto_chassis" class="block text-xs font-semibold text-muted-foreground">Numéro de châssis (unicité temps réel)</label>
                            @if ($numeroChassisNeedsVerification)
                                <button
                                    type="button"
                                    wire:click="confirmOcrField('numero_chassis')"
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900 hover:bg-amber-200 transition"
                                    title="Valeur pré-remplie par OCR — cliquez pour marquer comme vérifiée"
                                >
                                    <span>À vérifier</span>
                                    <span class="underline">OK</span>
                                </button>
                            @endif
                        </div>
                        <input id="moto_chassis" type="text" wire:model.live.debounce.400ms="numero_chassis" placeholder="Ex: MD2A11CY..." class="w-full rounded-xl border-border bg-surface text-sm uppercase font-mono {{ $numeroChassisNeedsVerification ? 'border-amber-400 ring-1 ring-amber-300' : '' }}">
                        @error('numero_chassis') <p class="mt-1 text-xs font-semibold text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="moto_etat" class="mb-1 block text-xs font-semibold text-muted-foreground">État d'acquisition</label>
                        <select id="moto_etat" wire:model.live="etat_acquisition" class="w-full rounded-xl border-border bg-surface text-sm">
                            <option value="premiere_main">Première main (neuve / 1er propriétaire)</option>
                            <option value="deuxieme_main">Deuxième main (occasion)</option>
                        </select>
                    </div>

                    @if ($etat_acquisition === 'deuxieme_main')
                        <div class="md:col-span-2 rounded-xl border border-border bg-surface p-3.5 space-y-3">
                            <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-foreground cursor-pointer">
                                <input type="checkbox" wire:model.live="carte_grise_ancien_proprietaire" class="rounded border-border text-primary focus:ring-primary">
                                <span>Carte grise encore au nom de l'ancien propriétaire</span>
                            </label>
                            @if ($carte_grise_ancien_proprietaire)
                                <div>
                                    <label for="nom_ancien" class="mb-1 block text-xs font-semibold text-muted-foreground">Nom complet de l'ancien propriétaire</label>
                                    <input id="nom_ancien" type="text" wire:model.blur="nom_ancien_proprietaire" class="w-full rounded-xl border-border bg-background text-sm">
                                    @error('nom_ancien_proprietaire') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-border">
                    <div class="space-y-2">
                        @include('livewire.partials.upload-field', [
                            'property' => 'carteGriseFile',
                            'label' => 'Photo de la carte grise (lecture OCR automatique)',
                            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::CarteGrise->value),
                            'file' => $carteGriseFile,
                            'required' => false,
                        ])
                        @if ($activeDocs->has(\App\Enums\DocumentType::CarteGrise->value))
                            <button
                                type="button"
                                wire:click="runCarteGriseOcrFromExisting"
                                class="inline-flex items-center rounded-full border border-border bg-surface px-3 py-1 text-[11px] font-semibold text-primary hover:bg-primary-soft transition"
                            >
                                Relancer l'extraction OCR sur la carte grise
                            </button>
                        @endif
                    </div>
                    @include('livewire.partials.upload-field', [
                        'property' => 'photoMotoThermiqFile',
                        'label' => 'Photo de la moto Thermiq',
                        'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::PhotoMotoThermiq->value),
                        'file' => $photoMotoThermiqFile,
                        'required' => false,
                    ])

                    @if ($etat_acquisition === 'deuxieme_main')
                        @include('livewire.partials.upload-field', [
                            'property' => 'conventionVenteFile',
                            'label' => 'Convention de vente (2ème main)',
                            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::ConventionVente->value),
                            'file' => $conventionVenteFile,
                            'required' => false,
                            'accept' => 'image/*,application/pdf',
                        ])
                        @include('livewire.partials.upload-field', [
                            'property' => 'cipAncienProprietaireFile',
                            'label' => 'Photo du CIP de l\'ancien propriétaire',
                            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::CipAncienProprietaire->value),
                            'file' => $cipAncienProprietaireFile,
                            'required' => false,
                            'accept' => 'image/*',
                        ])
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-4 border-t border-border">
                    <div class="md:col-span-2">
                        <label for="contract_type_id" class="mb-1 block text-xs font-semibold text-muted-foreground">Formule de contrat</label>
                        <select id="contract_type_id" wire:model.live="contract_type_id" class="w-full rounded-xl border-border bg-surface text-sm">
                            @foreach ($contractTypes as $ct)
                                <option value="{{ $ct->id }}">{{ $ct->libelle }} — {{ number_format($ct->prix_journalier_actuel, 0, ',', ' ') }} FCFA/j</option>
                            @endforeach
                        </select>
                        @error('contract_type_id') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="acompte" class="mb-1 block text-xs font-semibold text-muted-foreground">Acompte (FCFA)</label>
                        <input id="acompte" type="number" min="0" wire:model.blur="acompte" class="w-full rounded-xl border-border bg-surface text-sm">
                    </div>
                    <div>
                        <label for="date_signature" class="mb-1 block text-xs font-semibold text-muted-foreground">Date signature prévue</label>
                        <input id="date_signature" type="date" wire:model.blur="date_signature" class="w-full rounded-xl border-border bg-surface text-sm">
                    </div>
                </div>
            </div>
        @elseif ($step === 5)
            <!-- ÉTAPE 5 : Avis de l'Accueil -->
            <div class="space-y-4">
                <div>
                    <h3 class="text-base font-bold text-foreground">Avis de l'Accueil</h3>
                    <p class="text-xs text-muted-foreground">
                        Notez vos observations initiales (accueil client, conformité des originaux vus au guichet) avant la visite à domicile.
                    </p>
                </div>

                <div>
                    <label for="avis_accueil" class="mb-1.5 block text-xs font-semibold text-muted-foreground">Observations et avis de l'Accueil</label>
                    <textarea
                        id="avis_accueil"
                        rows="5"
                        wire:model.blur="avis_accueil"
                        placeholder="Ex: Originaux CIP et carte grise vérifiés au guichet. Dossier complet prêt pour visite terrain."
                        class="w-full rounded-xl border-border bg-surface text-sm focus:border-brand focus:ring-brand"
                    ></textarea>
                    @error('avis_accueil') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>
            </div>
        @elseif ($step === 6)
            <!-- ÉTAPE 6 : Récapitulatif avec cartes en lecture seule -->
            <div class="space-y-6">
                @if ($missingDocuments === [])
                    <div class="rounded-xl border border-primary/20 bg-primary-soft p-4 text-xs font-medium text-foreground">
                        Dossier complet : il sera enregistré au statut <strong>BROUILLON</strong>.
                    </div>

                    <div class="rounded-xl border border-border bg-surface p-4 space-y-2">
                        <label for="visite_agent_id" class="block text-xs font-semibold text-foreground">Affecter à un agent Visite (facultatif)</label>
                        <select id="visite_agent_id" wire:model="visite_agent_id" class="w-full rounded-xl border-border bg-background text-sm">
                            <option value="">Aucun agent — dossier Brouillon non affecté</option>
                            @forelse ($visiteurs as $visiteur)
                                <option value="{{ $visiteur->id }}">{{ $visiteur->name }}</option>
                            @empty
                                <option value="" disabled>Aucun utilisateur habilité pour les visites</option>
                            @endforelse
                        </select>
                        @error('visite_agent_id') <p class="text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950">
                        Dossier <strong>INCOMPLET</strong> : toutes les pièces obligatoires doivent être jointes avant toute affectation à un agent Visite.
                        <ul class="mt-2 list-disc list-inside">
                            @foreach ($missingDocuments as $label)
                                <li>{{ $label }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div class="rounded-xl border border-border bg-surface p-4 space-y-1">
                        <p class="text-xs font-bold uppercase text-primary">Client</p>
                        <p class="font-bold text-foreground">{{ trim("{$prenom} {$nom}") }}</p>
                        <p class="text-xs text-muted-foreground">{{ $telephone }} • CIP {{ $cip }}</p>
                        <p class="text-xs text-muted-foreground">Droit taxi : {{ $numero_droit_taxi }}</p>
                        <p class="text-xs text-muted-foreground">Expiration : {{ $date_expiration_droit_taxi ?: 'Non renseignée' }}</p>
                        <p class="text-xs text-foreground">{{ $adresse }}</p>
                    </div>

                    <div class="rounded-xl border border-border bg-surface p-4 space-y-1">
                        <p class="text-xs font-bold uppercase text-primary">Garant</p>
                        <p class="font-bold text-foreground">{{ trim("{$garant_prenom} {$garant_nom}") }}</p>
                        <p class="text-xs text-muted-foreground">{{ $garant_lien_avec_client }} {{ $garant_profession ? "• {$garant_profession}" : '' }}</p>
                        <p class="text-xs text-muted-foreground">{{ $garant_telephone }}</p>
                        @if ($garant_lieu_travail)
                            <p class="text-xs text-muted-foreground">Travail : {{ $garant_lieu_travail }}</p>
                        @endif
                        <p class="text-xs text-foreground">{{ $sameAsClientAddress ? $adresse.' (même adresse que le client)' : $garant_adresse }}</p>
                    </div>

                    <div class="rounded-xl border border-border bg-surface p-4 space-y-1">
                        <p class="text-xs font-bold uppercase text-primary">Moto Thermique &amp; Formule</p>
                        <p class="font-bold text-foreground">{{ $modele }}</p>
                        <p class="text-xs font-mono text-primary">{{ $immatriculation }} • Châssis {{ $numero_chassis }}</p>
                        <p class="text-xs text-muted-foreground">{{ $selectedContract?->libelle ?? '—' }}</p>
                        <p class="text-xs text-muted-foreground">Avis Accueil : {{ $avis_accueil ?: 'Aucun commentaire' }}</p>
                    </div>
                </div>

            </div>
        @endif

        <!-- Actions pied de page -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border">
            <div>
                @if ($step > 1)
                    <button
                        type="button"
                        wire:click="previousStep"
                        class="inline-flex items-center rounded-full border border-border bg-surface px-4 py-2 text-xs font-semibold text-foreground hover:bg-primary-soft hover:text-primary transition"
                    >
                        ← Étape précédente
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @if ($step < 6)
                    <button
                        type="button"
                        wire:click="nextStep"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center rounded-full bg-primary px-5 py-2.5 text-xs font-semibold text-white hover:bg-primary-dark transition disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="nextStep">Enregistrer et continuer →</span>
                        <span wire:loading wire:target="nextStep">Validation et sauvegarde...</span>
                    </button>
                @else
                    <button
                        type="button"
                        wire:click="saveDraftFinal"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center rounded-full bg-primary px-5 py-2.5 text-xs font-semibold text-white hover:bg-primary-dark transition disabled:opacity-50"
                    >
                        {{ $missingDocuments === [] ? 'Enregistrer le dossier complet' : 'Enregistrer le dossier incomplet' }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
    @vite(['resources/js/components/image-compressor.js'])
@endpush
