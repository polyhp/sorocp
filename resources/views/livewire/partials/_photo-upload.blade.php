<div class="sm:col-span-2 space-y-2">
    <label for="{{ $id }}" class="block text-sm font-medium text-secondary">
        {{ $label }} <span class="text-red-500">*</span>
    </label>

    <div
        x-data="{ isMobilePhone: /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) }"
        class="rounded-xl border-2 border-dashed border-gray-200 bg-gray-50/70 p-4 hover:border-primary/50 transition space-y-3"
    >
        <div class="flex flex-col sm:flex-row gap-3">
            <label for="{{ $id }}" class="flex-1 cursor-pointer rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-center hover:border-primary transition">
                <span class="block text-xs font-semibold text-secondary">Choisir un fichier</span>
                <span class="block text-[11px] text-gray-500 mt-0.5">JPG, PNG, WEBP</span>
                <input
                    id="{{ $id }}"
                    type="file"
                    wire:model="{{ $model }}"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                >
            </label>

            <label
                x-show="isMobilePhone"
                x-cloak
                class="md:hidden cursor-pointer rounded-xl border border-primary/30 bg-primary/10 px-4 py-2.5 text-center text-primary hover:bg-primary hover:text-white transition"
            >
                <span class="block text-xs font-bold">Prendre une photo</span>
                <span class="block text-[11px] opacity-80 mt-0.5">Caméra mobile</span>
                <input
                    type="file"
                    wire:model="{{ $model }}"
                    accept="image/jpeg,image/png,image/webp"
                    capture="environment"
                    class="sr-only"
                >
            </label>
        </div>
        <p class="text-xs text-gray-500">
            Formats acceptés : JPG, PNG, WEBP (photo directe acceptée, max 5 Mo). Stockage privé sécurisé.
        </p>

        <div wire:loading wire:target="{{ $model }}" class="text-xs font-semibold text-primary">
            Téléversement de la photo en cours...
        </div>

        @if ($file)
            <div class="flex items-center gap-3 pt-1">
                @if (method_exists($file, 'isPreviewable') && $file->isPreviewable())
                    <img src="{{ $file->temporaryUrl() }}" alt="Aperçu {{ $label }}" class="h-20 w-20 rounded-xl object-cover border border-gray-200">
                @endif
                <span class="text-xs font-medium text-secondary">{{ $file->getClientOriginalName() }}</span>
            </div>
        @endif
    </div>

    @error($model)
        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
