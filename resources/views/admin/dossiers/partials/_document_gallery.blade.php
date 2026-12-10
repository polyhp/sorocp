@props([
    'documents',
    'title' => 'Pièces et photos associées',
    'deferred' => false,
])

@php
    $placeholderPixel = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
@endphp

@if ($documents->isNotEmpty())
    <div class="mt-6 pt-6 border-t border-border space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-foreground">{{ $title }}</h3>
            @cannot('clients.documents.voir')
                @cannot('documents.imprimer')
                    <x-ui.badge variant="warning">Consultation restreinte</x-ui.badge>
                @endcannot
            @endcannot
        </div>

        @canany(['clients.documents.voir', 'documents.imprimer'])
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($documents as $doc)
                    @php
                        $isPdf = strtolower((string) $doc->format) === 'pdf';
                        $thumbUrl = route('admin.documents.show', ['document' => $doc, 'vue' => 'miniature'], false);
                        $fullUrl = route('admin.documents.show', $doc, false);
                        $complianceBadge = match ($doc->est_conforme) {
                            true => ['label' => 'Conforme', 'variant' => 'primary'],
                            false => ['label' => 'Non conforme', 'variant' => 'destructive'],
                            null => ['label' => 'À vérifier', 'variant' => 'warning'],
                        };
                    @endphp

                    <div class="rounded-2xl border border-border bg-surface overflow-hidden flex flex-col">
                        @if ($isPdf)
                            <a
                                href="{{ $fullUrl }}"
                                target="_blank"
                                rel="noopener"
                                class="h-44 flex flex-col items-center justify-center gap-2 bg-background border-b border-border text-primary hover:bg-primary-soft/40 transition"
                            >
                                <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                <span class="text-xs font-bold uppercase">Document PDF</span>
                            </a>
                        @else
                            <button
                                type="button"
                                data-viewer-trigger
                                data-viewer-url="{{ $fullUrl }}"
                                data-viewer-title="{{ $doc->type->label() }}"
                                data-viewer-pdf="0"
                                class="group relative h-44 w-full bg-background border-b border-border overflow-hidden focus:outline-none"
                            >
                                <img
                                    @if ($deferred)
                                        src="{{ $placeholderPixel }}"
                                        data-deferred-src="{{ $thumbUrl }}"
                                    @else
                                        src="{{ $thumbUrl }}"
                                    @endif
                                    alt="{{ $doc->type->label() }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105 bg-border/40"
                                >
                                <span class="absolute bottom-2 right-2 rounded-full bg-foreground/75 px-2.5 py-1 text-[11px] font-semibold text-white">
                                    Agrandir
                                </span>
                            </button>
                        @endif

                        <div class="p-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-foreground truncate">{{ $doc->type->label() }}</p>
                                <p class="text-[11px] text-muted-foreground uppercase">
                                    {{ $doc->format }} • {{ number_format((int) ceil($doc->taille_octets / 1024), 0, ',', ' ') }} Ko
                                </p>
                            </div>
                            <x-ui.badge :variant="$complianceBadge['variant']">{{ $complianceBadge['label'] }}</x-ui.badge>
                        </div>
                    </div>
                @endforeach
            </div>
        @endcanany
    </div>
@endif
