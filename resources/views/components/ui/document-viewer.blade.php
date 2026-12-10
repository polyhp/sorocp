@props([
    'model' => 'viewerOpen',
    'urlExpr' => 'viewerUrl',
    'titleExpr' => 'viewerTitle',
    'isPdfExpr' => 'viewerIsPdf',
])

@once
    <div
        id="soroc-document-viewer"
        class="fixed inset-0 z-[70] hidden items-center justify-center bg-foreground/80 backdrop-blur-sm p-3 sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-labelledby="soroc-viewer-title"
    >
        <div class="w-full max-w-5xl rounded-2xl bg-background border border-border shadow-xl overflow-hidden flex flex-col max-h-[92vh]">
            <!-- Barre d'outils (Zoom + Rotation + Ouvrir + Fermer) -->
            <div class="px-4 sm:px-5 py-3 border-b border-border flex flex-wrap items-center justify-between gap-3 bg-background">
                <h3 id="soroc-viewer-title" class="text-sm font-bold text-foreground truncate max-w-xs sm:max-w-md">Document</h3>

                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <div id="soroc-viewer-image-controls" class="inline-flex items-center gap-1.5">
                        <button type="button" data-viewer-action="zoom-out" class="px-2.5 py-1 rounded-full border border-border text-xs font-semibold text-foreground hover:bg-primary-soft hover:text-primary transition" title="Dézoomer">
                            &minus;
                        </button>
                        <span id="soroc-viewer-zoom-label" class="text-xs font-mono text-muted-foreground w-12 text-center">100%</span>
                        <button type="button" data-viewer-action="zoom-in" class="px-2.5 py-1 rounded-full border border-border text-xs font-semibold text-foreground hover:bg-primary-soft hover:text-primary transition" title="Zoomer">
                            +
                        </button>
                        <button type="button" data-viewer-action="rotate-left" class="px-2.5 sm:px-3 py-1 rounded-full border border-border text-xs font-semibold text-foreground hover:bg-primary-soft hover:text-primary transition" title="Pivoter à gauche">
                            &#8634; -90&deg;
                        </button>
                        <button type="button" data-viewer-action="rotate-right" class="px-2.5 sm:px-3 py-1 rounded-full border border-border text-xs font-semibold text-foreground hover:bg-primary-soft hover:text-primary transition" title="Pivoter à droite">
                            &#8635; +90&deg;
                        </button>
                        <button type="button" data-viewer-action="reset" class="hidden sm:inline-flex px-3 py-1 rounded-full border border-border text-xs font-semibold text-muted-foreground hover:text-foreground transition">
                            Réinitialiser
                        </button>
                    </div>

                    <a
                        id="soroc-viewer-open-tab"
                        href="#"
                        target="_blank"
                        rel="noopener"
                        class="px-3 py-1 rounded-full border border-border text-xs font-semibold text-primary hover:bg-primary-soft transition"
                    >
                        Ouvrir
                    </a>

                    <button
                        type="button"
                        data-viewer-action="close"
                        class="p-1.5 rounded-full text-muted-foreground hover:bg-primary-soft hover:text-primary transition"
                        aria-label="Fermer la visionneuse"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Zone d'affichage -->
            <div class="relative flex-1 bg-surface p-4 sm:p-6 overflow-auto flex items-center justify-center min-h-[340px]">
                <div id="soroc-viewer-skeleton" class="hidden absolute inset-6 rounded-xl bg-border/60 animate-pulse flex items-center justify-center" aria-hidden="true">
                    <div class="h-10 w-40 rounded-full bg-background/80"></div>
                </div>
                <iframe id="soroc-viewer-pdf" src="about:blank" class="hidden relative z-10 w-full h-[72vh] rounded-xl border border-border bg-background"></iframe>
                <img
                    id="soroc-viewer-img"
                    src=""
                    alt="Document"
                    decoding="async"
                    class="hidden relative z-10 max-h-[72vh] w-auto rounded-lg shadow-sm transition-transform duration-200 origin-center select-none cursor-zoom-in"
                >
            </div>
        </div>
    </div>

    @push('scripts')
        @vite('resources/js/pages/document-viewer.js')
    @endpush
@endonce
