<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'SOROC-P' }} — Espace de gestion</title>

        <!-- Favicon -->
        <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpeg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/logo.jpeg') }}">
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <meta name="theme-color" content="#005235">

        <!-- Styles & Scripts (polices auto-hébergées + JS découpé) -->
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/pages/admin-shell.js'])
    </head>
    <body class="font-sans text-foreground antialiased bg-surface">
        @php
            $menuItems = $adminMenu ?? [];
            $trail = $breadcrumbs ?? [];
            $iconPaths = [
                'home' => 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
                'users' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
                'settings' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
                'shield' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
            ];
        @endphp

        <div class="flex items-start bg-surface">
            <!-- Overlay mobile (ferme au tap) -->
            <div
                id="admin-sidebar-overlay"
                class="fixed inset-0 z-40 bg-foreground/50 backdrop-blur-sm transition-opacity duration-200 opacity-0 pointer-events-none lg:hidden"
                aria-hidden="true"
            ></div>

            <!-- Sidebar gauche (tiroir fluide sur mobile, fixe et repliable sur desktop) -->
            <aside
                id="admin-sidebar"
                class="fixed inset-y-0 left-0 z-50 w-72 sm:w-64 lg:w-64 bg-primary-dark border-r border-primary/40 flex flex-col transform transition-all duration-200 ease-out -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 shrink-0 h-dvh lg:h-screen"
                aria-label="Barre latérale"
            >
                <!-- En-tête sidebar -->
                <div class="h-16 px-4 flex items-center justify-between border-b border-white/10 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0 text-white">
                        <div class="w-10 h-10 rounded-xl bg-background p-0.5 flex items-center justify-center shrink-0 shadow-sm overflow-hidden">
                            <img src="{{ asset('images/logo.jpeg') }}" alt="SOROC-P" decoding="async" class="h-full w-full object-contain rounded-lg">
                        </div>
                        <div class="min-w-0" data-sidebar-label>
                            <span class="text-base font-extrabold tracking-tight text-white block leading-none">
                                SOROC<span class="text-accent">-P</span>
                            </span>
                            <span class="text-[10px] font-medium text-white/80 block mt-1 truncate">
                                Rouler autrement
                            </span>
                        </div>
                    </a>

                    <!-- Replier / déplier sur desktop -->
                    <button
                        type="button"
                        data-sidebar-collapse
                        aria-expanded="true"
                        class="hidden lg:inline-flex items-center justify-center h-8 w-8 rounded-full text-white/80 hover:bg-white/15 hover:text-white transition"
                        title="Replier / déplier le menu"
                        aria-label="Replier ou déplier la barre latérale"
                    >
                        <svg data-sidebar-collapse-icon class="w-4 h-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>

                    <!-- Fermer sur mobile (cible tactile confortable) -->
                    <button
                        type="button"
                        data-sidebar-close
                        class="lg:hidden inline-flex items-center justify-center h-10 w-10 rounded-full text-white hover:bg-white/15 active:scale-95 transition"
                        aria-label="Fermer le menu"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Navigation (défilement fluide) -->
                <nav class="flex-1 px-3 py-5 space-y-2 overflow-y-auto w-full" aria-label="Menu principal">
                    @foreach ($menuItems as $item)
                        @php
                            $iconPath = $iconPaths[$item['icon'] ?? 'home'] ?? $iconPaths['home'];
                        @endphp

                        @if (empty($item['children']))
                            <a
                                href="{{ $item['href'] }}"
                                data-nav-loader="true"
                                title="{{ $item['label'] }}"
                                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-white transition {{ $item['is_active'] ? 'bg-brand shadow-sm ring-1 ring-white/25' : 'hover:bg-white/10' }}"
                            >
                                <svg class="w-5 h-5 shrink-0 {{ $item['is_active'] ? 'text-white' : 'text-accent' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                                </svg>
                                <span class="truncate text-white" data-sidebar-label>{{ $item['label'] }}</span>
                            </a>
                        @else
                            <div data-sidebar-group class="space-y-1">
                                <button
                                    type="button"
                                    data-sidebar-group-btn
                                    aria-expanded="{{ $item['is_active'] ? 'true' : 'false' }}"
                                    title="{{ $item['label'] }}"
                                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-white transition {{ $item['is_active'] ? 'bg-primary ring-1 ring-white/20' : 'hover:bg-white/10' }}"
                                >
                                    <span class="flex items-center gap-3 min-w-0">
                                        <svg class="w-5 h-5 shrink-0 {{ $item['is_active'] ? 'text-white' : 'text-accent' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                                        </svg>
                                        <span class="truncate text-white" data-sidebar-label>{{ $item['label'] }}</span>
                                    </span>
                                    <svg data-sidebar-chevron data-sidebar-label class="w-4 h-4 shrink-0 transition-transform duration-200 text-white/80 {{ $item['is_active'] ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>

                                <div data-sidebar-submenu class="pl-5 pr-1 space-y-1 {{ $item['is_active'] ? '' : 'hidden' }}">
                                    @foreach ($item['children'] as $child)
                                        <a
                                            href="{{ $child['href'] }}"
                                            data-nav-loader="true"
                                            class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-white transition {{ $child['is_active'] ? 'bg-brand shadow-sm ring-1 ring-white/25' : 'text-white/90 hover:bg-white/10 hover:text-white' }}"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $child['is_active'] ? 'bg-white' : 'bg-accent' }}"></span>
                                            <span class="truncate text-white">{{ $child['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </nav>

                <!-- Pied de sidebar -->
                <div class="p-3 border-t border-white/10 shrink-0">
                    <div class="rounded-xl bg-white/10 px-3 py-2.5 flex items-center gap-3 border border-white/10">
                        <div class="w-8 h-8 rounded-full bg-brand text-white font-bold text-xs flex items-center justify-center shrink-0">
                            {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="min-w-0" data-sidebar-label>
                            <p class="text-xs font-semibold text-white truncate">
                                {{ auth()->user()?->name ?? 'Utilisateur' }}
                            </p>
                            <p class="text-[11px] font-medium text-accent truncate">
                                {{ auth()->user()?->getRoleNames()->first() ?? 'Aucun rôle' }}
                            </p>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Zone droite (Contenu) -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Barre haute (Top Navbar) -->
                <header class="sticky top-0 z-30 bg-background/95 backdrop-blur-md border-b border-border px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            data-sidebar-open
                            aria-controls="admin-sidebar"
                            aria-expanded="false"
                            class="lg:hidden inline-flex items-center justify-center h-10 w-10 rounded-full text-foreground border border-border hover:bg-primary-soft hover:text-primary active:scale-95 transition focus:outline-none focus:ring-2 focus:ring-ring"
                            aria-label="Ouvrir le menu"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <div class="min-w-0 space-y-0.5">
                            @if (! empty($trail))
                                <nav class="flex items-center gap-1.5 text-xs text-muted-foreground overflow-x-auto whitespace-nowrap" aria-label="Fil d'Ariane">
                                    @foreach ($trail as $idx => $crumb)
                                        @if ($idx > 0)
                                            <span aria-hidden="true">/</span>
                                        @endif
                                        @if ($crumb['url'] && $idx < count($trail) - 1)
                                            <a href="{{ $crumb['url'] }}" class="hover:text-brand transition">{{ $crumb['label'] }}</a>
                                        @else
                                            <span class="{{ $idx === count($trail) - 1 ? 'font-semibold text-primary' : '' }}">{{ $crumb['label'] }}</span>
                                        @endif
                                    @endforeach
                                </nav>
                            @endif

                            @isset($header)
                                <div class="truncate text-lg font-bold text-foreground">
                                    {{ $header }}
                                </div>
                            @endisset
                        </div>
                    </div>

                    <!-- Menu utilisateur & Badge SSE temps réel -->
                    <div class="flex items-center gap-3 shrink-0" data-user-menu>
                        <a
                            href="{{ route('dashboard') }}"
                            title="Notifications en temps réel"
                            class="relative inline-flex items-center justify-center h-9 w-9 rounded-full border border-border bg-surface text-muted-foreground hover:text-primary transition"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            <span
                                data-sse-badge
                                data-stream-url="{{ route('admin.notifications.stream', [], false) }}"
                                class="hidden absolute -top-1 -right-1 h-4 min-w-[16px] px-1 rounded-full bg-destructive text-white text-[10px] font-bold flex items-center justify-center"
                            >0</span>
                        </a>

                        <x-ui.badge variant="soft" class="hidden sm:inline-flex uppercase">
                            {{ auth()->user()?->getRoleNames()->first() ?? 'Compte' }}
                        </x-ui.badge>

                        <div class="relative">
                            <button
                                type="button"
                                data-user-menu-btn
                                aria-expanded="false"
                                class="flex items-center gap-2 px-3 py-1.5 rounded-full border border-border bg-background hover:border-brand transition text-sm font-medium text-foreground"
                            >
                                <span class="w-7 h-7 rounded-full bg-primary text-background text-xs font-bold flex items-center justify-center">
                                    {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}
                                </span>
                                <span class="hidden md:inline max-w-[140px] truncate">
                                    {{ auth()->user()?->name ?? 'Utilisateur' }}
                                </span>
                                <svg data-user-menu-chevron class="w-4 h-4 text-muted-foreground transition-transform" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>

                            <div
                                data-user-menu-panel
                                class="hidden absolute right-0 mt-2 w-48 rounded-2xl bg-background shadow-premium border border-border py-1.5 z-50"
                            >
                                @if (Route::has('profile.edit'))
                                    <a
                                        href="{{ route('profile.edit') }}"
                                        data-nav-loader="true"
                                        class="block px-4 py-2 text-sm text-foreground hover:bg-primary-soft hover:text-primary transition"
                                    >
                                        Mon profil
                                    </a>
                                @endif

                                @if (Route::has('logout'))
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            data-loading-text="Déconnexion..."
                                            class="w-full text-left px-4 py-2 text-sm font-medium text-destructive hover:bg-destructive/10 transition inline-flex items-center gap-2"
                                        >
                                            Déconnexion
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </header>

                <!-- Contenu principal -->
                <main class="p-4 sm:p-6 lg:p-8 bg-surface">
                    {{ $slot ?? '' }}
                    @yield('content')
                </main>
            </div>
        </div>

        @can('clients.documents.voir')
            <x-ui.document-viewer />
        @endcan

        <div data-sse-toast role="status" class="hidden fixed bottom-4 right-4 z-50 max-w-sm rounded-2xl border border-primary/30 bg-background px-4 py-3 text-xs font-semibold text-foreground shadow-lg"></div>

        @vite('resources/js/pages/notifications-sse.js')
        @stack('scripts')
    </body>
</html>
