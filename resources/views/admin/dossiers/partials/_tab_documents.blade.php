<div data-tab-panel="documents" class="{{ $activeTab === 'documents' ? '' : 'hidden' }} space-y-6">
    @if ($missingDocuments !== [])
        <div class="rounded-2xl border border-warning/40 bg-warning/10 p-4 space-y-1">
            <p class="text-sm font-bold text-foreground">Pièces obligatoires manquantes</p>
            <p class="text-xs text-muted-foreground">{{ implode(' • ', $missingDocuments) }}</p>
        </div>
    @endif

    <x-ui.card>
        <x-slot name="header">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-foreground">Pièces justificatives ({{ $dossier->activeDocuments->count() }})</h2>
                    <p class="text-xs text-muted-foreground">Aperçu direct, contrôle de conformité et remplacement archivé</p>
                </div>

                <div class="flex items-center gap-2">
                    @cannot('clients.documents.voir')
                        @cannot('documents.imprimer')
                            <x-ui.badge variant="warning">Consultation restreinte</x-ui.badge>
                        @endcannot
                    @endcannot

                    @canany(['clients.modifier', 'clients.creer'])
                        <x-ui.button
                            variant="primary"
                            size="sm"
                            data-toggle-target="add-document-panel"
                            data-label-closed="+ Ajouter un document signé"
                            data-label-open="Fermer"
                        >
                            + Ajouter un document signé
                        </x-ui.button>
                    @endcanany
                </div>
            </div>
        </x-slot>

        @canany(['clients.modifier', 'clients.creer'])
            <div id="add-document-panel" class="hidden mb-6 pb-6 border-b border-border">
                <x-ui.document-uploader
                    :action="route('admin.dossiers.documents.store', $dossier, false)"
                    :documentTypes="$documentTypeOptions"
                    :allowPdf="true"
                />
            </div>
        @endcanany

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @forelse ($dossier->activeDocuments as $doc)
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

                <div x-data="{ estConforme: @js($doc->est_conforme === false ? '0' : '1') }" class="rounded-2xl border border-border bg-surface overflow-hidden flex flex-col justify-between">
                    <div>
                        @canany(['clients.documents.voir', 'documents.imprimer'])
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
                                    <span class="text-xs font-bold uppercase">Ouvrir le PDF</span>
                                </a>
                            @else
                                @php
                                    $deferDoc = ($activeTab ?? '') !== 'documents';
                                    $placeholderPixel = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
                                @endphp
                                <button
                                    type="button"
                                    data-viewer-trigger
                                    data-viewer-url="{{ $fullUrl }}"
                                    data-viewer-title="{{ $doc->type->label() }}"
                                    data-viewer-pdf="0"
                                    class="group relative h-48 w-full bg-background border-b border-border overflow-hidden focus:outline-none"
                                >
                                    <img
                                        @if ($deferDoc)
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
                        @endcanany

                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-bold text-foreground">{{ $doc->type->label() }}</h3>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        <span class="uppercase font-medium">{{ $doc->format }}</span>
                                        • {{ number_format((int) ceil($doc->taille_octets / 1024), 0, ',', ' ') }} Ko
                                        • {{ $doc->created_at?->format('d/m/Y H:i') }}
                                    </p>
                                </div>

                                <x-ui.badge :variant="$complianceBadge['variant']">{{ $complianceBadge['label'] }}</x-ui.badge>
                            </div>

                            @if ($doc->commentaire)
                                <p class="rounded-lg bg-background border border-border px-3 py-2 text-xs text-foreground">
                                    <span class="font-semibold">Note :</span> {{ $doc->commentaire }}
                                </p>
                            @endif

                            @if ($doc->verificateur)
                                <p class="text-[11px] text-muted-foreground">
                                    Vérifié par {{ $doc->verificateur->name }} le {{ $doc->verifie_at?->format('d/m/Y H:i') }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="px-4 pb-4 space-y-3 pt-2 border-t border-border/70">
                        <div class="flex flex-wrap items-center gap-2">
                            @canany(['clients.documents.voir', 'documents.imprimer'])
                                <x-ui.button
                                    variant="secondary"
                                    size="sm"
                                    data-viewer-trigger
                                    data-viewer-url="{{ $fullUrl }}"
                                    data-viewer-title="{{ $doc->type->label() }}"
                                    data-viewer-pdf="{{ $isPdf ? '1' : '0' }}"
                                >
                                    Visionneuse
                                </x-ui.button>

                                <x-ui.button
                                    variant="outline"
                                    size="sm"
                                    :href="$fullUrl"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Télécharger / Imprimer
                                </x-ui.button>
                            @endcanany

                            @can('clients.modifier')
                                <x-ui.button
                                    variant="outline"
                                    size="sm"
                                    data-toggle-target="replace-doc-{{ $doc->id }}"
                                    data-label-closed="Remplacer"
                                    data-label-open="Annuler"
                                >
                                    Remplacer
                                </x-ui.button>
                            @endcan
                        </div>

                        @can('clients.modifier')
                            <form method="POST" action="{{ route('admin.documents.compliance', $doc) }}" class="flex flex-col sm:flex-row gap-2">
                                @csrf
                                <select
                                    name="est_conforme"
                                    x-model="estConforme"
                                    class="rounded-xl border-border bg-background text-xs font-medium text-foreground focus:border-brand focus:ring-brand"
                                >
                                    <option value="1">Conforme</option>
                                    <option value="0">Non conforme</option>
                                </select>

                                <input
                                    type="text"
                                    name="commentaire"
                                    value="{{ old('commentaire', $doc->commentaire) }}"
                                    x-bind:required="estConforme === '0'"
                                    placeholder="Commentaire (requis si non conforme)..."
                                    class="flex-1 rounded-xl border-border bg-background text-xs text-foreground placeholder:text-muted-foreground focus:border-brand focus:ring-brand"
                                >

                                <x-ui.button type="submit" variant="outline" size="sm" loadingText="Enregistrement...">
                                    Valider
                                </x-ui.button>
                            </form>

                            <div id="replace-doc-{{ $doc->id }}" class="hidden pt-2 border-t border-border">
                                <p class="text-xs font-semibold text-foreground mb-2">
                                    Remplacement (l'ancienne version sera archivée)
                                </p>
                                <x-ui.document-uploader
                                    :action="route('admin.dossiers.documents.store', $dossier, false)"
                                    :documentTypes="[$doc->type->value => $doc->type->label()]"
                                    :allowPdf="$doc->type->allowsPdf()"
                                    :replaceDocumentId="$doc->id"
                                />
                            </div>
                        @endcan
                    </div>
                </div>
            @empty
                <p class="text-sm text-muted-foreground lg:col-span-2">Aucun document actif enregistré pour ce dossier.</p>
            @endforelse
        </div>
    </x-ui.card>

    @if ($dossier->documents->isNotEmpty())
        <x-ui.card>
            <x-slot name="header">
                <h3 class="text-sm font-bold text-foreground">Versions archivées ({{ $dossier->documents->count() }})</h3>
            </x-slot>

            <div class="space-y-2 text-xs">
                @foreach ($dossier->documents as $archivedDoc)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border bg-surface px-3.5 py-2.5">
                        <div>
                            <span class="font-semibold text-foreground">{{ $archivedDoc->type->label() }}</span>
                            <span class="text-muted-foreground">• Archivé le {{ $archivedDoc->archived_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        @canany(['clients.documents.voir', 'documents.imprimer'])
                            <button
                                type="button"
                                data-viewer-trigger
                                data-viewer-url="{{ route('admin.documents.show', $archivedDoc, false) }}"
                                data-viewer-title="{{ $archivedDoc->type->label() }} (archive)"
                                data-viewer-pdf="{{ strtolower((string) $archivedDoc->format) === 'pdf' ? '1' : '0' }}"
                                class="font-semibold text-primary hover:underline"
                            >
                                Consulter l'archive
                            </button>
                        @endcanany
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</div>
