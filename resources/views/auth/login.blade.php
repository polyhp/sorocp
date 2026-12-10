<x-guest-layout title="Connexion" :compact="true">
    <section class="min-h-dvh w-full flex items-center justify-center bg-surface px-3 py-3 sm:px-6 sm:py-6">
        <div class="w-full max-w-4xl">
            <div class="rounded-2xl bg-background border border-primary/20 shadow-premium overflow-hidden grid grid-cols-1 lg:grid-cols-12">
                <!-- Colonne gauche : visuel SPIRO compact sur mobile, pleine hauteur sur desktop -->
                <div class="relative lg:col-span-6 h-28 sm:h-40 lg:h-auto bg-primary-dark overflow-hidden">
                    <picture class="block h-full w-full">
                        <source srcset="{{ asset('images/spiro2.webp') }}" type="image/webp">
                        <img
                            src="{{ asset('images/spiro2.jpg') }}"
                            alt="Moto électrique SPIRO — SOROC-P"
                            decoding="async"
                            fetchpriority="high"
                            class="h-full w-full object-cover object-center"
                        >
                    </picture>
                    <div class="absolute inset-0 bg-gradient-to-t from-primary-dark/85 via-primary-dark/25 to-transparent"></div>

                    <a
                        href="{{ url('/') }}"
                        class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-white border border-border px-3.5 py-1.5 text-xs font-semibold text-foreground shadow-md hover:bg-primary-soft hover:text-primary transition"
                    >
                        <span aria-hidden="true">&larr;</span>
                        <span>Accueil</span>
                    </a>

                    <div class="absolute inset-x-0 bottom-0 p-3.5 sm:p-6 text-white space-y-1">
                        <span class="hidden sm:inline-flex items-center rounded-full bg-white/15 backdrop-blur-sm border border-white/20 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-accent">
                            Mobilité électrique
                        </span>
                        <p class="font-display text-sm sm:text-xl font-bold leading-snug">
                            SOROC, rouler autrement...
                        </p>
                        <p class="hidden lg:block text-xs text-white/85 max-w-sm">
                            Gestion des dossiers conducteurs, contrats de leasing et suivi journalier.
                        </p>
                    </div>
                </div>

                <!-- Colonne droite : formulaire compact tenant sur un seul écran sans scroll -->
                <div class="lg:col-span-6 p-4 sm:p-7 lg:p-8 flex flex-col justify-center">
                    <div class="text-center space-y-1.5 mb-4">
                        <div class="flex items-center justify-center gap-2.5">
                            <x-application-logo class="h-10 w-10 rounded-xl bg-surface p-0.5 border border-border shadow-sm" />
                            <x-ui.badge variant="soft">Accès sécurisé</x-ui.badge>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-foreground">Connexion à SOROC-P</h1>
                        <p class="text-xs sm:text-sm text-muted-foreground">
                            Connectez-vous avec vos identifiants professionnels.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="mb-3 rounded-xl bg-primary-soft border border-brand/20 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-primary">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-3 rounded-xl bg-destructive/10 border border-destructive/20 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-destructive">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('connexion') }}" class="space-y-3.5">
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

                        <x-ui.input
                            name="password"
                            type="password"
                            label="Mot de passe"
                            placeholder="Votre mot de passe"
                            required
                            autocomplete="current-password"
                        />

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
                            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                                <input
                                    id="remember_me"
                                    type="checkbox"
                                    name="remember"
                                    class="rounded border-border text-primary focus:ring-brand"
                                >
                                <span class="text-muted-foreground">Se souvenir de moi</span>
                            </label>

                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="font-medium text-brand hover:text-primary transition">
                                    Mot de passe oublié ?
                                </a>
                            @endif
                        </div>

                        <div class="pt-1">
                            <x-ui.button
                                type="submit"
                                variant="primary"
                                size="md"
                                class="w-full py-3"
                                loadingText="Connexion en cours..."
                            >
                                <span>Se connecter</span>
                                <span aria-hidden="true">&rarr;</span>
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</x-guest-layout>
