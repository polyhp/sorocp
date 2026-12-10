<x-admin-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-foreground">Types de contrat</h1>
            <p class="text-xs text-muted-foreground hidden sm:block">Tarifs journaliers (9, 12, 15 mois), jours payants et historique par date d'effet</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-xl bg-primary-soft border border-brand/20 px-4 py-3 text-sm font-medium text-primary">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @foreach ($contractTypes as $contractType)
                <x-ui.card class="bg-background flex flex-col justify-between space-y-5">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.badge variant="brand">{{ $contractType->duree_mois }} mois</x-ui.badge>
                            <span class="text-xs font-mono text-muted-foreground">{{ $contractType->code }}</span>
                        </div>

                        <div>
                            <h2 class="text-lg font-bold text-foreground">{{ $contractType->libelle }}</h2>
                            <p class="mt-1 text-2xl font-extrabold text-primary">
                                {{ number_format($contractType->prix_journalier_actuel, 0, ',', ' ') }} FCFA
                                <span class="text-xs font-medium text-muted-foreground">/ jour payant</span>
                            </p>
                            <p class="text-xs text-muted-foreground mt-1">
                                Durée de recouvrement : <strong>{{ $contractType->jours_payants }} jours</strong> (hors dimanches)
                            </p>
                        </div>

                        <form method="POST" action="{{ route('admin.parametres.types-contrat.update', $contractType) }}" class="space-y-3 pt-3 border-t border-border">
                            @csrf
                            @method('PUT')

                            <x-ui.input
                                name="nouveau_prix_journalier"
                                type="number"
                                min="100"
                                label="Nouveau prix journalier (FCFA)"
                                :value="$contractType->prix_journalier_actuel"
                                required
                            />

                            <x-ui.input
                                name="jours_payants"
                                type="number"
                                min="1"
                                label="Nombre de jours payants"
                                :value="$contractType->jours_payants"
                                required
                            />

                            <x-ui.input
                                name="date_effet"
                                type="date"
                                label="Date d'effet"
                                :value="now()->toDateString()"
                                required
                            />

                            <x-ui.input
                                name="commentaire"
                                type="text"
                                label="Commentaire (optionnel)"
                                placeholder="Ex : Révision tarifaire T1"
                            />

                            <x-ui.button type="submit" variant="primary" size="md" class="w-full">
                                Enregistrer le tarif
                            </x-ui.button>
                        </form>
                    </div>

                    <!-- Historique des tarifs -->
                    <div class="pt-4 border-t border-border space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Historique des prix</p>
                        <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                            @forelse ($contractType->priceHistories as $history)
                                <div class="rounded-xl bg-surface border border-border px-3 py-2 text-xs space-y-0.5">
                                    <div class="flex items-center justify-between font-semibold text-foreground">
                                        <span>{{ number_format($history->nouveau_prix_journalier, 0, ',', ' ') }} FCFA</span>
                                        <span class="text-brand">Effet : {{ $history->date_effet->format('d/m/Y') }}</span>
                                    </div>
                                    <p class="text-[11px] text-muted-foreground">
                                        @if ($history->ancien_prix_journalier !== null)
                                            Ancien : {{ number_format($history->ancien_prix_journalier, 0, ',', ' ') }} FCFA ·
                                        @endif
                                        {{ $history->modificateur?->name ?? 'Système' }}
                                    </p>
                                    @if ($history->commentaire)
                                        <p class="text-[11px] text-muted-foreground italic">{{ $history->commentaire }}</p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-muted-foreground">Aucun historique.</p>
                            @endforelse
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    </div>
</x-admin-layout>
