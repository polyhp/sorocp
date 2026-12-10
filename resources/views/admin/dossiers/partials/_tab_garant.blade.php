@php
    $showGarantEdit = $errors->any() && $activeTab === 'garant';
    $garantDocTypes = [
        \App\Enums\DocumentType::PhotoGarant->value,
        \App\Enums\DocumentType::CipGarant->value,
    ];
    $garantDocuments = $dossier->activeDocuments->filter(
        fn ($doc) => in_array($doc->type instanceof \App\Enums\DocumentType ? $doc->type->value : (string) $doc->type, $garantDocTypes, true)
    );
@endphp

<div data-tab-panel="garant" class="{{ $activeTab === 'garant' ? '' : 'hidden' }} space-y-6">
    <x-ui.card>
        <x-slot name="header">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-foreground">Informations du garant</h2>
                    <p class="text-xs text-muted-foreground">Personne physique se portant caution pour le contrat</p>
                </div>

                @can('clients.modifier')
                    <x-ui.button
                        variant="outline"
                        size="sm"
                        data-toggle-target="edit-garant-form"
                        data-label-closed="Modifier"
                        data-label-open="Fermer l'édition"
                    >
                        {{ $showGarantEdit ? "Fermer l'édition" : 'Modifier' }}
                    </x-ui.button>
                @endcan
            </div>
        </x-slot>

        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Nom complet</dt>
                <dd class="mt-1 font-bold text-foreground">{{ $dossier->garant?->nom_complet ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Lien avec le client</dt>
                <dd class="mt-1 font-semibold text-primary">{{ $dossier->garant?->lien_avec_client ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Profession</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->garant?->profession ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Téléphone</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->garant?->telephone ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Date de naissance</dt>
                <dd class="mt-1 font-semibold text-foreground">{{ $dossier->garant?->date_naissance?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Numéro CIP</dt>
                <dd class="mt-1 font-mono font-semibold text-foreground">{{ $dossier->garant?->cip ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-surface border border-border p-3.5">
                <dt class="text-xs font-medium text-muted-foreground">Adresse</dt>
                <dd class="mt-1 font-medium text-foreground">
                    {{ $dossier->garant?->adresse ?? '—' }}
                    @if ($dossier->garant?->meme_adresse_client)
                        <span class="ml-1 inline-flex rounded-full bg-primary-soft px-2 py-0.5 text-[11px] font-semibold text-primary">Même adresse que le client</span>
                    @endif
                </dd>
            </div>
            @if ($dossier->garant?->lieu_travail)
                <div class="rounded-xl bg-surface border border-border p-3.5">
                    <dt class="text-xs font-medium text-muted-foreground">Lieu de travail</dt>
                    <dd class="mt-1 font-medium text-foreground">{{ $dossier->garant->lieu_travail }}</dd>
                </div>
            @endif
            @if ($dossier->garant?->localisation)
                <div class="rounded-xl bg-surface border border-border p-3.5 sm:col-span-2 lg:col-span-3 space-y-2">
                    <dt class="text-xs font-medium text-muted-foreground">Localisation &amp; point de repère du garant</dt>
                    <dd class="text-sm font-semibold text-foreground">
                        {{ $dossier->garant->localisation->point_de_repere }}
                        <span class="block text-xs font-normal text-muted-foreground mt-0.5">
                            {{ collect([$dossier->garant->localisation->quartier, $dossier->garant->localisation->commune])->filter()->implode(' • ') }}
                            ({{ number_format($dossier->garant->localisation->latitude, 6) }}, {{ number_format($dossier->garant->localisation->longitude, 6) }})
                        </span>
                    </dd>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="{{ $dossier->garant->localisation->googleMapsUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-full border border-border bg-background px-3 py-1 text-xs font-semibold text-primary hover:bg-primary-soft transition">
                            Itinéraire Google Maps
                        </a>
                        <a href="{{ $dossier->garant->localisation->whatsappShareUrl('Garant ' . ($dossier->garant?->nom_complet ?? '')) }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-full border border-border bg-background px-3 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition">
                            Partager sur WhatsApp
                        </a>
                    </div>
                </div>
            @endif
        </dl>

        @include('admin.dossiers.partials._document_gallery', [
            'documents' => $garantDocuments,
            'title' => 'Photo complète et CIP du garant',
            'deferred' => ($activeTab ?? '') !== 'garant',
        ])

        @can('clients.modifier')
            <div id="edit-garant-form" class="{{ $showGarantEdit ? '' : 'hidden' }} mt-6 pt-6 border-t border-border">
                <form
                    method="POST"
                    action="{{ route('admin.dossiers.update-garant', $dossier) }}"
                    enctype="multipart/form-data"
                    class="space-y-6"
                >
                    @csrf
                    @method('PUT')

                    @include('admin.clients.partials._step3_garant', [
                        'dossier' => $dossier,
                        'minimumAge' => $minimumAge,
                    ])

                    <div class="flex justify-end pt-4 border-t border-border">
                        <x-ui.button type="submit" loadingText="Enregistrement...">
                            Enregistrer les modifications du garant
                        </x-ui.button>
                    </div>
                </form>
            </div>
        @endcan
    </x-ui.card>
</div>
