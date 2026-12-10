@php
    $showMotoEdit = $errors->any() && $activeTab === 'moto';
    $motoDocTypes = [
        \App\Enums\DocumentType::CarteGrise->value,
        \App\Enums\DocumentType::PhotoMotoThermiq->value,
        \App\Enums\DocumentType::DroitTaxiElectrique->value,
        \App\Enums\DocumentType::ConventionVente->value,
        \App\Enums\DocumentType::CipAncienProprietaire->value,
    ];
    $motoDocuments = $dossier->activeDocuments->filter(
        fn ($doc) => in_array($doc->type instanceof \App\Enums\DocumentType ? $doc->type->value : (string) $doc->type, $motoDocTypes, true)
    );
@endphp

<div data-tab-panel="moto" class="{{ $activeTab === 'moto' ? '' : 'hidden' }} space-y-6">
    <x-ui.card>
        <x-slot name="header">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-foreground">Moto Thermique</h2>
                    <p class="text-xs text-muted-foreground">Caractéristiques du véhicule remis et justificatifs d'acquisition</p>
                </div>

                @can('clients.modifier')
                    <x-ui.button
                        variant="outline"
                        size="sm"
                        data-toggle-target="edit-moto-form"
                        data-label-closed="Modifier"
                        data-label-open="Fermer l'édition"
                    >
                        {{ $showMotoEdit ? "Fermer l'édition" : 'Modifier' }}
                    </x-ui.button>
                @endcan
            </div>
        </x-slot>

        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Modèle</dt>
                <dd class="mt-1 font-bold text-foreground">{{ $dossier->motoThermiq?->modele ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Immatriculation (plaque)</dt>
                <dd class="mt-1 font-mono font-bold text-primary">{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Numéro de châssis Thermique</dt>
                <dd class="mt-1 font-mono font-semibold text-foreground">{{ $dossier->motoThermiq?->numero_chassis ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">État d'acquisition</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->motoThermiq?->etat_acquisition === 'deuxieme_main' ? 'Deuxième main' : 'Première main' }}</dd>
            </div>
            @if ($dossier->motoThermiq?->carte_grise_ancien_proprietaire)
                <div class="rounded-xl bg-surface border border-border p-3.5 sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-medium text-muted-foreground">Ancien propriétaire (carte grise)</dt>
                    <dd class="mt-1 font-semibold text-foreground">{{ $dossier->motoThermiq?->nom_ancien_proprietaire ?? '—' }}</dd>
                </div>
            @endif
        </dl>

        @include('admin.dossiers.partials._document_gallery', [
            'documents' => $motoDocuments,
            'title' => 'Carte grise, photo Thermique et justificatifs moto',
            'deferred' => ($activeTab ?? '') !== 'moto',
        ])

        @if ($dossier->motoElectrique)
            <div class="mt-6 pt-6 border-t border-border space-y-3">
                <h3 class="text-sm font-bold text-foreground">Moto électrique attribuée au client</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                    <div class="rounded-xl bg-primary-soft/60 border border-primary/20 p-3.5">
                        <dt class="text-xs font-medium text-muted-foreground">Marque &amp; Modèle</dt>
                        <dd class="mt-1 font-bold text-primary">{{ $dossier->motoElectrique->marque }} — {{ $dossier->motoElectrique->modele }}</dd>
                    </div>
                    <div class="rounded-xl bg-primary-soft/60 border border-primary/20 p-3.5">
                        <dt class="text-xs font-medium text-muted-foreground">N° Châssis</dt>
                        <dd class="mt-1 font-mono font-bold text-foreground">{{ $dossier->motoElectrique->numero_chassis }}</dd>
                    </div>
                    <div class="rounded-xl bg-primary-soft/60 border border-primary/20 p-3.5">
                        <dt class="text-xs font-medium text-muted-foreground">N° Moteur / Plaque</dt>
                        <dd class="mt-1 font-semibold text-foreground">
                            {{ $dossier->motoElectrique->numero_moteur ?: '—' }} / {{ $dossier->motoElectrique->immatriculation ?: '—' }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-primary-soft/60 border border-primary/20 p-3.5">
                        <dt class="text-xs font-medium text-muted-foreground">Livrée le</dt>
                        <dd class="mt-1 font-semibold text-foreground">{{ $dossier->livre_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        @endif

        @if (! empty($dossier->motoThermiq?->carte_grise_images))
            @canany(['clients.documents.voir', 'clients.voir'])
                <div class="mt-6 pt-6 border-t border-border space-y-3">
                    <h3 class="text-sm font-semibold text-foreground">Photos de carte grise enregistrées</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @php
                            $placeholderPixel = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
                            $deferMoto = ($activeTab ?? '') !== 'moto';
                        @endphp
                        @foreach ($dossier->motoThermiq->carte_grise_images as $index => $path)
                            @php
                                $carteGriseUrl = route('admin.dossiers.carte-grise', ['dossier' => $dossier, 'index' => $index], false);
                            @endphp
                            <div class="rounded-xl border border-border bg-surface p-3 space-y-2">
                                <img
                                    @if ($deferMoto)
                                        src="{{ $placeholderPixel }}"
                                        data-deferred-src="{{ $carteGriseUrl }}"
                                    @else
                                        src="{{ $carteGriseUrl }}"
                                    @endif
                                    alt="Carte grise {{ $index + 1 }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-40 w-full rounded-lg object-cover border border-border bg-border/40"
                                >
                                <button
                                    type="button"
                                    data-viewer-trigger
                                    data-viewer-url="{{ $carteGriseUrl }}"
                                    data-viewer-title="Carte grise #{{ $index + 1 }}"
                                    data-viewer-pdf="0"
                                    class="text-xs font-semibold text-primary hover:underline"
                                >
                                    Agrandir l'image
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endcanany
        @endif

        @can('clients.modifier')
            <div id="edit-moto-form" class="{{ $showMotoEdit ? '' : 'hidden' }} mt-6 pt-6 border-t border-border">
                <form
                    method="POST"
                    action="{{ route('admin.dossiers.update-moto', $dossier) }}"
                    enctype="multipart/form-data"
                    class="space-y-6"
                >
                    @csrf
                    @method('PUT')

                    @include('admin.clients.partials._step4_moto', [
                        'dossier' => $dossier,
                    ])

                    <div class="flex justify-end pt-4 border-t border-border">
                        <x-ui.button type="submit" loadingText="Enregistrement...">
                            Enregistrer les modifications de la moto
                        </x-ui.button>
                    </div>
                </form>
            </div>
        @endcan
    </x-ui.card>
</div>
