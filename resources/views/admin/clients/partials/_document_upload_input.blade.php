@props([
    'name',
    'label',
    'existingDoc' => null,
    'required' => false,
    'allowPdf' => false,
    'hint' => null,
    'requiredExpr' => null,
])

@php
    $accept = $allowPdf ? 'image/jpeg,image/png,image/webp,application/pdf' : 'image/jpeg,image/png,image/webp';
    $canViewDocs = auth()->user()?->can('clients.documents.voir') ?? false;
    $errorMsg = $errors->first($name);
@endphp

<div
    x-data="{
        fileName: '',
        fileSizeLabel: '',
        previewUrl: null,
        sizeError: '',
        isMobilePhone: /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent),
        handleCameraCapture(event) {
            const file = event.target.files[0];
            if (!file || !this.$refs.mainInput) {
                return;
            }
            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.mainInput.files = dt.files;
            this.$refs.mainInput.dispatchEvent(new Event('change', { bubbles: true }));
        },
        handleFile(event) {
            const file = event.target.files[0];
            this.sizeError = '';
            this.previewUrl = null;

            if (!file) {
                this.fileName = '';
                this.fileSizeLabel = '';
                return;
            }

            const maxBytes = {{ (int) config('soroc.documents.max_size_kb', 5120) * 1024 }};
            if (file.size > maxBytes) {
                this.sizeError = 'Le fichier dépasse la taille maximale autorisée.';
                event.target.value = '';
                this.fileName = '';
                this.fileSizeLabel = '';
                return;
            }

            this.fileName = file.name;
            this.fileSizeLabel = Math.max(1, Math.round(file.size / 1024)) + ' Ko';

            if (file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => { this.previewUrl = e.target.result; };
                reader.readAsDataURL(file);
            }
        }
    }"
    class="rounded-xl border border-border bg-background p-4 space-y-2.5"
>
    <div class="flex items-start justify-between gap-2">
        <label for="{{ $name }}" class="block text-sm font-medium text-foreground">
            {{ $label }}
            @if ($required || $requiredExpr)
                <span class="text-destructive">*</span>
            @endif
        </label>

        @if ($existingDoc)
            <x-ui.badge variant="primary">Déjà enregistrée</x-ui.badge>
        @endif
    </div>

    @if ($existingDoc)
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-surface border border-border px-3 py-2 text-xs">
            <div class="flex items-center gap-2.5 min-w-0">
                @if ($canViewDocs && strtolower((string) $existingDoc->format) !== 'pdf')
                    <button
                        type="button"
                        data-viewer-trigger
                        data-viewer-url="{{ route('admin.documents.show', $existingDoc, false) }}"
                        data-viewer-title="{{ $label }}"
                        data-viewer-pdf="0"
                        class="h-10 w-10 rounded-lg overflow-hidden border border-border shrink-0 hover:opacity-85 transition"
                        title="Agrandir l'image"
                    >
                        <img
                            src="{{ route('admin.documents.show', ['document' => $existingDoc, 'vue' => 'miniature'], false) }}"
                            alt="Aperçu"
                            class="h-full w-full object-cover"
                        >
                    </button>
                @endif
                <span class="text-muted-foreground truncate">
                    Fichier actuel : <strong class="text-foreground uppercase">{{ $existingDoc->format }}</strong>
                    ({{ number_format((int) ceil($existingDoc->taille_octets / 1024), 0, ',', ' ') }} Ko)
                </span>
            </div>

            @if ($canViewDocs)
                <button
                    type="button"
                    data-viewer-trigger
                    data-viewer-url="{{ route('admin.documents.show', $existingDoc, false) }}"
                    data-viewer-title="{{ $label }}"
                    data-viewer-pdf="{{ strtolower((string) $existingDoc->format) === 'pdf' ? '1' : '0' }}"
                    class="font-semibold text-primary hover:underline shrink-0"
                >
                    Agrandir
                </button>
            @endif
        </div>
    @endif

    <div class="flex flex-col sm:flex-row gap-2.5">
        <label for="{{ $name }}" class="flex-1 cursor-pointer rounded-xl border border-dashed border-border bg-surface px-4 py-2.5 text-center hover:border-primary transition">
            <span class="block text-xs font-semibold text-foreground">Choisir dans les fichiers</span>
            <span class="block text-[11px] text-muted-foreground mt-0.5">Galerie / Fichiers du téléphone</span>
            <input
                id="{{ $name }}"
                name="{{ $name }}"
                x-ref="mainInput"
                type="file"
                accept="{{ $accept }}"
                @if ($required && ! $requiredExpr) required @endif
                @if ($requiredExpr) x-bind:required="{{ $requiredExpr }}" @endif
                @change="handleFile($event)"
                class="sr-only"
            >
        </label>

        @if (! $allowPdf)
            <label
                x-show="isMobilePhone"
                x-cloak
                class="md:hidden cursor-pointer rounded-xl border border-primary/30 bg-primary-soft px-4 py-2.5 text-center text-primary hover:bg-primary hover:text-white transition"
            >
                <span class="block text-xs font-bold">Prendre une photo</span>
                <span class="block text-[11px] opacity-80 mt-0.5">Caméra mobile</span>
                <input
                    type="file"
                    accept="image/*"
                    capture="environment"
                    @change="handleCameraCapture($event)"
                    class="sr-only"
                >
            </label>
        @endif
    </div>

    <p class="text-xs text-muted-foreground">
        {{ $hint ?? ($allowPdf ? 'Formats acceptés : JPG, PNG, WebP ou PDF (max 5 Mo).' : 'Formats acceptés : JPG, PNG, WebP (photo directe acceptée, max 5 Mo).') }}
    </p>

    <template x-if="fileName">
        <div class="flex items-center gap-3 pt-1">
            <template x-if="previewUrl">
                <img :src="previewUrl" alt="Aperçu" class="h-12 w-12 rounded-lg object-cover border border-border">
            </template>
            <div class="text-xs text-foreground">
                <span class="font-medium" x-text="fileName"></span>
                <span class="text-muted-foreground" x-text="'(' + fileSizeLabel + ')'"></span>
            </div>
        </div>
    </template>

    <p x-show="sizeError" x-text="sizeError" class="text-xs font-medium text-destructive"></p>

    @if ($errorMsg)
        <p class="text-xs font-medium text-destructive">{{ $errorMsg }}</p>
    @endif
</div>
