@php
    $isEdit = isset($user) && $user !== null;
    $currentRole = old('role', $selectedRole ?? \App\Enums\UserRole::Accueil->value);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <x-ui.input
        name="nom"
        label="Nom"
        :value="old('nom', $user?->nom)"
        required
    />

    <x-ui.input
        name="prenom"
        label="Prénom(s)"
        :value="old('prenom', $user?->prenom)"
        required
    />

    <x-ui.input
        name="email"
        type="email"
        label="Adresse e-mail"
        :value="old('email', $user?->email)"
        required
    />

    <x-ui.input
        name="telephone"
        type="tel"
        label="Téléphone"
        :value="old('telephone', $user?->telephone)"
        placeholder="+229 01 XX XX XX XX"
    />

    <div class="md:col-span-2">
        <x-ui.select
            name="role"
            label="Rôle métier"
            :options="\App\Enums\UserRole::selectOptions()"
            :selected="$currentRole"
            required
        />
    </div>
</div>
