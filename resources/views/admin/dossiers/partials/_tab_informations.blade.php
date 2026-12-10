@php
    $showClientEdit = $errors->any() && $activeTab === 'informations';

    // Pièces du client (photo, CIP, droit taxi…) : aperçu direct dans l'onglet
    $piecesClient = $dossier->activeDocuments->filter(
        fn ($d) => (str_contains((string) $d->type?->value, 'client') && ! str_contains((string) $d->type?->value, 'ancien'))
            || $d->type === \App\Enums\DocumentType::DroitTaxi
    );

    $champ = 'rounded-xl border border-border bg-surface p-3.5 transition hover:border-brand/40';
@endphp

<div data-tab-panel="informations" class="{{ $activeTab === 'informations' ? '' : 'hidden' }} space-y-6">
    <x-ui.card>
        <x-slot name="header">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-foreground">Informations du client</h2>
                    <p class="text-xs text-muted-foreground">Identité, coordonnées et justificatifs du conducteur zémidjan</p>
                </div>

                <div class="flex items-center gap-2">
                    @if ($dossier->client)
                        <x-ui.badge variant="soft">{{ $dossier->client->age }} ans</x-ui.badge>
                    @endif

                    @can('clients.modifier')
                        <x-ui.button
                            variant="outline"
                            size="sm"
                            data-toggle-target="edit-client-form"
                            data-label-closed="Modifier"
                            data-label-open="Fermer l'édition"
                        >
                            {{ $showClientEdit ? "Fermer l'édition" : 'Modifier' }}
                        </x-ui.button>
                    @endcan
                </div>
            </div>
        </x-slot>

        <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div class="{{ $champ }}">
                <dt class="text-xs font-medium text-muted-foreground">Nom complet</dt>
                <dd class="mt-1 font-bold text-foreground">{{ $dossier->client?->nom_complet ?? '—' }}</dd>
            </div>
            <div class="{{ $champ }}">
                <dt class="text-xs font-medium text-muted-foreground">Date de naissance</dt>
                <dd class="mt-1 font-semibold text-foreground">
                    {{ $dossier->client?->date_naissance?->format('d/m/Y') ?? '—' }}
                    @if ($dossier->client)<span class="text-xs font-normal text-muted-foreground">({{ $dossier->client->age }} ans)</span>@endif
                </dd>
            </div>
            <div class="{{ $champ }}">
                <dt class="text-xs font-medium text-muted-foreground">Téléphone</dt>
                <dd class="mt-1 font-semibold text-foreground">
                    @if ($dossier->client?->telephone)
                        <a href="tel:{{ preg_replace('/\s+/', '', $dossier->client->telephone) }}" class="hover:text-primary hover:underline">{{ $dossier->client->telephone }}</a>
                    @else — @endif
                </dd>
            </div>
            <div class="{{ $champ }}">
                <dt class="text-xs font-medium text-muted-foreground">Numéro CIP</dt>
                <dd class="mt-1 font-mono font-semibold text-foreground">{{ $dossier->client?->cip ?? '—' }}</dd>
            </div>
            <div class="{{ $champ }}">
                <dt class="text-xs font-medium text-muted-foreground">Numéro du droit taxi</dt>
                <dd class="mt-1 font-semibold text-primary">{{ $dossier->client?->numero_droit_taxi ?? '—' }}</dd>
            </div>
            <div class="{{ $champ }}">
                <dt class="text-xs font-medium text-muted-foreground">Adresse</dt>
                <dd class="mt-1 font-medium text-foreground">{{ $dossier->client?->adresse ?? '—' }}</dd>
            </div>
            @if ($dossier->client?->localisation)
                <div class="{{ $champ }} sm:col-span-2 lg:col-span-3 space-y-2">
                    <dt class="text-xs font-medium text-muted-foreground">Localisation &amp; point de repère</dt>
                    <dd class="text-sm font-semibold text-foreground">
                        {{ $dossier->client->localisation->point_de_repere }}
                        <span class="block text-xs font-normal text-muted-foreground mt-0.5">
                            {{ collect([$dossier->client->localisation->quartier, $dossier->client->localisation->commune, $dossier->client->localisation->departement])->filter()->implode(' • ') }}
                            ({{ number_format($dossier->client->localisation->latitude, 6) }}, {{ number_format($dossier->client->localisation->longitude, 6) }})
                        </span>
                    </dd>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="{{ $dossier->client->localisation->googleMapsUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-full border border-border bg-background px-3 py-1 text-xs font-semibold text-primary hover:bg-primary-soft transition">
                            Itinéraire Google Maps
                        </a>
                        <a href="{{ $dossier->client->localisation->whatsappShareUrl($dossier->client?->nom_complet) }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-full border border-border bg-background px-3 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition">
                            Partager sur WhatsApp
                        </a>
                    </div>
                </div>
            @endif
        </dl>

        @include('admin.dossiers.partials._document_gallery', [
            'documents' => $piecesClient,
            'title' => 'Photo complète et pièces d\'identité du client',
            'deferred' => ($activeTab ?? '') !== 'informations',
        ])

        @can('clients.modifier')
            <div id="edit-client-form" class="{{ $showClientEdit ? '' : 'hidden' }} mt-6 border-t border-border pt-6">
                <form method="POST" action="{{ route('admin.dossiers.update-client', $dossier) }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @method('PUT')

                    @include('admin.clients.partials._step2_client', [
                        'dossier' => $dossier,
                        'minimumAge' => $minimumAge,
                    ])

                    <div class="sticky bottom-0 -mx-1 flex justify-end border-t border-border bg-background/95 px-1 py-4 backdrop-blur">
                        <x-ui.button type="submit" loadingText="Enregistrement...">
                            Enregistrer les modifications du client
                        </x-ui.button>
                    </div>
                </form>
            </div>
        @endcan
    </x-ui.card>
</div>