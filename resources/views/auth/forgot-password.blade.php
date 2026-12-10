<x-guest-layout title="Mot de passe oublié">
    <section class="bg-surface py-12 sm:py-16">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <x-ui.card padding="p-6 sm:p-8" class="bg-background border border-primary/20 shadow-premium rounded-2xl">
                <div class="text-center space-y-2 mb-6">
                    <x-application-logo class="mx-auto h-14 w-14 rounded-2xl bg-surface p-1 border border-border shadow-sm" />
                    <x-ui.badge variant="soft">Récupération</x-ui.badge>
                    <h1 class="text-2xl font-extrabold text-foreground">Mot de passe oublié</h1>
                    <p class="text-sm text-muted-foreground">
                        Saisissez votre adresse e-mail professionnelle pour recevoir un lien de réinitialisation.
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-5 rounded-xl bg-primary-soft border border-brand/20 px-4 py-3 text-sm font-medium text-primary">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                    @csrf

                    <x-ui.input
                        name="email"
                        type="email"
                        label="Adresse e-mail"
                        :value="old('email')"
                        placeholder="prenom.nom@soroc.bj"
                        required
                        autofocus
                        autocomplete="username"
                    />

                    <x-ui.button
                        type="submit"
                        variant="primary"
                        size="lg"
                        class="w-full"
                        loadingText="Envoi en cours..."
                    >
                        Envoyer le lien de réinitialisation
                    </x-ui.button>
                </form>

                <div class="mt-5 text-center">
                    <a href="{{ route('connexion') }}" class="text-xs font-semibold text-brand hover:text-primary transition">
                        &larr; Retour à la connexion
                    </a>
                </div>
            </x-ui.card>
        </div>
    </section>
</x-guest-layout>
