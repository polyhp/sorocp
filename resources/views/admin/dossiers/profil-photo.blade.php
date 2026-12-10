{{--
    Photo de profil d'un dossier = la photo complète du client, à la place de l'avatar.
    Repli automatique sur les initiales si la photo est absente ou illisible.

      <x-admin.profile-photo :dossier="$dossier" size="sm" />                                         (liste)
      <x-admin.profile-photo :dossier="$dossier" size="lg" shape="rounded" tone="dark" :enlargeable="true" />   (fiche)

    Props : size sm|md|lg|xl · shape circle|rounded · tone light|dark (fond sombre) · enlargeable (ouvre la visionneuse)
    Prérequis : relation Dossier::photoClient() (voir INSTALLATION.md) et route admin.dossiers.documents.show
--}}
@props(['dossier', 'size' => 'md', 'shape' => 'circle', 'tone' => 'light', 'enlargeable' => false])

@php
    $tailles = [
        'sm' => 'h-9 w-9 text-xs',
        'md' => 'h-11 w-11 text-sm',
        'lg' => 'h-20 w-20 text-xl sm:h-24 sm:w-24 sm:text-2xl',
        'xl' => 'h-24 w-24 text-2xl sm:h-32 sm:w-32 sm:text-3xl',
    ];
    $forme = $shape === 'rounded' ? 'rounded-2xl' : 'rounded-full';
    $sombre = $tone === 'dark';

    $nom = $dossier->client?->nom_complet ?? $dossier->numero;
    // mb_* : substr() peut couper un caractère accentué et provoquer une erreur UTF-8
    $initiales = collect(preg_split('/\s+/', trim((string) $nom)))->filter()->take(2)
        ->map(fn ($mot) => mb_strtoupper(mb_substr($mot, 0, 1)))->implode('');

    $photo = $dossier->photoClient;
    $miniature = $photo ? route('admin.dossiers.documents.show', [$dossier, $photo, 'vue' => 'miniature']) : null;
    $complet = $photo ? route('admin.dossiers.documents.show', [$dossier, $photo, 'vue' => 'complet']) : null;
    $telecharger = $photo ? route('admin.dossiers.documents.show', [$dossier, $photo, 'vue' => 'complet', 'telecharger' => 1]) : null;

    $anneau = $sombre ? 'ring-white/30 hover:ring-white' : 'ring-primary-soft hover:ring-brand';
@endphp

<div {{ $attributes->class(['relative shrink-0', $forme, $tailles[$size] ?? $tailles['md']]) }}>
    <span class="flex h-full w-full items-center justify-center font-bold {{ $forme }} {{ $sombre ? 'border border-white/20 bg-white/15 text-white' : 'bg-primary-soft text-primary' }}"
          aria-hidden="{{ $photo ? 'true' : 'false' }}">{{ $initiales }}</span>

    @if ($photo && $enlargeable)
        <button type="button"
                data-viewer-open
                data-viewer-group="dossier-{{ $dossier->id }}"
                data-viewer-id="doc-{{ $photo->id }}"
                data-viewer-src="{{ $complet }}"
                data-viewer-download="{{ $telecharger }}"
                data-viewer-type="image"
                data-viewer-title="Photo complète — {{ $nom }}"
                aria-label="Agrandir la photo de {{ $nom }}"
                class="group absolute inset-0 overflow-hidden {{ $forme }} ring-2 {{ $anneau }} transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-brand/50">
            <img src="{{ $miniature }}" alt="Photo de {{ $nom }}" loading="lazy" decoding="async"
                 onerror="this.remove()"
                 class="h-full w-full bg-background object-cover object-[50%_12%]">
            <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-primary-dark/55 text-white opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                <svg class="h-1/3 w-1/3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6"/></svg>
            </span>
        </button>
    @elseif ($photo)
        <img src="{{ $miniature }}" alt="Photo de {{ $nom }}" loading="lazy" decoding="async"
             onerror="this.remove()"
             class="absolute inset-0 h-full w-full {{ $forme }} bg-background object-cover object-[50%_12%] ring-2 {{ $sombre ? 'ring-white/30' : 'ring-primary-soft' }}">
    @endif
</div>