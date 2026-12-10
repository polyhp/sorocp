<div class="max-w-lg mx-auto my-8 rounded-2xl border border-destructive/25 bg-background p-6 sm:p-8 text-center shadow-soft space-y-4">
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-destructive/10 text-destructive">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
        </svg>
    </div>

    <div class="space-y-1.5">
        <p class="text-xs font-bold uppercase tracking-wider text-destructive">Erreur 403</p>
        <h2 class="text-lg font-bold text-foreground">Accès indisponible</h2>
        <p class="text-sm text-muted-foreground">
            {{ ($exception?->getMessage() ?: null) ?? 'Vous ne disposez pas des autorisations nécessaires pour effectuer cette opération ou consulter ce dossier.' }}
        </p>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
        @auth
            <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-full bg-primary px-5 py-2 text-xs font-semibold text-white hover:bg-primary-dark transition">
                Retour au tableau de bord
            </a>
        @else
            <a href="{{ route('connexion') }}" class="inline-flex items-center rounded-full bg-primary px-5 py-2 text-xs font-semibold text-white hover:bg-primary-dark transition">
                Se connecter
            </a>
        @endauth
    </div>
</div>
