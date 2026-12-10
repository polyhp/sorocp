@php
    $defaultEtape = match (auth()->user()?->getRoleNames()->first()) {
        'visite' => \App\Enums\DossierEtapeAvis::Visite->value,
        'validation' => \App\Enums\DossierEtapeAvis::Validation->value,
        'retrait' => \App\Enums\DossierEtapeAvis::Retrait->value,
        'livraison' => \App\Enums\DossierEtapeAvis::Livraison->value,
        default => \App\Enums\DossierEtapeAvis::Accueil->value,
    };
@endphp

<x-ui.card>
    <x-slot:header>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-foreground">Avis et observations des étapes ({{ $dossier->avis->count() }})</h3>
                <p class="text-xs text-muted-foreground">Avis rédigés par Accueil, Visite, Validation, Retrait et Livraison</p>
            </div>
        </div>
    </x-slot:header>

    @if ($dossier->avis->isEmpty())
        <p class="text-sm text-muted-foreground">Aucun avis enregistré pour ce dossier pour le moment.</p>
    @else
        <div class="space-y-3 mb-5">
            @foreach ($dossier->avis as $avisItem)
                <div class="rounded-xl border border-border bg-surface p-3.5 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-ui.badge :variant="$avisItem->etape->badgeVariant()">
                                {{ $avisItem->etape->label() }}
                            </x-ui.badge>
                            <span class="text-xs font-semibold text-foreground">{{ $avisItem->user?->name ?? 'Agent' }}</span>
                        </div>
                        <span class="text-[11px] text-muted-foreground">{{ $avisItem->created_at?->format('d/m/Y à H:i') }}</span>
                    </div>
                    <p class="text-sm text-foreground leading-relaxed">{{ $avisItem->contenu }}</p>
                </div>
            @endforeach
        </div>
    @endif

    @can('dossiers.avis.rediger')
        <form method="POST" action="{{ route('admin.dossiers.avis.store', $dossier) }}" class="pt-4 border-t border-border space-y-3">
            @csrf
            <input type="hidden" name="etape" value="{{ $defaultEtape }}">
            <div>
                <label for="standalone_avis_contenu" class="block text-xs font-semibold text-foreground mb-1">
                    Ajouter un avis complémentaire
                </label>
                <textarea
                    id="standalone_avis_contenu"
                    name="contenu"
                    rows="2"
                    required
                    minlength="3"
                    maxlength="2000"
                    placeholder="Saisissez votre avis ou observation sur le dossier..."
                    class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
                ></textarea>
            </div>
            <div class="flex justify-end">
                <x-ui.button type="submit" variant="outline" size="sm" loadingText="Ajout...">
                    Enregistrer l'avis
                </x-ui.button>
            </div>
        </form>
    @endcan
</x-ui.card>
