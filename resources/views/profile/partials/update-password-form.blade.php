<section>
    <header class="mb-5">
        <h2 class="text-base font-bold text-foreground">Changer mon mot de passe</h2>
        <p class="mt-1 text-xs text-muted-foreground">
            Utilisez un mot de passe robuste de 12 caractères minimum (majuscules, minuscules, chiffres et symboles).
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <x-ui.input
            id="update_password_current_password"
            name="current_password"
            type="password"
            label="Mot de passe actuel"
            :error="$errors->updatePassword->first('current_password')"
            required
            autocomplete="current-password"
        />

        <x-ui.input
            id="update_password_password"
            name="password"
            type="password"
            label="Nouveau mot de passe"
            :error="$errors->updatePassword->first('password')"
            required
            autocomplete="new-password"
        />

        <x-ui.input
            id="update_password_password_confirmation"
            name="password_confirmation"
            type="password"
            label="Confirmer le nouveau mot de passe"
            :error="$errors->updatePassword->first('password_confirmation')"
            required
            autocomplete="new-password"
        />

        <div class="flex items-center gap-4 pt-2">
            <x-ui.button type="submit" variant="primary" size="md">
                Mettre à jour le mot de passe
            </x-ui.button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs font-semibold text-brand"
                >
                    Mot de passe modifié.
                </p>
            @endif
        </div>
    </form>
</section>
