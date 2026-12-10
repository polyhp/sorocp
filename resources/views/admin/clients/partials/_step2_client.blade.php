@php
    $client = $dossier?->client;
    $activeDocs = $dossier?->activeDocuments?->keyBy(fn ($doc) => $doc->type instanceof \App\Enums\DocumentType ? $doc->type->value : (string) $doc->type) ?? collect();
    $maxBirthDate = now()->subYears($minimumAge)->toDateString();
    $initialTelephone = old('telephone', $client?->telephone);
    $initialTelephone = is_string($initialTelephone) ? preg_replace('/\s+/', '', $initialTelephone) : '';
    $initialTelephone = $initialTelephone !== '' ? $initialTelephone : '+22901';
    $initialTelephoneInvalid = $initialTelephone !== '+22901' && preg_match('/^\+22901[0-9]{8}$/', $initialTelephone) !== 1;
    $initialCip = old('cip', $client?->cip);
    $initialCip = is_string($initialCip) ? $initialCip : '';
    $initialCipInvalid = $initialCip !== '' && preg_match('/^[0-9]{10}$/', $initialCip) !== 1;
    $initialTaxiNumber = old('numero_droit_taxi', $client?->numero_droit_taxi);
    $initialTaxiNumber = is_string($initialTaxiNumber) ? $initialTaxiNumber : '';
    $initialTaxiTooLong = mb_strlen($initialTaxiNumber) > 10;
@endphp

<div
    x-data="{
        telephoneInvalid: @js($initialTelephoneInvalid),
        cipInvalid: @js($initialCipInvalid),
        taxiTooLong: @js($initialTaxiTooLong),
    }"
    class="grid grid-cols-1 md:grid-cols-2 gap-4"
>
    <x-ui.input
        name="nom"
        label="Nom"
        :value="old('nom', $client?->nom)"
        placeholder="Ex: HOUNGBO"
    />

    <x-ui.input
        name="prenom"
        label="Prénoms"
        :value="old('prenom', $client?->prenom)"
        placeholder="Ex: Koffi Mathieu"
    />

    <x-ui.input
        name="date_naissance"
        type="date"
        label="Date de naissance (âge minimum {{ $minimumAge }} ans si renseignée)"
        :value="old('date_naissance', $client?->date_naissance?->toDateString())"
        max="{{ $maxBirthDate }}"
    />

    <div>
        <x-ui.input
            name="telephone"
            type="tel"
            label="Téléphone"
            :value="$initialTelephone"
            placeholder="+22901XXXXXXXX"
            maxlength="14"
            pattern="\+22901([0-9]{8})?"
            inputmode="numeric"
            autocomplete="tel"
            aria-describedby="telephone-format-help telephone-format-error"
            x-on:input="
                const digits = $el.value.replace(/\D/g, '');
                const subscriber = digits.startsWith('22901') ? digits.slice(5) : digits.replace(/^(?:229)?01/, '');
                $el.value = '+22901' + subscriber.slice(0, 8);
                telephoneInvalid = subscriber.length > 0 && subscriber.length !== 8;
            "
            x-on:blur="telephoneInvalid = $el.value !== '+22901' && !/^\+22901[0-9]{8}$/.test($el.value)"
        />
        <p id="telephone-format-help" class="text-xs text-muted-foreground">
            Préfixe +22901 suivi de 8 chiffres.
        </p>
        <p id="telephone-format-error" x-show="telephoneInvalid" x-cloak role="alert" class="text-xs font-medium text-destructive">
            Saisissez +22901 suivi de 8 chiffres.
        </p>
    </div>

    <div class="md:col-span-2">
        <x-ui.input
            name="adresse"
            label="Adresse (la localisation précise sera définie par l'agent Visite)"
            :value="old('adresse', $client?->adresse)"
            placeholder="Quartier, rue ou repère à Cotonou / Abomey-Calavi..."
        />
    </div>

    <div>
        <x-ui.input
            name="cip"
            label="NIP de la carte CIP"
            :value="$initialCip"
            placeholder="10 chiffres"
            maxlength="10"
            minlength="10"
            pattern="[0-9]{10}"
            inputmode="numeric"
            aria-describedby="cip-format-help"
            x-on:input="
                $el.value = $el.value.replace(/[^0-9]/g, '').slice(0, 10);
                cipInvalid = $el.value.length > 0 && $el.value.length !== 10;
            "
        />
        <p id="cip-format-help" x-show="cipInvalid" x-cloak role="alert" class="text-xs font-medium text-destructive">
            Le NIP de la CIP doit contenir exactement 10 chiffres.
        </p>
    </div>

    <div>
        <x-ui.input
            name="numero_droit_taxi"
            label="Numéro du droit taxi (zémidjan)"
            :value="$initialTaxiNumber"
            placeholder="10 caractères maximum"
            maxlength="10"
            aria-describedby="numero-droit-taxi-help"
            x-on:input="
                $el.value = $el.value.slice(0, 10);
                taxiTooLong = $el.value.length > 10;
            "
        />
        <p id="numero-droit-taxi-help" class="text-xs text-muted-foreground">
            10 caractères maximum.
            <span x-show="taxiTooLong" x-cloak role="alert" class="font-medium text-destructive">
                Le numéro du droit taxi ne peut pas dépasser 10 caractères.
            </span>
        </p>
    </div>

    <x-ui.input
        name="date_expiration_droit_taxi"
        type="date"
        label="Date d'expiration du droit taxi"
        :value="old('date_expiration_droit_taxi', $client?->date_expiration_droit_taxi?->toDateString())"
    />
</div>

<div class="pt-4 border-t border-border space-y-3">
    <h3 class="text-sm font-semibold text-foreground">Pièces d'identité et photo du client</h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @include('admin.clients.partials._document_upload_input', [
            'name' => 'cip_recto',
            'label' => 'CIP du client',
            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::CipClientRecto->value) ?? $activeDocs->get(\App\Enums\DocumentType::CipClient->value),
            'required' => false,
        ])

        @include('admin.clients.partials._document_upload_input', [
            'name' => 'photo_client',
            'label' => 'Photo complète du client',
            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::PhotoClient->value),
            'required' => false,
        ])

        @include('admin.clients.partials._document_upload_input', [
            'name' => 'droit_taxi',
            'label' => 'Photo du droit taxi (moto Thermique)',
            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::DroitTaxi->value),
            'required' => false,
        ])
    </div>
</div>

<p class="text-xs text-muted-foreground">
    La localisation précise sera saisie par l'agent Visite lors du déplacement au domicile du client.
</p>
