@props([
    'property',
    'label',
    'existingDoc' => null,
    'file' => null,
    'required' => false,
    'accept' => 'image/*',
])

<div data-upload-box class="rounded-2xl border border-border bg-surface/60 p-4 space-y-2.5">
    <div class="flex items-start justify-between gap-2">
        <label for="{{ $property }}" class="block text-xs font-semibold text-foreground">
            {{ $label }} @if ($required)<span class="text-destructive">*</span>@endif
        </label>

        @if ($existingDoc)
            <span class="inline-flex items-center rounded-full bg-primary-soft px-2.5 py-0.5 text-[11px] font-semibold text-primary">
                Enregistré ✓
            </span>
        @endif
    </div>

    <input
        id="{{ $property }}"
        type="file"
        accept="{{ $accept }}"
        data-compress-upload="{{ $property }}"
        data-max-dimension="1600"
        class="block w-full text-xs text-muted-foreground file:mr-3 file:rounded-full file:border-0 file:bg-primary file:px-3.5 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-primary-dark cursor-pointer"
    >

    <div wire:ignore data-upload-progress-wrap class="hidden space-y-1">
        <div class="flex items-center justify-between text-[11px] font-medium text-muted-foreground">
            <span>Téléversement compressé en cours...</span>
            <span data-upload-progress-pct>0%</span>
        </div>
        <div class="h-1.5 w-full overflow-hidden rounded-full bg-border">
            <div data-upload-progress-bar class="h-full bg-primary transition-all duration-150" style="width: 0%"></div>
        </div>
    </div>

    <p wire:ignore data-upload-info class="hidden text-[11px] font-medium text-primary"></p>

    <img
        wire:ignore
        data-upload-preview
        src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
        alt="Aperçu {{ $label }}"
        class="hidden h-28 w-full rounded-xl border border-border object-cover bg-background"
    >

    @if ($file && method_exists($file, 'temporaryUrl'))
        <p class="text-[11px] font-medium text-emerald-700">
            Fichier prêt ({{ $file->getClientOriginalName() }}) — sera enregistré automatiquement dans le brouillon.
        </p>
    @elseif ($existingDoc)
        <a
            href="{{ route('admin.documents.show', $existingDoc, false) }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline"
        >
            Voir la pièce enregistrée
        </a>
    @endif

    @error($property)
        <p class="text-xs font-medium text-destructive">{{ $message }}</p>
    @enderror
</div>
