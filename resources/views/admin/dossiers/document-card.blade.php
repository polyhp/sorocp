{{--
    Carte d'un document : miniature + libellé + conformité. Un clic ouvre la visionneuse (galerie du dossier).
    Champs réels du modèle Document : type (enum DocumentType), chemin_prive, nom_original, format, taille_octets, est_conforme.
--}}
@props(['doc', 'dossier', 'group' => null])

@php
    $libelle = $doc->type?->label() ?? 'Document';

    $format = strtolower((string) $doc->format);
    $estPdf = str_contains($format, 'pdf')
        || str_ends_with(strtolower((string) $doc->nom_original), '.pdf')
        || str_ends_with(strtolower((string) $doc->chemin_prive), '.pdf');

    $vignette = route('admin.dossiers.documents.show', [$dossier, $doc, 'vue' => 'miniature']);
    $complet = route('admin.dossiers.documents.show', [$dossier, $doc, 'vue' => 'complet']);
    $telecharger = route('admin.dossiers.documents.show', [$dossier, $doc, 'vue' => 'complet', 'telecharger' => 1]);

    $octets = (int) $doc->taille_octets;
    $taille = $octets > 0
        ? ($octets >= 1048576 ? number_format($octets / 1048576, 1, ',', ' ').' Mo' : number_format($octets / 1024, 0, ',', ' ').' Ko')
        : null;
@endphp

<button type="button"
        data-viewer-open
        data-viewer-group="{{ $group ?? 'dossier-'.$dossier->id }}"
        data-viewer-id="doc-{{ $doc->id }}"
        data-viewer-src="{{ $complet }}"
        data-viewer-download="{{ $telecharger }}"
        data-viewer-type="{{ $estPdf ? 'pdf' : 'image' }}"
        data-viewer-title="{{ $libelle }}"
        aria-label="Ouvrir : {{ $libelle }}"
        {{ $attributes->class(['group block w-full overflow-hidden rounded-2xl border border-border bg-background text-left transition hover:-translate-y-0.5 hover:border-brand/50 hover:shadow-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring motion-reduce:transform-none']) }}>

    <div class="relative aspect-[4/3] w-full overflow-hidden bg-surface">
        @if ($estPdf)
            <div class="flex h-full w-full flex-col items-center justify-center gap-1 text-brand">
                <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                <span class="text-xs font-semibold">PDF</span>
            </div>
        @else
            <img src="{{ $vignette }}" alt="{{ $libelle }}" loading="lazy" decoding="async"
                 onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'flex h-full w-full items-center justify-center px-2 text-center text-xs text-muted-foreground',textContent:'Aperçu indisponible'}))"
                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105 motion-reduce:transform-none">
        @endif

        <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-primary-dark/40 text-white opacity-0 transition group-hover:opacity-100">
            <span class="rounded-full bg-primary px-3.5 py-1.5 text-xs font-semibold">Ouvrir</span>
        </span>
    </div>

    <div class="flex items-center justify-between gap-2 p-3">
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-foreground">{{ $libelle }}</p>
            @if ($taille)<p class="text-xs text-muted-foreground">{{ $taille }}</p>@endif
        </div>

        @if ($doc->est_conforme === true)
            <span class="shrink-0 rounded-full bg-primary-soft px-2.5 py-0.5 text-[11px] font-semibold text-primary">Conforme</span>
        @elseif ($doc->est_conforme === false)
            <span class="shrink-0 rounded-full bg-destructive/10 px-2.5 py-0.5 text-[11px] font-semibold text-destructive" @if ($doc->commentaire) title="{{ $doc->commentaire }}" @endif>Non conforme</span>
        @else
            <span class="shrink-0 rounded-full bg-surface px-2.5 py-0.5 text-[11px] font-semibold text-muted-foreground">À vérifier</span>
        @endif
    </div>
</button>