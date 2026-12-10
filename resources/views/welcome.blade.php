<x-guest-layout>
    @php
        $atouts = [
            ['t' => 'Mobilité verte',     's' => 'pour un avenir durable',   'i' => 'M12 21c-4.5 0-8-3.5-8-8 0-5.5 6-10 14-10 0 8-4.5 18-6 18Zm0 0c0-4 2-7.5 6-10'],
            ['t' => 'Gestion sécurisée',  's' => 'de vos dossiers',          'i' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z'],
            ['t' => 'Leasing flexible',   's' => 'sur 9, 12 ou 15 mois',     'i' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z'],
            ['t' => 'Assistance dédiée',  's' => 'à tout moment',            'i' => 'M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z'],
        ];
        $etapes = [
            ['n' => '01', 't' => 'Inscrire',  'd' => 'Dossier du client, du garant et de la moto Thermique, avec toutes les pièces enregistrées en images.'],
            ['n' => '02', 't' => 'Valider',   'd' => 'Vérification des documents, puis signature du contrat de 9, 12 ou 15 mois.'],
            ['n' => '03', 't' => 'Suivre',    'd' => 'Paiements journaliers, retards et impayés calculés automatiquement, sans ressaisie.'],
        ];
    @endphp

    <!-- ============ HERO ============ -->
    <section class="bg-hero relative isolate overflow-hidden">

        <!-- Image : arrière-plan sur téléphone et tablette, bloc plein bord à droite sur ordinateur -->
        <div class="absolute inset-0 z-0 lg:left-auto lg:right-0 lg:w-[62%]" aria-hidden="true">
            <picture class="block h-full w-full">
                <source srcset="{{ asset('images/spiro.webp') }}" type="image/webp">
                <img src="{{ asset('images/spiro.jpg') }}" alt=""
                     class="hero-fade h-full w-full object-cover object-[72%_center] lg:object-center"
                     decoding="async" fetchpriority="high">
            </picture>

            <!-- Voile blanc : texte lisible en haut, moto visible en bas (téléphone) -->
            <div class="absolute inset-0 bg-gradient-to-b from-background via-background/85 to-transparent lg:hidden"></div>
            <!-- Fondu vers le bas (ordinateur) -->
            <div class="absolute inset-x-0 bottom-0 hidden h-40 bg-gradient-to-t from-background to-transparent lg:block"></div>

            <svg viewBox="0 0 360 420" fill="none" class="pointer-events-none absolute left-6 top-8 hidden h-auto w-52 text-brand lg:block" aria-hidden="true">
                <path d="M165 0C72 78 18 195 0 340C38 225 104 115 215 16L165 0Z" fill="currentColor" />
            </svg>

            <div class="absolute right-6 top-6 hidden rounded-2xl border border-white/60 bg-background/80 px-5 py-3 text-right shadow-soft backdrop-blur-md sm:block">
                <p class="text-[11px] font-semibold leading-tight text-muted-foreground">Moto électrique</p>
                <p class="font-display mt-0.5 text-2xl font-bold italic leading-none tracking-tight text-foreground">SPIRO</p>
                <div class="mt-1.5 h-1 w-full rounded-full bg-brand"></div>
            </div>
        </div>

        <!-- Texte -->
        <div class="relative z-10 mx-auto max-w-7xl px-5 sm:px-8">
            <div class="max-w-xl space-y-9 pb-72 pt-14 sm:pb-80 sm:pt-20 lg:max-w-[34rem] lg:pb-44 lg:pt-28">
                <div class="reveal">
                    <x-ui.badge variant="brand" class="gap-2 px-4 py-1.5 text-xs uppercase tracking-[0.14em]">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent" aria-hidden="true"></span>
                        PROJET SOROC-P
                    </x-ui.badge>
                </div>

                <div class="reveal delay-1 space-y-4">
                    <h1 class="font-display text-balance text-2xl font-bold leading-[1.15] tracking-tight text-foreground sm:text-3xl xl:text-4xl">
                        L’outil de gestion
                        <span class="block text-brand">des contrats SOROC</span>
                        de l'étape de renseignement à l'éligibilité. 
                    </h1>

                    <p class="max-w-md text-sm leading-relaxed text-muted-foreground sm:text-base">
                        Inscription des conducteurs, contrats de leasing, paiements journaliers et suivi des impayés : toute l’activité SOROC au même endroit, pour une mobilité électrique durable au Bénin.
                    </p>
                </div>

                <div class="reveal delay-2 flex flex-wrap items-center gap-4">
                    <x-ui.button :href="route('connexion')" variant="primary" size="lg">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                        <span>Se connecter</span><span aria-hidden="true">&rarr;</span>
                    </x-ui.button>

                    <a href="#parcours"
                       class="inline-flex items-center gap-2 rounded-full bg-background/70 px-6 py-3.5 text-sm font-semibold text-primary ring-1 ring-inset ring-border backdrop-blur transition hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                        Découvrir le parcours
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ ATOUTS (panneau flottant) ============ -->
    <section id="a-propos" class="relative z-20 -mt-20 px-5 sm:-mt-24 sm:px-8 lg:-mt-28">
        <div class="mx-auto max-w-7xl">
            <div class="grid gap-px overflow-hidden rounded-3xl border border-border bg-border shadow-premium sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($atouts as $a)
                    <div class="group flex items-center gap-5 bg-background p-7 sm:p-8">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary-soft text-brand transition duration-300 group-hover:bg-primary group-hover:text-white">
                            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $a['i'] }}" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-foreground">{{ $a['t'] }}</h2>
                            <p class="mt-0.5 text-sm text-muted-foreground">{{ $a['s'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ============ PARCOURS ============ -->
    <section id="parcours" class="px-5 py-24 sm:px-8 sm:py-32">
        <div class="mx-auto max-w-7xl">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand">Le parcours</p>
                <h2 class="font-display text-balance mt-4 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">
                    De l’inscription au dernier paiement, tout est suivi.
                </h2>
                <p class="mt-5 text-base leading-relaxed text-muted-foreground sm:text-lg">
                    Chez SOROC, chaque étape est simple, vérifiable et conservée dans l’historique du dossier.
                </p>
            </div>

            <ol class="mt-16 grid gap-6 md:grid-cols-3 lg:gap-8">
                @foreach ($etapes as $e)
                    <li class="group relative overflow-hidden rounded-3xl border border-border bg-surface p-8 transition duration-300 hover:-translate-y-1 hover:bg-background hover:shadow-premium motion-reduce:transform-none sm:p-10">
                        <span class="font-display pointer-events-none absolute -right-2 -top-4 text-8xl font-bold text-primary-soft transition group-hover:text-accent/30" aria-hidden="true">{{ $e['n'] }}</span>
                        <div class="relative">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-primary text-sm font-bold text-white">{{ $loop->iteration }}</span>
                            <h3 class="font-display mt-6 text-xl font-bold text-foreground">{{ $e['t'] }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-muted-foreground sm:text-base">{{ $e['d'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <!-- ============ AIDE ============ -->
    <section id="aide" class="px-5 sm:px-8">
        <div class="mx-auto max-w-7xl">
            <div class="grid items-center gap-8 rounded-[2rem] bg-primary-soft px-8 py-12 sm:px-14 sm:py-16 md:grid-cols-5">
                <div class="md:col-span-3">
                    <h2 class="font-display text-balance text-2xl font-bold tracking-tight text-foreground sm:text-3xl">
                        Besoin d’aide pour accéder à votre compte ?
                    </h2>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-muted-foreground">
                        Les accès SOROC-P sont créés par l’administrateur de SOROC, qui définit les écrans que vous pouvez utiliser. En cas de problème de connexion ou de droits, contactez-le.
                    </p>
                </div>
                <div class="md:col-span-2 md:text-right">
                    <x-ui.button href="#contact" variant="primary" size="lg">
                        <span>Nous contacter</span><span aria-hidden="true">&rarr;</span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </section>

    
</x-guest-layout>