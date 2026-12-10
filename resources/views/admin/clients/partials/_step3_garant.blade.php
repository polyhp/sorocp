@php
    $garant = $dossier?->garant;
    $activeDocs = $dossier?->activeDocuments?->keyBy(fn ($doc) => $doc->type instanceof \App\Enums\DocumentType ? $doc->type->value : (string) $doc->type) ?? collect();
    $maxBirthDate = now()->subYears($minimumAge)->toDateString();
    $initialTelephone = old('telephone', $garant?->telephone);
    $initialTelephone = is_string($initialTelephone) ? preg_replace('/\s+/', '', $initialTelephone) : '';
    $initialTelephone = $initialTelephone !== '' ? $initialTelephone : '+22901';
    $initialTelephoneInvalid = $initialTelephone !== '+22901' && preg_match('/^\+22901[0-9]{8}$/', $initialTelephone) !== 1;
    $initialCip = old('cip', $garant?->cip);
    $initialCip = is_string($initialCip) ? $initialCip : '';
    $initialCipInvalid = $initialCip !== '' && preg_match('/^[0-9]{10}$/', $initialCip) !== 1;
@endphp

<div
    x-data="{
        telephoneInvalid: @js($initialTelephoneInvalid),
        cipInvalid: @js($initialCipInvalid),
    }"
    class="grid grid-cols-1 md:grid-cols-2 gap-4"
>
    <x-ui.input
        name="nom"
        label="Nom du garant"
        :value="old('nom', $garant?->nom)"
        placeholder="Ex: AGBO"
    />

    <x-ui.input
        name="prenom"
        label="Prénoms du garant"
        :value="old('prenom', $garant?->prenom)"
        placeholder="Ex: Sèna Gérard"
    />

    <x-ui.input
        name="date_naissance"
        type="date"
        label="Date de naissance (âge minimum {{ $minimumAge }} ans si renseignée)"
        :value="old('date_naissance', $garant?->date_naissance?->toDateString())"
        max="{{ $maxBirthDate }}"
    />

    <div>
        <x-ui.input
            name="telephone"
            type="tel"
            label="Téléphone du garant"
            :value="$initialTelephone"
            placeholder="+22901XXXXXXXX"
            maxlength="14"
            pattern="\+22901([0-9]{8})?"
            inputmode="numeric"
            autocomplete="tel"
            aria-describedby="telephone-garant-format-help telephone-garant-format-error"
            x-on:input="
                const digits = $el.value.replace(/\D/g, '');
                const subscriber = digits.startsWith('22901') ? digits.slice(5) : digits.replace(/^(?:229)?01/, '');
                $el.value = '+22901' + subscriber.slice(0, 8);
                telephoneInvalid = subscriber.length > 0 && subscriber.length !== 8;
            "
            x-on:blur="telephoneInvalid = $el.value !== '+22901' && !/^\+22901[0-9]{8}$/.test($el.value)"
        />
        <p id="telephone-garant-format-help" class="text-xs text-muted-foreground">
            Préfixe +22901 suivi de 8 chiffres.
        </p>
        <p id="telephone-garant-format-error" x-show="telephoneInvalid" x-cloak role="alert" class="text-xs font-medium text-destructive">
            Saisissez +22901 suivi de 8 chiffres.
        </p>
    </div>

    <x-ui.input
        name="lien_avec_client"
        label="Lien avec le client"
        :value="old('lien_avec_client', $garant?->lien_avec_client)"
        placeholder="Ex: Frère, Oncle, Époux, Collègue..."
    />

    <x-ui.input
        name="profession"
        label="Profession du garant"
        :value="old('profession', $garant?->profession)"
        placeholder="Ex: Commerçant, Fonctionnaire, Artisan..."
    />

    <div>
        <x-ui.input
            name="cip"
            label="NIP de la carte CIP du garant"
            :value="$initialCip"
            placeholder="10 chiffres"
            maxlength="10"
            minlength="10"
            pattern="[0-9]{10}"
            inputmode="numeric"
            aria-describedby="cip-garant-format-help"
            x-on:input="
                $el.value = $el.value.replace(/[^0-9]/g, '').slice(0, 10);
                cipInvalid = $el.value.length > 0 && $el.value.length !== 10;
            "
        />
        <p id="cip-garant-format-help" x-show="cipInvalid" x-cloak role="alert" class="text-xs font-medium text-destructive">
            Le NIP de la CIP doit contenir exactement 10 chiffres et être différent de celui du client.
        </p>
    </div>

    <x-ui.input
        name="lieu_travail"
        label="Lieu de travail (optionnel)"
        :value="old('lieu_travail', $garant?->lieu_travail)"
        placeholder="Ex: Marché Dantokpa, Zongo..."
    />

    <div class="md:col-span-2 rounded-xl border border-border bg-surface p-3.5">
        <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-foreground cursor-pointer">
            <input
                type="checkbox"
                name="meme_adresse_client"
                value="1"
                @checked(old('meme_adresse_client', $garant?->meme_adresse_client))
                class="rounded border-border text-primary focus:ring-primary"
            />
            <span>Même adresse que le client</span>
        </label>
    </div>

    <div class="md:col-span-2">
        <x-ui.input
            name="adresse"
            label="Adresse complète du garant"
            :value="old('adresse', $garant?->adresse)"
            placeholder="Quartier, maison, commune..."
        />
    </div>
</div>

<div class="pt-4 border-t border-border space-y-3">
    <h3 class="text-sm font-semibold text-foreground">Pièces du garant</h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @include('admin.clients.partials._document_upload_input', [
            'name' => 'cip_garant',
            'label' => 'CIP du garant',
            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::CipGarant->value),
            'required' => false,
        ])

        @include('admin.clients.partials._document_upload_input', [
            'name' => 'photo_garant',
            'label' => 'Photo complète du garant',
            'existingDoc' => $activeDocs->get(\App\Enums\DocumentType::PhotoGarant->value),
            'required' => false,
        ])
    </div>
</div>

