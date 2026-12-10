<x-guest-layout title="Réinitialisation du mot de passe">
    <section class="bg-surface py-12 sm:py-16">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <x-ui.card padding="p-6 sm:p-8" class="bg-background border border-primary/20 shadow-premium rounded-2xl">
                <div class="text-center space-y-2 mb-6">
                    <x-application-logo class="mx-auto h-14 w-14 rounded-2xl bg-surface p-1 border border-border shadow-sm" />
                    <x-ui.badge variant="soft">Sécurité du compte</x-ui.badge>
                    <h1 class="text-2xl font-extrabold text-foreground">Nouveau mot de passe</h1>
                    <p class="text-sm text-muted-foreground">
                        Choisissez un mot de passe robuste d'au moins 12 caractères.
                    </p>
                </div>

                <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <x-ui.input
                        name="email"
                        type="email"
                        label="Adresse e-mail"
                        :value="old('email', $request->email)"
                        required
                        autofocus
                        autocomplete="username"
                    />

                    <x-ui.input
                        name="password"
                        type="password"
                        label="Nouveau mot de passe"
                        required
                        autocomplete="new-password"
                    />

                    <x-ui.input
                        name="password_confirmation"
                        type="password"
                        label="Confirmer le mot de passe"
                        required
                        autocomplete="new-password"
                    />

                    <x-ui.button
                        type="submit"
                        variant="primary"
                        size="lg"
                        class="w-full"
                        loadingText="Réinitialisation..."
                    >
                        Réinitialiser le mot de passe
                    </x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </section>
</x-guest-layout>
