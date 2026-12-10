@props([
    'dossier',
    'size' => 'md',
    'shape' => 'circle',
    'tone' => 'light',
    'enlargeable' => false,
])

@php
    $sizeClasses = match ($size) {
        'sm' => 'h-8 w-8 text-xs',
        'lg' => 'h-16 w-16 text-lg',
        default => 'h-10 w-10 text-xs',
    };

    $shapeClasses = $shape === 'rounded' ? 'rounded-2xl' : 'rounded-full';

    $fallbackToneClasses = $tone === 'dark'
        ? 'bg-white/15 border border-white/25 text-white'
        : 'bg-primary-soft border border-primary/20 text-primary';

    $initials = strtoupper(substr($dossier->client?->nom_complet ?? $dossier->numero ?? 'CL', 0, 2));

    $photoDoc = $dossier->activeDocuments->first(
        fn ($doc) => ($doc->type instanceof \App\Enums\DocumentType ? $doc->type->value : (string) $doc->type) === \App\Enums\DocumentType::PhotoClient->value
    );

    $canViewDocs = auth()->user()?->can('clients.documents.voir') ?? false;
@endphp

@if ($photoDoc && $canViewDocs)
    @php
        $thumbUrl = route('admin.documents.show', ['document' => $photoDoc, 'vue' => 'miniature'], false);
        $fullUrl = route('admin.documents.show', $photoDoc, false);
        $enlargeBorder = $tone === 'dark'
            ? 'border-2 border-white/40 bg-white/10 hover:ring-2 hover:ring-white/40'
            : 'border border-primary/30 bg-surface hover:ring-2 hover:ring-primary/30';
    @endphp

    @if ($enlargeable)
        <button
            type="button"
            data-viewer-trigger
            data-viewer-url="{{ $fullUrl }}"
            data-viewer-title="Photo complète du client — {{ $dossier->client?->nom_complet ?? $dossier->numero }}"
            data-viewer-pdf="0"
            class="group relative {{ $sizeClasses }} {{ $shapeClasses }} overflow-hidden {{ $enlargeBorder }} shrink-0 shadow-sm transition focus:outline-none cursor-zoom-in"
            title="Cliquer pour agrandir la photo"
        >
            <img
                src="{{ $thumbUrl }}"
                alt="{{ $dossier->client?->nom_complet ?? $dossier->numero }}"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105"
            >
        </button>
    @else
        <div class="{{ $sizeClasses }} {{ $shapeClasses }} overflow-hidden border border-border bg-surface shrink-0">
            <img
                src="{{ $thumbUrl }}"
                alt="{{ $dossier->client?->nom_complet ?? $dossier->numero }}"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover"
            >
        </div>
    @endif
@else
    <div class="{{ $sizeClasses }} {{ $shapeClasses }} {{ $fallbackToneClasses }} font-bold flex items-center justify-center shrink-0">
        {{ $initials }}
    </div>
@endif
