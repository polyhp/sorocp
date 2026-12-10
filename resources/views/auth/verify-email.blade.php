<x-guest-layout title="Vérification e-mail">
    <section class="bg-surface py-12 sm:py-16">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <x-ui.card padding="p-6 sm:p-8" class="bg-background border border-primary/20 shadow-premium rounded-2xl space-y-5">
                <div class="text-center space-y-2">
                    <x-application-logo class="mx-auto h-14 w-14 rounded-2xl bg-surface p-1 border border-border shadow-sm" />
                    <x-ui.badge variant="soft">Vérification</x-ui.badge>
                    <h1 class="text-2xl font-extrabold text-foreground">Vérifiez votre adresse e-mail</h1>
                    <p class="text-sm text-muted-foreground">
                        Cliquez sur le lien reçu par e-mail avant de continuer, ou demandez un nouvel envoi.
                    </p>
                </div>

                @if (session('status') == 'verification-link-sent')
                    <div class="rounded-xl bg-primary-soft border border-brand/20 px-4 py-3 text-sm font-medium text-primary">
                        Un nouveau lien de vérification vient d'être envoyé à votre adresse e-mail.
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                    <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
                        @csrf
                        <x-ui.button type="submit" variant="primary" size="md" class="w-full" loadingText="Envoi...">
                            Renvoyer le lien
                        </x-ui.button>
                    </form>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" data-loading-text="Déconnexion..." class="text-xs font-semibold text-muted-foreground hover:text-destructive transition">
                            Se déconnecter
                        </button>
                    </form>
                </div>
            </x-ui.card>
        </div>
    </section>
</x-guest-layout>
