<div class="max-w-4xl mx-auto">
    @if ($submittedNumero !== null)
        <!-- Écran de confirmation finale -->
        <div class="bg-white rounded-xl shadow-md border border-gray-100 p-8 sm:p-10 text-center space-y-6">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-primary-50 text-primary flex items-center justify-center">
                <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </div>

            <div class="space-y-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-primary-100 text-primary">
                    Dossier enregistré avec succès
                </span>
                <h2 class="text-2xl sm:text-3xl font-bold text-secondary">
                    Votre dossier incomplet a bien été enregistré
                </h2>
                <p class="text-sm sm:text-base text-gray-600 max-w-xl mx-auto">
                    Conservez précieusement votre numéro de dossier ci-dessous pour suivre l'avancement de votre validation.
                </p>
            </div>

            <div class="inline-flex flex-col items-center rounded-xl bg-gray-50 border border-gray-200 px-8 py-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Numéro de dossier</span>
                <span class="mt-1 text-2xl sm:text-3xl font-bold tracking-tight text-primary">
                    {{ $submittedNumero }}
                </span>
            </div>

            <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a
                    href="{{ url('/') }}"
                    class="w-full sm:w-auto px-6 py-3 rounded-xl bg-primary text-white text-sm font-semibold shadow-md hover:bg-primary-700 transition"
                >
                    Retour à l'accueil
                </a>
                <a
                    href="{{ route('public.inscription.etape1') }}"
                    class="w-full sm:w-auto px-6 py-3 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-secondary hover:border-primary hover:text-primary transition"
                >
                    Soumettre un autre dossier
                </a>
            </div>
        </div>
    @else
        <!-- Barre de progression en haut du formulaire -->
        <div class="bg-white rounded-xl shadow-md border border-gray-100 p-5 sm:p-6 mb-6">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-primary">
                    Étape {{ $currentStep }} sur {{ count($steps) }}
                </span>
                <span class="text-xs font-medium text-gray-500">
                    {{ $steps[$currentStep] }}
                </span>
            </div>

            <!-- Jauge linéaire -->
            <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden mb-6">
                <div
                    class="h-full bg-primary rounded-full transition-all duration-300"
                    style="width: {{ (($currentStep - 1) / (count($steps) - 1)) * 100 }}%"
                ></div>
            </div>

            <!-- Étapes numérotées -->
            <div class="grid grid-cols-5 gap-2">
                @foreach ($steps as $stepNumber => $stepLabel)
                    @php
                        $isCompleted = $stepNumber < $currentStep;
                        $isCurrent = $stepNumber === $currentStep;
                        $canJump = $stepNumber <= $maxReachedStep;
                    @endphp
                    <button
                        type="button"
                        wire:key="wizard-step-{{ $stepNumber }}"
                        wire:click="goToStep({{ $stepNumber }})"
                        @disabled(! $canJump)
                        class="flex flex-col items-center text-center group focus:outline-none {{ $canJump ? 'cursor-pointer' : 'cursor-not-allowed' }}"
                    >
                        <span
                            class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold transition {{ $isCurrent ? 'bg-primary text-white shadow-md ring-4 ring-primary-100' : ($isCompleted ? 'bg-primary-100 text-primary' : 'bg-gray-100 text-gray-400') }}"
                        >
                            @if ($isCompleted)
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            @else
                                {{ $stepNumber }}
                            @endif
                        </span>
                        <span class="mt-2 text-[11px] sm:text-xs font-semibold hidden sm:block {{ $isCurrent ? 'text-primary' : ($isCompleted ? 'text-secondary' : 'text-gray-400') }}">
                            {{ $stepLabel }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Carte principale du formulaire -->
        <form wire:submit="submit" class="bg-white rounded-xl shadow-md border border-gray-100 p-6 sm:p-8 space-y-6">
            @if ($currentStep === 1)
                <!-- Étape 1 : Éligibilité -->
                <div class="space-y-6">
                    <div>
                        <h2 class="text-xl font-bold text-secondary">Vérification d'éligibilité</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            Ces renseignements sont facultatifs. Vous pouvez compléter le dossier plus tard avec un agent.
                        </p>
                    </div>

                    <div class="space-y-5">
                        <!-- Question 1 -->
                        <div class="rounded-xl border border-gray-200 p-5 space-y-3">
                            <p class="text-sm font-semibold text-secondary">
                                1. Possédez-vous actuellement une moto Thermique ?
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-center gap-3 rounded-xl border px-4 py-3 cursor-pointer transition {{ $possede_moto_thermiq === 'oui' ? 'border-primary bg-primary-50/70 text-primary' : 'border-gray-200 hover:border-gray-300' }}">
                                    <input type="radio" wire:model.live="possede_moto_thermiq" value="oui" class="text-primary focus:ring-primary">
                                    <span class="text-sm font-semibold">Oui, je possède une moto Thermique</span>
                                </label>
                                <label class="flex items-center gap-3 rounded-xl border px-4 py-3 cursor-pointer transition {{ $possede_moto_thermiq === 'non' ? 'border-red-400 bg-red-50 text-red-700' : 'border-gray-200 hover:border-gray-300' }}">
                                    <input type="radio" wire:model.live="possede_moto_thermiq" value="non" class="text-red-600 focus:ring-red-500">
                                    <span class="text-sm font-semibold">Non</span>
                                </label>
                            </div>
                            @error('possede_moto_thermiq')
                                <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Question 2 -->
                        <div class="rounded-xl border border-gray-200 p-5 space-y-3">
                            <p class="text-sm font-semibold text-secondary">
                                2. Avez-vous le droit taxi (autorisation de transport) ?
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-center gap-3 rounded-xl border px-4 py-3 cursor-pointer transition {{ $a_droit_taxi === 'oui' ? 'border-primary bg-primary-50/70 text-primary' : 'border-gray-200 hover:border-gray-300' }}">
                                    <input type="radio" wire:model.live="a_droit_taxi" value="oui" class="text-primary focus:ring-primary">
                                    <span class="text-sm font-semibold">Oui, j'ai le droit taxi</span>
                                </label>
                                <label class="flex items-center gap-3 rounded-xl border px-4 py-3 cursor-pointer transition {{ $a_droit_taxi === 'non' ? 'border-red-400 bg-red-50 text-red-700' : 'border-gray-200 hover:border-gray-300' }}">
                                    <input type="radio" wire:model.live="a_droit_taxi" value="non" class="text-red-600 focus:ring-red-500">
                                    <span class="text-sm font-semibold">Non</span>
                                </label>
                            </div>
                            @error('a_droit_taxi')
                                <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="rounded-xl bg-primary-50 border border-primary-200 p-4 text-sm text-primary">
                            Le dossier sera enregistré comme incomplet, quelle que soit la réponse ou si vous la laissez vide.
                        </div>
                    </div>
                </div>
            @elseif ($currentStep === 2)
                <!-- Étape 2 : Infos Client -->
                <div class="space-y-6">
                    <div>
                        <h2 class="text-xl font-bold text-secondary">Informations du client (conducteur)</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            Les renseignements disponibles peuvent être indiqués maintenant; aucun champ n'est obligatoire.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="client_nom" class="block text-sm font-medium text-secondary mb-1.5">
                                Nom
                            </label>
                            <input id="client_nom" type="text" wire:model="client_nom" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('client_nom') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="client_prenom" class="block text-sm font-medium text-secondary mb-1.5">
                                Prénom
                            </label>
                            <input id="client_prenom" type="text" wire:model="client_prenom" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('client_prenom') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="client_date_naissance" class="block text-sm font-medium text-secondary mb-1.5">
                                Date de naissance
                            </label>
                            <input id="client_date_naissance" type="date" wire:model="client_date_naissance" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('client_date_naissance') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="client_telephone" class="block text-sm font-medium text-secondary mb-1.5">
                                Téléphone
                            </label>
                            <input id="client_telephone" type="tel" wire:model="client_telephone" placeholder="+229 01 XX XX XX XX" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('client_telephone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="client_cip" class="block text-sm font-medium text-secondary mb-1.5">
                                Numéro CIP
                            </label>
                            <input id="client_cip" type="text" wire:model="client_cip" placeholder="Ex : 1234567890123" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('client_cip') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="date_expiration_droit_taxi" class="block text-sm font-medium text-secondary mb-1.5">
                                Date d'expiration du droit taxi
                            </label>
                            <input id="date_expiration_droit_taxi" type="date" wire:model="date_expiration_droit_taxi" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('date_expiration_droit_taxi') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        @include('livewire.partials._photo-upload', [
                            'id' => 'photo_client',
                            'model' => 'photo_client',
                            'label' => 'Photo complète du client',
                            'file' => $photo_client,
                        ])
                    </div>
                </div>
            @elseif ($currentStep === 3)
                <!-- Étape 3 : Infos Garant -->
                <div class="space-y-6">
                    <div>
                        <h2 class="text-xl font-bold text-secondary">Informations du garant</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            Le garant se porte caution morale pour le contrat de leasing.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="garant_nom" class="block text-sm font-medium text-secondary mb-1.5">
                                Nom du garant
                            </label>
                            <input id="garant_nom" type="text" wire:model="garant_nom" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('garant_nom') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="garant_prenom" class="block text-sm font-medium text-secondary mb-1.5">
                                Prénom du garant
                            </label>
                            <input id="garant_prenom" type="text" wire:model="garant_prenom" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('garant_prenom') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="garant_telephone" class="block text-sm font-medium text-secondary mb-1.5">
                                Téléphone du garant
                            </label>
                            <input id="garant_telephone" type="tel" wire:model="garant_telephone" placeholder="+229 01 XX XX XX XX" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('garant_telephone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="garant_cip" class="block text-sm font-medium text-secondary mb-1.5">
                                Numéro CIP du garant
                            </label>
                            <input id="garant_cip" type="text" wire:model="garant_cip" placeholder="Ex : 9876543210123" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('garant_cip') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        @include('livewire.partials._photo-upload', [
                            'id' => 'photo_garant',
                            'model' => 'photo_garant',
                            'label' => 'Photo complète du garant',
                            'file' => $photo_garant,
                        ])
                    </div>
                </div>
            @elseif ($currentStep === 4)
                <!-- Étape 4 : Infos Moto Thermique & Carte Grise -->
                <div class="space-y-6">
                    <div>
                        <h2 class="text-xl font-bold text-secondary">Informations sur la moto Thermique</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            Décrivez votre moto actuelle et joignez les photos de la carte grise (stockage privé sécurisé).
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="moto_modele" class="block text-sm font-medium text-secondary mb-1.5">
                                Modèle Thermique
                            </label>
                            <input id="moto_modele" type="text" wire:model="moto_modele" placeholder="Ex : Thermiq Boxer BM 125" class="w-full rounded-xl border-gray-300 text-sm text-secondary focus:border-primary focus:ring-primary">
                            @error('moto_modele') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="moto_immatriculation" class="block text-sm font-medium text-secondary mb-1.5">
                                Immatriculation
                            </label>
                            <input id="moto_immatriculation" type="text" wire:model="moto_immatriculation" placeholder="Ex : BJ-1234-RB" class="w-full rounded-xl border-gray-300 text-sm uppercase text-secondary focus:border-primary focus:ring-primary">
                            @error('moto_immatriculation') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <p class="block text-sm font-medium text-secondary mb-2">
                                État d'acquisition
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-center gap-3 rounded-xl border px-4 py-3 cursor-pointer transition {{ $moto_etat_acquisition === 'premiere_main' ? 'border-primary bg-primary-50/70 text-primary' : 'border-gray-200 hover:border-gray-300' }}">
                                    <input type="radio" wire:model.live="moto_etat_acquisition" value="premiere_main" class="text-primary focus:ring-primary">
                                    <span class="text-sm font-semibold">Première main</span>
                                </label>
                                <label class="flex items-center gap-3 rounded-xl border px-4 py-3 cursor-pointer transition {{ $moto_etat_acquisition === 'deuxieme_main' ? 'border-primary bg-primary-50/70 text-primary' : 'border-gray-200 hover:border-gray-300' }}">
                                    <input type="radio" wire:model.live="moto_etat_acquisition" value="deuxieme_main" class="text-primary focus:ring-primary">
                                    <span class="text-sm font-semibold">Deuxième main</span>
                                </label>
                            </div>
                            @error('moto_etat_acquisition') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        @if ($moto_etat_acquisition === 'deuxieme_main')
                            <div class="sm:col-span-2">
                                <label for="cip_ancien_proprietaire" class="block text-sm font-medium text-secondary mb-1.5">
                                    Photo du CIP de l'ancien propriétaire (facultatif)
                                </label>
                                <input id="cip_ancien_proprietaire" type="file" wire:model="cip_ancien_proprietaire" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-600">
                                @error('cip_ancien_proprietaire') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <div class="sm:col-span-2 space-y-3">
                            <label for="carte_grise_images" class="block text-sm font-medium text-secondary">
                                Images de la carte grise (recto / verso)
                            </label>

                            <div class="rounded-xl border-2 border-dashed border-gray-200 bg-gray-50/70 p-6 text-center hover:border-primary/50 transition">
                                <input
                                    id="carte_grise_images"
                                    type="file"
                                    wire:model="carte_grise_images"
                                    multiple
                                    accept="image/jpeg,image/png,image/webp"
                                    class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-primary file:text-white hover:file:bg-primary-700 cursor-pointer"
                                >
                                <p class="mt-2 text-xs text-gray-500">
                                    Formats acceptés : JPG, PNG, WEBP (max 5 Mo par image, jusqu'à 5 images). Stockage privé sécurisé.
                                </p>

                                <div wire:loading wire:target="carte_grise_images" class="mt-3 text-xs font-semibold text-primary">
                                    Téléversement des images en cours...
                                </div>
                            </div>

                            @error('carte_grise_images') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            @error('carte_grise_images.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                            @if (! empty($carte_grise_images))
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-2">
                                    @foreach ($carte_grise_images as $index => $image)
                                        <div wire:key="cg-preview-{{ $index }}" class="relative rounded-xl border border-gray-200 bg-white p-2 shadow-sm">
                                            @if (method_exists($image, 'isPreviewable') && $image->isPreviewable())
                                                <img src="{{ $image->temporaryUrl() }}" alt="Aperçu carte grise {{ $index + 1 }}" class="w-full h-28 object-cover rounded-lg">
                                            @else
                                                <div class="w-full h-28 flex items-center justify-center bg-gray-100 rounded-lg text-xs text-gray-500">
                                                    {{ $image->getClientOriginalName() }}
                                                </div>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="removeCarteGriseImage({{ $index }})"
                                                class="mt-2 w-full py-1 rounded-lg bg-red-50 text-red-600 text-xs font-semibold hover:bg-red-100 transition"
                                            >
                                                Retirer
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @elseif ($currentStep === 5)
                <!-- Étape 5 : Récapitulatif et validation -->
                <div class="space-y-6">
                    <div>
                        <h2 class="text-xl font-bold text-secondary">Récapitulatif et validation</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            Vérifiez l'ensemble de vos informations avant de soumettre définitivement votre dossier.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Résumé Éligibilité -->
                        <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-primary">1. Éligibilité</h3>
                                <button type="button" wire:click="goToStep(1)" class="text-xs font-semibold text-primary hover:underline">Modifier</button>
                            </div>
                            <p class="text-sm text-secondary">Moto Thermique : <span class="font-semibold">{{ $possede_moto_thermiq ?? 'Non renseigné' }}</span></p>
                            <p class="text-sm text-secondary">Droit taxi : <span class="font-semibold">{{ $a_droit_taxi ?? 'Non renseigné' }}</span></p>
                        </div>

                        <!-- Résumé Client -->
                        <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-primary">2. Client</h3>
                                <button type="button" wire:click="goToStep(2)" class="text-xs font-semibold text-primary hover:underline">Modifier</button>
                            </div>
                            <p class="text-sm font-semibold text-secondary">{{ $client_prenom }} {{ $client_nom }}</p>
                            <p class="text-xs text-gray-600">Né(e) le : {{ $client_date_naissance }}</p>
                            <p class="text-xs text-gray-600">Tél : {{ $client_telephone }} | CIP : {{ $client_cip }}</p>
                            <p class="text-xs text-gray-600">Expiration du droit taxi : {{ $date_expiration_droit_taxi ?: 'Non renseignée' }}</p>
                            <p class="text-xs text-primary font-medium">Photo complète : {{ $photo_client ? 'Jointe' : 'Manquante' }}</p>
                        </div>

                        <!-- Résumé Garant -->
                        <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-primary">3. Garant</h3>
                                <button type="button" wire:click="goToStep(3)" class="text-xs font-semibold text-primary hover:underline">Modifier</button>
                            </div>
                            <p class="text-sm font-semibold text-secondary">{{ $garant_prenom }} {{ $garant_nom }}</p>
                            <p class="text-xs text-gray-600">Tél : {{ $garant_telephone }} | CIP : {{ $garant_cip }}</p>
                            <p class="text-xs text-primary font-medium">Photo complète : {{ $photo_garant ? 'Jointe' : 'Manquante' }}</p>
                        </div>

                        <!-- Résumé Moto Thermique -->
                        <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-primary">4. Moto Thermique</h3>
                                <button type="button" wire:click="goToStep(4)" class="text-xs font-semibold text-primary hover:underline">Modifier</button>
                            </div>
                            <p class="text-sm font-semibold text-secondary">{{ $moto_modele }} ({{ strtoupper($moto_immatriculation) }})</p>
                            <p class="text-xs text-gray-600">
                                Acquisition : {{ $moto_etat_acquisition === 'premiere_main' ? 'Première main' : ($moto_etat_acquisition === 'deuxieme_main' ? 'Deuxième main' : 'Non renseignée') }}
                            </p>
                            <p class="text-xs text-gray-600">
                                Pièces carte grise : {{ count($carte_grise_images) }} image(s) prête(s)
                            </p>
                        </div>
                    </div>

                    <!-- Certification -->
                    <label class="flex items-start gap-3 rounded-xl border border-gray-200 p-4 cursor-pointer">
                        <input
                            type="checkbox"
                            wire:model="confirmation_exactitude"
                            class="mt-0.5 rounded border-gray-300 text-primary focus:ring-primary"
                        >
                        <span class="text-sm text-secondary">
                            Je certifie que les informations et documents que j'ai renseignés sont exacts.
                        </span>
                    </label>
                    @error('confirmation_exactitude')
                        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <!-- Boutons de navigation du wizard -->
            <div class="pt-4 border-t border-gray-100 flex items-center justify-between gap-3">
                @if ($currentStep > 1)
                    <button
                        type="button"
                        wire:click="previousStep"
                        class="px-5 py-2.5 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-secondary hover:bg-gray-50 transition"
                    >
                        Précédent
                    </button>
                @else
                    <a
                        href="{{ url('/') }}"
                        class="px-5 py-2.5 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-secondary hover:bg-gray-50 transition"
                    >
                        Retour
                    </a>
                @endif

                @if ($currentStep < 5)
                    <button
                        type="button"
                        wire:click="nextStep"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold shadow-md hover:bg-primary-700 disabled:opacity-60 transition"
                    >
                        <span>Suivant</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                @else
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-7 py-3 rounded-xl bg-primary text-white text-sm font-semibold shadow-md hover:bg-primary-700 disabled:opacity-60 transition"
                    >
                        <span wire:loading.remove wire:target="submit">Enregistrer le dossier incomplet</span>
                        <span wire:loading wire:target="submit">Enregistrement...</span>
                    </button>
                @endif
            </div>
        </form>
    @endif
</div>
