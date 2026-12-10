@props([
    'prefix' => 'loc',
    'localisation' => null,
    'title' => 'Localisation & point de repère',
    'required' => false,
    'readonly' => false,
    'autoMapOnVisible' => false,
    'visitorCompact' => false,
    'label' => 'Domicile',
])

@php
    $p = $prefix ? "{$prefix}_" : '';
    $lat = old("{$p}latitude", $localisation?->latitude ?? '');
    $lng = old("{$p}longitude", $localisation?->longitude ?? '');
    $plusCode = old("{$p}code_unique_map", (is_numeric($lat) && is_numeric($lng)) ? \App\Support\PlusCode::encode((float) $lat, (float) $lng) : '');
    $precision = old("{$p}precision_metres", $localisation?->precision_metres ?? '');
    $commune = old("{$p}commune", $localisation?->commune ?? '');
    $quartier = old("{$p}quartier", $localisation?->quartier ?? '');
    $departement = old("{$p}departement", $localisation?->departement ?? '');
    $repere = old("{$p}point_de_repere", $localisation?->point_de_repere ?? '');
    $source = old("{$p}source", $localisation?->source ?? 'CARTE');
    $wireModel = $attributes->wire('model')->value();
    $communes = ['Cotonou', 'Abomey-Calavi', 'Porto-Novo', 'Sèmè-Podji', 'Ouidah', 'Parakou', 'Bohicon', 'Abomey'];
@endphp

<div
    data-location-picker
    data-prefix="{{ $p }}"
    data-readonly="{{ $readonly ? '1' : '0' }}"
    data-auto-load="{{ $autoMapOnVisible ? '1' : '0' }}"
    data-compact-visitor="{{ $visitorCompact ? '1' : '0' }}"
    data-no-auto-map="{{ $visitorCompact && ! $readonly ? '1' : '0' }}"
    data-search-url="{{ route('admin.geocode.search', [], false) }}"
    data-reverse-url="{{ route('admin.geocode.reverse', [], false) }}"
    @if ($wireModel) data-wire-model="{{ $wireModel }}" @endif
    class="rounded-2xl border border-border bg-surface/60 p-4 space-y-4"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h4 class="text-sm font-bold text-foreground">{{ $title }}</h4>
            @unless ($visitorCompact)
                <p class="text-xs text-muted-foreground">
                    Point de repère terrain et coordonnées GPS (carte Leaflet chargée uniquement sur demande)
                </p>
            @endunless
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @unless ($readonly)
                @unless ($visitorCompact)
                    <button
                        type="button"
                        data-loc-watch
                        aria-pressed="false"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-full border border-emerald-600/35 bg-background px-3.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition"
                    >
                        <span data-loc-watch-dot class="h-2 w-2 rounded-full bg-emerald-500/50"></span>
                        <span data-loc-watch-label>Suivi temps réel</span>
                    </button>
                @endunless

                <button
                    type="button"
                    data-loc-gps
                    class="inline-flex min-h-[38px] items-center gap-1.5 rounded-full border border-primary/30 bg-background px-3.5 py-1.5 text-xs font-semibold text-primary hover:bg-primary-soft transition"
                >
                    {{ $visitorCompact ? 'Ma position' : 'Ma position actuelle' }}
                </button>
            @endunless

            <button
                type="button"
                data-loc-map-toggle
                class="inline-flex min-h-[38px] items-center gap-1.5 rounded-full bg-primary px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark transition"
            >
                {{ $readonly ? 'Voir sur la carte' : ($visitorCompact ? 'Utiliser la carte' : 'Afficher la carte OpenStreetMap') }}
            </button>
        </div>
    </div>

    @if ($visitorCompact)
        @unless ($readonly)
            <div>
                <label for="{{ $p }}code_unique_map" class="mb-1 block text-xs font-semibold text-muted-foreground">
                    Code unique Map (auto-rempli via « Ma position »)
                </label>
                <input
                    id="{{ $p }}code_unique_map"
                    type="text"
                    name="{{ $p }}code_unique_map"
                    value="{{ $plusCode }}"
                    data-loc-pluscode
                    placeholder="Ex: 6FR59C43+7M"
                    class="w-full rounded-xl border-border bg-background text-sm font-mono uppercase tracking-wider text-foreground focus:border-brand focus:ring-brand"
                >
            </div>
        @endunless

        <div data-loc-status class="hidden rounded-xl border border-border bg-background px-3 py-2 text-xs text-muted-foreground" role="status"></div>
        <input type="hidden" name="{{ $p }}latitude" value="{{ $lat }}" data-loc-lat>
        <input type="hidden" name="{{ $p }}longitude" value="{{ $lng }}" data-loc-lng>
        <input type="hidden" name="{{ $p }}precision_metres" value="{{ $precision }}" data-loc-precision>
        <input type="hidden" name="{{ $p }}source" value="{{ $source }}" data-loc-source>
    @else
        <!-- Barre de localisation en temps réel (toujours visible) -->
        <div data-loc-realtime-bar class="rounded-xl border border-border bg-background px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-2 min-w-0">
            <span data-loc-live-dot class="h-2.5 w-2.5 shrink-0 rounded-full {{ $lat !== '' && $lng !== '' ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
            <span data-loc-realtime-text class="font-medium text-foreground truncate">
                @if ($lat !== '' && $lng !== '')
                    Position enregistrée : {{ $lat }}, {{ $lng }} @if (is_numeric($precision)) (±{{ $precision }} m) @endif
                @else
                    Localisation en attente — recherchez un quartier, cliquez sur la carte ou activez le suivi temps réel
                @endif
            </span>
        </div>
        <span data-loc-realtime-meta class="font-mono text-[11px] text-muted-foreground shrink-0">
            {{ $source ?: 'CARTE' }}
        </span>
    </div>

    <!-- Avertissement précision faible (> 100m) ou refus GPS -->
    <div
        data-loc-warning
        class="{{ is_numeric($precision) && (int) $precision > 100 ? '' : 'hidden' }} rounded-xl border border-warning/40 bg-warning/10 px-3.5 py-2.5 text-xs font-medium text-foreground"
        role="alert"
    >
        Attention : la précision GPS actuelle est supérieure à 100 m (<span data-loc-warning-meters>{{ $precision }}</span> m). Déplacez le repère sur la carte ou précisez le point de repère.
    </div>

    <div data-loc-status class="hidden rounded-xl border border-border bg-background px-3 py-2 text-xs text-muted-foreground" role="status"></div>

    @unless ($readonly)
        <!-- Recherche Nominatim via proxy Laravel (debounce 500ms) -->
        <div class="relative space-y-1">
            <label for="{{ $p }}geo_search" class="block text-xs font-medium text-muted-foreground">
                Rechercher un quartier, un carrefour ou une adresse (Bénin)
            </label>
            <input
                id="{{ $p }}geo_search"
                type="search"
                autocomplete="off"
                data-loc-search
                placeholder="Ex: Cadjèhoun Cotonou, Godomey, Ouando Porto-Novo..."
                class="w-full rounded-xl border-border bg-background text-sm text-foreground focus:border-brand focus:ring-brand"
            >
            <div data-loc-search-results class="hidden absolute left-0 right-0 z-30 mt-1 max-h-56 overflow-y-auto rounded-xl border border-border bg-background shadow-lg divide-y divide-border"></div>
        </div>
    @endunless

    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
            <label for="{{ $p }}commune" class="mb-1 block text-xs font-medium text-muted-foreground">Commune</label>
            @if ($readonly)
                <p class="rounded-xl border border-border bg-background px-3 py-2 text-sm font-medium">{{ $commune ?: '—' }}</p>
            @else
                <select id="{{ $p }}commune" name="{{ $p }}commune" data-loc-commune class="w-full rounded-xl border-border bg-background text-sm">
                    <option value="">Sélectionner une commune...</option>
                    @foreach ($communes as $c)
                        <option value="{{ $c }}" @selected($commune === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            @endif
        </div>

        <x-ui.input
            name="{{ $p }}quartier"
            label="Quartier / Arrondissement"
            :value="$quartier"
            data-loc-quartier
            placeholder="Ex: Cadjèhoun, Godomey, Ouando..."
            :readonly="$readonly"
        />

        <x-ui.input
            name="{{ $p }}departement"
            label="Département"
            :value="$departement"
            data-loc-departement
            placeholder="Ex: Littoral, Atlantique, Ouémé"
            :readonly="$readonly"
        />
    </div>

    <x-ui.input
        name="{{ $p }}point_de_repere"
        label="Point de repère{{ $required ? ' *' : '' }}"
        :value="$repere"
        data-loc-repere
        placeholder="Ex: À 100 m après la pharmacie, portail vert à gauche..."
        :required="$required && ! $readonly"
        :readonly="$readonly"
    />

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
        <div>
            <label for="{{ $p }}latitude" class="mb-1 block font-medium text-muted-foreground">Latitude</label>
            <input id="{{ $p }}latitude" type="number" step="0.0000001" name="{{ $p }}latitude" value="{{ $lat }}" data-loc-lat @readonly($readonly) class="w-full rounded-xl border-border bg-background text-xs font-mono">
        </div>
        <div>
            <label for="{{ $p }}longitude" class="mb-1 block font-medium text-muted-foreground">Longitude</label>
            <input id="{{ $p }}longitude" type="number" step="0.0000001" name="{{ $p }}longitude" value="{{ $lng }}" data-loc-lng @readonly($readonly) class="w-full rounded-xl border-border bg-background text-xs font-mono">
        </div>
        <div>
            <label for="{{ $p }}precision_metres" class="mb-1 block font-medium text-muted-foreground">Précision GPS (m)</label>
            <input id="{{ $p }}precision_metres" type="number" min="0" name="{{ $p }}precision_metres" value="{{ $precision }}" data-loc-precision class="w-full rounded-xl border-border bg-background text-xs font-mono" readonly>
        </div>
        <input type="hidden" name="{{ $p }}source" value="{{ $source }}" data-loc-source>
    </div>
    @endif

    <!-- Liens rapides Google Maps & Partage WhatsApp -->
    <div data-loc-links class="{{ $lat !== '' && $lng !== '' ? '' : 'hidden' }} flex flex-wrap items-center gap-2 pt-1">
        <a
            href="{{ $lat !== '' && $lng !== '' ? sprintf('https://www.google.com/maps/dir/?api=1&destination=%s,%s', $lat, $lng) : '#' }}"
            target="_blank"
            rel="noopener"
            data-loc-gmaps
            class="inline-flex items-center gap-1.5 rounded-full border border-border bg-background px-3 py-1.5 text-xs font-semibold text-primary hover:bg-primary-soft transition"
        >
            Itinéraire Google Maps
        </a>
        <a
            href="#"
            target="_blank"
            rel="noopener"
            data-loc-whatsapp
            data-label="{{ $label }}"
            class="inline-flex items-center gap-1.5 rounded-full border border-border bg-background px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition"
        >
            Partager sur WhatsApp
        </a>
    </div>

    <!-- Conteneur carte lazy-loaded + skeleton gris -->
    <div data-loc-map-wrap class="hidden space-y-2">
        <div class="relative h-64 w-full rounded-xl border border-border overflow-hidden">
            <div data-loc-skeleton class="absolute inset-0 bg-border/60 animate-pulse flex items-center justify-center z-20">
                <span class="rounded-full bg-background px-3 py-1 text-xs font-semibold text-muted-foreground shadow-sm">
                    Chargement de la carte OpenStreetMap...
                </span>
            </div>
            <div data-loc-map class="h-full w-full z-10 touch-pan-y"></div>
        </div>
        @unless ($readonly)
            <p class="text-[11px] text-muted-foreground">
                Touchez/cliquez sur la carte ou faites glisser le repère pour ajuster les coordonnées et pré-remplir quartier et commune.
            </p>
        @endunless
    </div>
</div>
