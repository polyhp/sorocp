<x-guest-layout title="Confirmation de sécurité">
    <section class="bg-surface py-12 sm:py-16">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <x-ui.card padding="p-6 sm:p-8" class="bg-background border border-primary/20 shadow-premium rounded-2xl">
                <div class="text-center space-y-2 mb-6">
                    <x-application-logo class="mx-auto h-14 w-14 rounded-2xl bg-surface p-1 border border-border shadow-sm" />
                    <x-ui.badge variant="soft">Zone sécurisée</x-ui.badge>
                    <h1 class="text-2xl font-extrabold text-foreground">Confirmer votre identité</h1>
                    <p class="text-sm text-muted-foreground">
                        Veuillez ressaisir votre mot de passe avant de continuer.
                    </p>
                </div>

                <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
                    @csrf

                    <x-ui.input
                        name="password"
                        type="password"
                        label="Mot de passe"
                        required
                        autocomplete="current-password"
                    />

                    <x-ui.button
                        type="submit"
                        variant="primary"
                        size="lg"
                        class="w-full"
                        loadingText="Vérification..."
                    >
                        Confirmer
                    </x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </section>
</x-guest-layout>
