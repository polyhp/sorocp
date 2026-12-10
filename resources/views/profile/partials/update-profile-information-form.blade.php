<section>
    <header class="mb-5">
        <h2 class="text-base font-bold text-foreground">Informations du profil</h2>
        <p class="mt-1 text-xs text-muted-foreground">
            Mettez à jour votre nom d'affichage et votre adresse e-mail.
        </p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')

        <x-ui.input
            id="profile_name"
            name="name"
            type="text"
            label="Nom complet"
            :value="old('name', $user->name)"
            required
            autocomplete="name"
        />

        <x-ui.input
            id="profile_email"
            name="email"
            type="email"
            label="Adresse e-mail"
            :value="old('email', $user->email)"
            required
            autocomplete="username"
        />

        <div class="flex items-center gap-4 pt-2">
            <x-ui.button type="submit" variant="primary" size="md">
                Enregistrer
            </x-ui.button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs font-semibold text-brand"
                >
                    Profil mis à jour.
                </p>
            @endif
        </div>
    </form>
</section>
