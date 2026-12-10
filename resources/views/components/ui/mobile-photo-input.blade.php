@props([
    'id',
    'name',
    'label',
    'multiple' => false,
    'required' => false,
    'maxFiles' => 1,
])

<div
    x-data="{
        isMobilePhone: /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent),
        fileCount: 0,
        fileError: '',
        maxFiles: {{ (int) $maxFiles }},
        updateFiles(event) {
            const files = Array.from(event.target.files ?? []);
            this.fileError = '';

            if (files.length > this.maxFiles) {
                this.fileError = 'Vous pouvez sélectionner au maximum ' + this.maxFiles + ' photo(s).';
                event.target.value = '';
                this.fileCount = 0;
                return;
            }

            this.fileCount = files.length;
        },
        addCameraPhoto(event) {
            const cameraInput = event.target;
            const cameraFiles = Array.from(cameraInput.files ?? []);
            const mainInput = this.$refs.mainInput;

            if (cameraFiles.length === 0 || !mainInput) {
                return;
            }

            const existingFiles = Array.from(mainInput.files ?? []);
            if (existingFiles.length + cameraFiles.length > this.maxFiles) {
                this.fileError = 'Vous pouvez sélectionner au maximum ' + this.maxFiles + ' photo(s).';
                cameraInput.value = '';
                return;
            }

            const dataTransfer = new DataTransfer();
            existingFiles.forEach((file) => dataTransfer.items.add(file));
            cameraFiles.forEach((file) => dataTransfer.items.add(file));
            mainInput.files = dataTransfer.files;
            mainInput.dispatchEvent(new Event('change', { bubbles: true }));
            cameraInput.value = '';
        }
    }"
    class="space-y-2"
>
    <label for="{{ $id }}" class="mb-1 block text-xs font-semibold text-muted-foreground">
        {{ $label }}
    </label>

    <div class="flex flex-col gap-2 sm:flex-row">
        <label for="{{ $id }}" class="flex-1 cursor-pointer rounded-xl border border-dashed border-border bg-surface px-4 py-3 text-center hover:border-primary transition">
            <span class="block text-xs font-semibold text-foreground">Choisir dans les fichiers</span>
            <span class="mt-0.5 block text-[11px] text-muted-foreground">Galerie / Fichiers du téléphone</span>
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                x-ref="mainInput"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                @if ($multiple) multiple @endif
                @if ($required) required @endif
                @change="updateFiles($event)"
                class="sr-only"
            >
        </label>

        <label
            x-show="isMobilePhone"
            x-cloak
            class="cursor-pointer rounded-xl border border-primary/30 bg-primary-soft px-4 py-3 text-center text-primary hover:bg-primary hover:text-white transition md:hidden"
        >
            <span class="block text-xs font-bold">Prendre une photo</span>
            <span class="mt-0.5 block text-[11px] opacity-80">Caméra du téléphone</span>
            <input
                type="file"
                accept="image/jpeg,image/png,image/webp"
                capture="environment"
                @change="addCameraPhoto($event)"
                class="sr-only"
            >
        </label>
    </div>

    <p class="text-[11px] text-muted-foreground">
        JPG, PNG ou WEBP · maximum 5 Mo par photo
        @if ($multiple)
            · {{ $maxFiles }} photos maximum
        @endif
    </p>

    <p x-show="fileCount > 0" x-cloak class="text-xs text-muted-foreground" x-text="fileCount + ' photo(s) sélectionnée(s)'"></p>
    <p x-show="fileError" x-cloak role="alert" class="text-xs font-medium text-destructive" x-text="fileError"></p>
</div>
