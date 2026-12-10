<x-admin-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-foreground">Mon profil</h1>
            <p class="text-xs text-muted-foreground hidden sm:block">Informations personnelles et sécurité du mot de passe</p>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <x-ui.card>
            @include('profile.partials.update-profile-information-form')
        </x-ui.card>

        <x-ui.card>
            @include('profile.partials.update-password-form')
        </x-ui.card>
    </div>
</x-admin-layout>
