@php
    $moto = $dossier?->motoThermiq;
    $activeDocs = $dossier?->activeDocuments?->keyBy(fn ($doc) => $doc->type instanceof \App\Enums\DocumentType ? $doc->type->value : (string) $doc->type) ?? collect();
    $initialEtat = old('etat_acquisition', $moto?->etat_acquisition ?? 'premiere_main');
    $initialOldOwner = (bool) old('carte_grise_ancien_proprietaire', $moto?->carte_grise_ancien_proprietaire ?? false);
    $initialImmatriculation = old('immatriculation', $moto?->immatriculation);
    $initialImmatriculation = is_string($initialImmatriculation)
        ? strtoupper(preg_replace('/[^A-Z0-9]/i', '', $initialImmatriculation) ?? '')
        : '';
    $initialImmatriculationInvalid = $initialImmatriculation !== '' && preg_match('/^[A-Z0-9]{7}RB$/', $initialImmatriculation) !== 1;
    $initialChassis = old('numero_chassis', $moto?->numero_chassis);
    $initialChassis = is_string($initialChassis) ? $initialChassis : '';
    $initialChassisTooLong = mb_strlen($initialChassis) > 18;
@endphp

<div
    x-data="{
        etatAcquisition: @js($initialEtat),
        oldOwnerOnCarteGrise: @js($initialOldOwner),
        immatriculationInvalid: @js($initialImmatriculationInvalid),
        chassisTooLong: @js($initialChassisTooLong),
    }"
    class="space-y-6"
>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-ui.input
            name="modele"
            label="Modèle de la moto Thermique"
            :value="old('modele', $moto?->modele)"
            placeholder="Ex: Thermique Boxer 125"
        />

        <div>
            <x-ui.input
                name="immatriculation"
                label="Numéro d'immatriculation (plaque)"
                :value="$initialImmatriculation"
                placeholder="Ex: BJ12345RB"
                maxlength="9"
                pattern="[A-Za-z0-9]{7}[Rr][Bb]"
                aria-describedby="immatriculation-format-help immatriculation-format-error"
                x-on:input="
                    $el.value = $el.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 9);
                    immatriculationInvalid = $el.value !== '' && !/^[A-Z0-9]{7}RB$/.test($el.value);
                "
            />
            <p id="immatriculation-format-help" class="text-xs text-muted-foreground">
                9 caractères alphanumériques, sans séparateur, et se termine par RB.
            </p>
            <p id="immatriculation-format-error" x-show="immatriculationInvalid" x-cloak role="alert" class="text-xs font-medium text-destructive">
                La plaque doit contenir 9 caractères et se terminer par RB (ex. BJ12345RB).
            </p>
        </div>

        <div class="md:col-span-2">
            <div>
                <x-ui.input
                    name="numero_chassis"
                    label="Numéro de châssis de la moto Thermique"
                    :value="$initialChassis"
                    placeholder="18 caractères maximum"
                    maxlength="18"
                    aria-describedby="numero-chassis-format-help"
                    x-on:input="
                        $el.value = $el.value.slice(0, 18);
                        chassisTooLong = $el.value.length > 18;
                    "
                />
                <p id="numero-chassis-format-help" class="text-xs text-muted-foreground">
                    18 caractères maximum.
                    <span x-show="chassisTooLong" x-cloak role="alert" class="font-medium text-destructive">
                        Le numéro de châssis ne peut pas dépasser 18 caractères.
                    </span>
                </p>
            </div>
        </div>

        <div class="md:col-span-2 space-y-2">
            <label class="block text-sm font-medium text-foreground">
                État d'acquisition
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-center gap-3 rounded-xl border p-3.5 cursor-pointer transition"
                    :class="etatAcquisition === 'premiere_main' ? 'border-primary bg-primary-soft/60' : 'border-border bg-background hover:border-brand'">
                    <input
                        type="radio"
                        name="etat_acquisition"
                        value="premiere_main"
                        x-model="etatAcquisition"
                        class="text-primary focus:ring-brand"
                    >
                    <div>
                        <p class="text-sm font-semibold text-foreground">Première main</p>
                        <p class="text-xs text-muted-foreground">Achetée neuve au nom du client</p>
                    </div>
                </label>

                <label class="flex items-center gap-3 rounded-xl border p-3.5 cursor-pointer transition"
                    :class="etatAcquisition === 'deuxieme_main' ? 'border-primary bg-primary-soft/60' : 'border-border bg-background hover:border-brand'">
                    <input
                        type="radio"
                        name="etat_acquisition"
                        value="deuxieme_main"
                        x-model="etatAcquisition"
                        class="text-primary focus:ring-brand"
                    >
                    <div>
                        <p class="text-sm font-semibold text-foreground">Deuxième main</p>
                        <p class="text-xs text-muted-foreground">Acquisition d'occasion (convention requise)</p>
                    </div>
                </label>
            </div>
            @error('etat_acquisition')
                <p class="text-xs font-medium text-destructive">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @include('admin.clients.partials._document_upload_input', [
            'name' => 'carte_grise',
            'label' => 'Carte grise de la moto Thermique',
            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::CarteGrise->value),
            'required' => false,
        ])

        @include('admin.clients.partials._document_upload_input', [
            'name' => 'photo_moto_thermiq',
            'label' => 'Photo de la moto Thermiq',
            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::PhotoMotoThermiq->value),
            'required' => false,
        ])
    </div>

    <div
        x-show="etatAcquisition === 'deuxieme_main'"
        x-cloak
        class="rounded-2xl border border-warning/40 bg-warning/5 p-4 sm:p-5 space-y-4"
    >
        <div>
            <h3 class="text-sm font-semibold text-foreground">Justificatifs deuxième main</h3>
            <p class="text-xs text-muted-foreground">
                Pour une moto de deuxième main, joignez aussi la photo du CIP de l'ancien propriétaire si vous l'avez.
            </p>
        </div>

        @include('admin.clients.partials._document_upload_input', [
            'name' => 'convention_vente',
            'label' => 'Convention de vente',
            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::ConventionVente->value),
            'allowPdf' => true,
            'required' => false,
        ])

        <div class="pt-2">
            <input type="hidden" name="carte_grise_ancien_proprietaire" value="0">
            <label class="inline-flex items-start gap-3 cursor-pointer">
                <input
                    type="checkbox"
                    name="carte_grise_ancien_proprietaire"
                    value="1"
                    x-model="oldOwnerOnCarteGrise"
                    class="mt-0.5 rounded border-border text-primary focus:ring-brand"
                >
                <span class="text-sm text-foreground">
                    La carte grise porte encore le nom de l'ancien propriétaire
                </span>
            </label>
        </div>

        <div
            x-show="etatAcquisition === 'deuxieme_main'"
            x-cloak
            class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-border"
        >
            <div class="space-y-1.5">
                <label for="nom_ancien_proprietaire" class="block text-sm font-medium text-foreground">
                    Nom complet de l'ancien propriétaire
                </label>
                <input
                    id="nom_ancien_proprietaire"
                    name="nom_ancien_proprietaire"
                    type="text"
                    value="{{ old('nom_ancien_proprietaire', $moto?->nom_ancien_proprietaire) }}"
                    placeholder="Nom figurant sur la carte grise"
                    class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                >
                @error('nom_ancien_proprietaire')
                    <p class="text-xs font-medium text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                @include('admin.clients.partials._document_upload_input', [
                    'name' => 'cip_ancien_proprietaire',
                    'label' => 'Photo du CIP de l\'ancien propriétaire',
                    'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::CipAncienProprietaire->value),
                    'required' => false,
                    'accept' => 'image/*',
                ])
            </div>
        </div>
    </div>
</div>
