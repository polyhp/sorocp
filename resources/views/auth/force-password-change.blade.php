<x-guest-layout title="Changement de mot de passe">
    <section class="bg-surface py-12 sm:py-16">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <x-ui.card padding="p-6 sm:p-8" class="bg-background border border-primary/20 shadow-premium rounded-2xl">
                <div class="text-center space-y-2 mb-6">
                    <x-application-logo class="mx-auto h-14 w-14 rounded-2xl bg-surface p-1 border border-border shadow-sm" />
                    <x-ui.badge variant="warning">Première connexion</x-ui.badge>
                    <h1 class="text-2xl font-extrabold text-foreground">Définir votre mot de passe</h1>
                    <p class="text-sm text-muted-foreground">
                        Votre mot de passe temporaire doit être remplacé avant d'accéder à la plateforme.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="mb-5 rounded-xl bg-destructive/10 border border-destructive/20 px-4 py-3 text-xs sm:text-sm font-medium text-destructive">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.force.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <x-ui.input
                        name="current_password"
                        type="password"
                        label="Mot de passe temporaire actuel"
                        required
                        autocomplete="current-password"
                    />

                    <div class="space-y-1">
                        <x-ui.input
                            name="password"
                            type="password"
                            label="Nouveau mot de passe"
                            required
                            autocomplete="new-password"
                        />
                        <p class="text-xs text-muted-foreground">
                            Minimum 12 caractères avec majuscules, minuscules, chiffres et symboles.
                        </p>
                    </div>

                    <x-ui.input
                        name="password_confirmation"
                        type="password"
                        label="Confirmer le nouveau mot de passe"
                        required
                        autocomplete="new-password"
                    />

                    <div class="pt-2">
                        <x-ui.button
                            type="submit"
                            variant="primary"
                            size="lg"
                            class="w-full"
                            loadingText="Enregistrement..."
                        >
                            Enregistrer mon mot de passe
                        </x-ui.button>
                    </div>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
                    @csrf
                    <button
                        type="submit"
                        data-loading-text="Déconnexion..."
                        class="text-xs font-medium text-muted-foreground hover:text-destructive transition inline-flex items-center gap-1.5"
                    >
                        Se déconnecter
                    </button>
                </form>
            </x-ui.card>
        </div>
    </section>
</x-guest-layout>
