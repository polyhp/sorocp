<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="SOROC-P : plateforme interne de SOROC pour gérer les clients, les contrats de leasing et les paiements de motos électriques au Bénin.">
        <meta name="theme-color" content="#005235">

        <title>{{ $title ?? 'SOROC-P' }} — Plateforme de gestion</title>

        <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpeg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/logo.jpeg') }}">
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-foreground antialiased {{ $compact ? 'bg-surface min-h-dvh flex flex-col justify-center' : 'bg-background min-h-screen flex flex-col' }}">
        @if (! $compact)
        <!-- ============ BOUTON REMONTER EN HAUT ============ -->
        <button id="remonter" type="button" tabindex="-1" aria-hidden="true" aria-label="Remonter en haut de la page" title="Remonter en haut"
                class="pointer-events-none fixed bottom-6 right-6 z-50 flex h-12 w-12 translate-y-6 items-center justify-center rounded-full bg-primary text-white opacity-0 shadow-premium transition-all duration-300 hover:-translate-y-1 hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 motion-reduce:transition-none sm:bottom-8 sm:right-8">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5 12 3m0 0 7.5 7.5M12 3v18" />
            </svg>
        </button>
        @push('scripts')
            @vite('resources/js/pages/guest-scroll.js')
        @endpush
        @endif
        @php
            $links = [
                ['label' => 'Accueil',  'href' => url('/'),         'active' => request()->is('/'),
                 'icon' => 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
                ['label' => 'À propos', 'href' => url('/#a-propos'), 'active' => false,
                 'icon' => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z'],
                ['label' => 'Aide',     'href' => url('/#aide'),    'active' => false,
                 'icon' => 'M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z'],
                ['label' => 'Contact',  'href' => url('/#contact'), 'active' => false,
                 'icon' => 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z'],
            ];
            $espaceUrl = Route::has('admin.dossiers.index') && auth()->check() && auth()->user()->canAny(['clients.voir', 'validate_dossier'])
                ? route('admin.dossiers.index') : url('/dashboard');
        @endphp

        @if (! $compact)
        <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primary focus:px-5 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white">
            Aller au contenu
        </a>

        <!-- ============ HEADER ============ -->
        <header
            x-data="{ scrolled: false }"
            x-init="scrolled = window.scrollY > 8"
            @scroll.window.passive="scrolled = window.scrollY > 8"
            :class="scrolled ? 'shadow-[0_10px_30px_-18px_rgb(0_56_36/0.4)]' : ''"
            class="sticky top-0 z-40 border-b border-border/70 bg-background/90 backdrop-blur-xl transition-shadow duration-300"
        >
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div class="flex h-20 items-center justify-between gap-6">
                    <!-- Logo -->
                    <a href="{{ url('/') }}" class="group flex shrink-0 items-center gap-4 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="SOROC-P – Accueil">
                        <div class="flex items-center gap-2.5">
                            <img
                                src="{{ asset('images/logo.jpeg') }}"
                                alt="Logo SOROC"
                                width="44"
                                height="44"
                                decoding="async"
                                class="h-11 w-11 shrink-0 rounded-xl bg-background object-contain p-0.5 shadow-sm ring-1 ring-border transition-transform duration-300 group-hover:-translate-y-0.5 motion-reduce:transform-none"
                            >
                            <div class="flex flex-col leading-none">
                                <span class="font-display text-xl font-bold italic tracking-tight text-primary sm:text-2xl">SOROC</span>
                                <span class="mt-1 text-[11px] font-medium text-brand">Rouler autrement</span>
                            </div>
                        </div>
                        <span class="hidden h-9 w-px bg-border sm:block" aria-hidden="true"></span>
                        <div class="hidden flex-col leading-none sm:flex">
                            <span class="font-display text-lg font-bold tracking-tight text-foreground">PROJET SOROC-P</span>
                            <span class="mt-1 text-[11px] font-medium text-muted-foreground">Plateforme de gestion</span>
                        </div>
                    </a>

                    <!-- Navigation desktop (boutons blancs) -->
                    <nav class="hidden items-center gap-2 lg:flex" aria-label="Navigation principale">
                        @foreach ($links as $l)
                            <a href="{{ $l['href'] }}"
                               @if ($l['active']) aria-current="page" @endif
                               class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2.5 text-sm shadow-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring
                                      {{ $l['active']
                                            ? 'font-semibold text-primary ring-1 ring-primary/20'
                                            : 'font-medium text-muted-foreground hover:text-primary hover:shadow' }}">
                                <svg class="h-4 w-4 {{ $l['active'] ? 'text-primary' : 'text-brand/70' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $l['icon'] }}" />
                                </svg>
                                <span>{{ $l['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>

                    <!-- CTA desktop -->
                    <div class="hidden shrink-0 lg:block">
                        @auth
                            <x-ui.button :href="$espaceUrl" variant="primary" size="md" :loader="true" loadingText="Ouverture...">
                                <span>Espace gestion</span><span aria-hidden="true">&rarr;</span>
                            </x-ui.button>
                        @else
                            <x-ui.button :href="route('connexion')" variant="primary" size="md" :loader="true" loadingText="Chargement...">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span>Se connecter</span><span aria-hidden="true">&rarr;</span>
                            </x-ui.button>
                        @endauth
                    </div>

                    <!-- Menu mobile : <details> natif -->
<details class="group lg:hidden" data-menu-mobile>
    <summary aria-label="Ouvrir ou fermer le menu"
             class="relative z-50 flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-full border border-border bg-white text-foreground shadow-sm transition hover:bg-primary-soft hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring [&::-webkit-details-marker]:hidden">
        <svg class="h-6 w-6 group-open:hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
        <svg class="hidden h-6 w-6 group-open:block" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
    </summary>

    <!-- Fond sombre cliquable -->
    <div class="fixed inset-x-0 bottom-0 top-20 z-40 bg-foreground/40" aria-hidden="true"></div>

    <!-- Panneau du menu -->
    <div class="fixed inset-x-0 top-20 z-50 max-h-[calc(100dvh-5rem)] overflow-y-auto overscroll-contain border-b border-border bg-white shadow-2xl">
        <nav class="space-y-2 px-4 py-5 sm:px-8" aria-label="Menu mobile">
            @foreach ($links as $l)
                <a href="{{ $l['href'] }}"
                   @if ($l['active']) aria-current="page" @endif
                   class="flex items-center gap-4 rounded-2xl border px-4 py-3.5 text-base transition active:scale-[0.99]
                          {{ $l['active']
                                ? 'border-primary/30 bg-primary-soft font-semibold text-primary'
                                : 'border-border bg-white font-medium text-foreground hover:bg-primary-soft hover:text-primary' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $l['icon'] }}" /></svg>
                    </span>
                    <span class="flex-1">{{ $l['label'] }}</span>
                    <svg class="h-4 w-4 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                </a>
            @endforeach

            <div class="pt-3">
                @auth
                    <x-ui.button :href="$espaceUrl" variant="primary" size="md" class="w-full justify-center" :loader="true" loadingText="Ouverture...">Espace gestion &rarr;</x-ui.button>
                @else
                    <x-ui.button :href="route('connexion')" variant="primary" size="md" class="w-full justify-center" :loader="true" loadingText="Chargement...">Se connecter &rarr;</x-ui.button>
                @endauth
            </div>
        </nav>
    </div>
</details>
                </div>
            </div>
        </header>
        @endif

        <!-- ============ CONTENU ============ -->
        <main id="contenu" class="{{ $compact ? 'w-full' : 'flex-1' }}">
            {{ $slot ?? '' }}
            @yield('content')
        </main>

        @if (! $compact)
        <!-- ============ FOOTER ============ -->
        <div class="relative mt-24 w-full select-none" aria-hidden="true">
            <svg viewBox="0 0 1440 120" fill="none" class="block h-16 w-full sm:h-24" preserveAspectRatio="none">
                <path d="M0,78 C320,26 560,96 920,44 C1150,12 1320,18 1440,34 L1440,120 L0,120 Z" class="fill-accent" />
                <path d="M0,92 C280,46 560,62 900,80 C1140,92 1320,66 1440,56 L1440,120 L0,120 Z" class="fill-primary-dark" />
            </svg>
        </div>

        <footer id="contact" class="relative -mt-px overflow-hidden bg-primary-dark text-white">
            <!-- Silhouettes très discrètes -->
            <div class="pointer-events-none absolute inset-x-0 bottom-0 flex items-end justify-between px-4 opacity-[0.09] sm:px-10" aria-hidden="true">
                <svg viewBox="0 0 260 72" fill="none" class="h-16 w-60 text-white sm:h-24 sm:w-80">
                    <path d="M10 70V56H28V44H48V70M58 70V48L78 40L98 48V70M112 70V24L126 8L140 24V70M126 8V4M150 70V42H196V70M206 70V52H238V70" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M118 40H134M121 54H131M66 56H90M158 52H188" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                </svg>
                <svg viewBox="0 0 260 72" fill="currentColor" class="h-16 w-60 text-white sm:h-24 sm:w-80">
                    <path d="M18 72V48H42V72H18ZM52 72V28L62 18L72 28V72H52ZM84 72V44H122V72H84ZM136 72V20L154 20L160 72H136ZM170 72V12H182L188 72H170ZM212 72V38M212 38C204 34 198 38 194 42M212 38C204 30 198 28 192 32M212 38C220 30 226 28 232 32M212 38C220 34 226 38 230 42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
            </div>

            <div class="relative mx-auto max-w-7xl px-5 pb-8 pt-10 sm:px-8 sm:pt-14">
                <div class="grid gap-12 md:grid-cols-12">
                    <div class="md:col-span-6">
                        <p class="font-display text-2xl font-bold italic tracking-tight sm:text-3xl">SOROC, rouler autrement...</p>
                        <svg viewBox="0 0 260 12" fill="none" class="mt-2 h-3 w-48 text-accent" aria-hidden="true"><path d="M4 9C75 2 185 2 256 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
                        <p class="mt-5 max-w-md text-sm leading-relaxed text-white/80">
                            SOROC-P est la plateforme interne de SOROC : inscription des clients, contrats de leasing, paiements journaliers et suivi des impayés.
                        </p>
                    </div>

                    <nav class="md:col-span-3" aria-label="Liens du pied de page">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-accent">Plateforme</h2>
                        <ul class="mt-4 space-y-3 text-sm">
                            <li><a href="{{ url('/') }}" class="text-white/90 transition hover:text-white">Accueil</a></li>
                            <li><a href="{{ url('/#a-propos') }}" class="text-white/90 transition hover:text-white">À propos</a></li>
                            <li><a href="{{ url('/#aide') }}" class="text-white/90 transition hover:text-white">Aide</a></li>
                            <li><a href="{{ route('connexion') }}" class="text-white/90 transition hover:text-white">Se connecter</a></li>
                        </ul>
                    </nav>

                    <div class="md:col-span-3">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-accent">Contact</h2>
                        <ul class="mt-4 space-y-3 text-sm text-white/90">
                            @if (config('mail.from.address'))
                                <li><a href="mailto:{{ config('mail.from.address') }}" class="transition hover:text-white">{{ config('mail.from.address') }}</a></li>
                            @endif
                            @if (config('soroc.telephone'))
                                <li><a href="tel:{{ preg_replace('/\s+/', '', config('soroc.telephone')) }}" class="transition hover:text-white">{{ config('soroc.telephone') }}</a></li>
                            @endif
                            <li>Cotonou, Bénin</li>
                        </ul>
                    </div>
                </div>

                <div class="mt-12 flex flex-col gap-2 border-t border-white/10 pt-6 text-xs text-white/75 sm:flex-row sm:items-center sm:justify-between">
                    <p>&copy; {{ date('Y') }} SOROC · Plateforme de gestion SOROC-P.</p>
                    <p>Accès réservé au personnel autorisé · Toutes les actions sont tracées.</p>
                </div>
            </div>
        </footer>

        <script>
            // Menu mobile <details> : fermeture fiable sur toutes les actions usuelles
            (function () {
                var menus = document.querySelectorAll('details[data-menu-mobile]');
                if (!menus.length) return;

                // 1) Fermer au clic sur un lien interne
                menus.forEach(function (d) {
                    d.querySelectorAll('a').forEach(function (a) {
                        a.addEventListener('click', function () { d.removeAttribute('open'); });
                    });
                });

                // 2) Fermer au clic en dehors du menu
                document.addEventListener('click', function (e) {
                    menus.forEach(function (d) {
                        if (d.open && !d.contains(e.target)) {
                            d.removeAttribute('open');
                        }
                    });
                });

                // 3) Fermer avec la touche Échap
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        menus.forEach(function (d) { d.removeAttribute('open'); });
                    }
                });

                // 4) Fermer automatiquement si on repasse en desktop
                var mq = window.matchMedia('(min-width: 1024px)');
                var onResize = function () {
                    if (mq.matches) menus.forEach(function (d) { d.removeAttribute('open'); });
                };
                if (mq.addEventListener) mq.addEventListener('change', onResize);
                else mq.addListener(onResize);

                // 5) Fermer au toucher du voile sombre
                document.querySelectorAll('details[data-menu-mobile] > div[aria-hidden="true"]').forEach(function (v) {
                    v.addEventListener('click', function () { v.parentElement.removeAttribute('open'); });
                });
            })();
            
        </script>
        @endif
        @stack('scripts')
    </body>
</html>