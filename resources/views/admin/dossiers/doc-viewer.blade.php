{{--
    Visionneuse de documents (images et PDF) – JavaScript natif (resources/js/document-viewer.js).
    À inclure UNE SEULE FOIS par page qui ouvre des documents :  <x-ui.doc-viewer />
    (Nom volontairement différent de votre ancien <x-ui.document-viewer> pour ne rien écraser.)
--}}
@php
    $btn = 'inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white';
@endphp

<div id="doc-viewer" class="fixed inset-0 z-[100] hidden opacity-0 transition-opacity duration-200 motion-reduce:transition-none"
     role="dialog" aria-modal="true" aria-label="Visionneuse de document" aria-hidden="true">

    <div class="absolute inset-0 bg-primary-dark/95 backdrop-blur-sm" data-viewer-close></div>

    <div class="relative flex h-full flex-col">
        <div class="flex items-center justify-between gap-3 px-3 py-3 text-white sm:px-5">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold sm:text-base" data-viewer-title></p>
                <p class="text-xs text-white/70"><span data-viewer-counter></span></p>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <span class="hidden w-14 text-center text-xs tabular-nums text-white/70 sm:inline" data-image-only data-viewer-zoomlabel>100 %</span>

                <button type="button" data-image-only data-viewer-action="zoom-out" class="{{ $btn }}" aria-label="Zoom arrière" title="Zoom arrière (-)">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197M7.5 10.5h6m4.5 0a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z"/></svg>
                </button>
                <button type="button" data-image-only data-viewer-action="zoom-in" class="{{ $btn }}" aria-label="Zoom avant" title="Zoom avant (+)">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197M10.5 7.5v6m3-3h-6m10.5 0a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z"/></svg>
                </button>
                <button type="button" data-image-only data-viewer-action="rotate-left" class="{{ $btn }}" aria-label="Pivoter à gauche" title="Pivoter à gauche (Maj + R)">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"/></svg>
                </button>
                <button type="button" data-image-only data-viewer-action="rotate-right" class="{{ $btn }}" aria-label="Pivoter à droite" title="Pivoter à droite (R)">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 15 6-6m0 0-6-6m6 6H9a6 6 0 0 0 0 12h3"/></svg>
                </button>
                <button type="button" data-image-only data-viewer-action="reset" class="{{ $btn }} hidden sm:inline-flex" aria-label="Ajuster à l'écran" title="Ajuster à l'écran (0)">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/></svg>
                </button>

                <span class="mx-1 hidden h-6 w-px bg-white/20 sm:block" aria-hidden="true"></span>

                <a href="#" data-viewer-newtab target="_blank" rel="noopener" class="{{ $btn }} hidden sm:inline-flex" aria-label="Ouvrir dans un nouvel onglet" title="Ouvrir dans un nouvel onglet">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                </a>
                <a href="#" data-viewer-download class="{{ $btn }}" aria-label="Télécharger" title="Télécharger">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                </a>
                <button type="button" data-viewer-action="close" class="{{ $btn }}" aria-label="Fermer" title="Fermer (Échap)">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <div class="relative flex-1 overflow-hidden touch-none select-none" data-viewer-stage>
            <img data-viewer-img alt="" draggable="false"
                 class="absolute left-1/2 top-1/2 max-w-none rounded-lg shadow-2xl transition-opacity duration-200" style="transform: translate(-50%, -50%)">
            <iframe data-viewer-frame title="Document PDF" class="absolute inset-0 hidden h-full w-full bg-white" src="about:blank"></iframe>

            <div data-viewer-loader class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <span class="h-10 w-10 animate-spin rounded-full border-4 border-white/20 border-t-white" role="status" aria-label="Chargement"></span>
            </div>

            <div data-viewer-error class="absolute inset-0 hidden items-center justify-center p-6 text-center text-white">
                <div class="max-w-sm space-y-2">
                    <p class="text-base font-semibold">Impossible d'afficher ce fichier</p>
                    <p class="text-sm text-white/70">Le fichier est introuvable, vous n'avez pas le droit de le consulter, ou son format n'est pas pris en charge. Essayez de le télécharger.</p>
                </div>
            </div>
        </div>

        <button type="button" data-viewer-action="prev" class="{{ $btn }} absolute left-3 top-1/2 hidden h-12 w-12 -translate-y-1/2 sm:left-5" aria-label="Document précédent">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
        </button>
        <button type="button" data-viewer-action="next" class="{{ $btn }} absolute right-3 top-1/2 hidden h-12 w-12 -translate-y-1/2 sm:right-5" aria-label="Document suivant">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        </button>

        <p class="hidden px-5 pb-3 text-center text-xs text-white/50 sm:block" data-image-only>
            Molette ou double-clic pour zoomer · glisser pour déplacer · ← → pour changer de document · Échap pour fermer
        </p>
    </div>
</div>