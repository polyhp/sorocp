<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-foreground">Assistant d'inscription client (Accueil)</h1>
                <p class="text-xs text-muted-foreground">
                    Sauvegarde automatique en brouillon, compression photo côté client et géolocalisation OpenStreetMap
                </p>
            </div>

            <x-ui.button :href="route('admin.dossiers.index')" variant="outline" size="sm">
                ← Retour aux dossiers
            </x-ui.button>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto">
        @livewire('accueil-inscription-wizard', ['dossierId' => $dossier?->id])
    </div>
</x-admin-layout>
