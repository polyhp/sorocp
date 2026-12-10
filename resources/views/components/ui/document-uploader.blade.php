@props([
    'action',
    'documentTypes' => [],
    'allowPdf' => false,
    'replaceDocumentId' => null,
    'maxSizeMb' => 5,
])

<div
    x-data="{
        selectedType: @js(array_key_first($documentTypes) ?? 'carte_grise'),
        fileName: '',
        previewUrl: null,
        isPdf: false,
        progress: 0,
        uploading: false,
        errorMessage: '',
        successMessage: '',
        rawFile: null,
        isMobilePhone: /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent),

        async handleFileChange(event) {
            this.errorMessage = '';
            this.successMessage = '';
            const file = event.target.files?.[0];
            if (!file) return;

            const maxBytes = {{ (int) $maxSizeMb }} * 1024 * 1024;
            const isPdfFile = file.type === 'application/pdf';
            const isImageFile = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type);

            if (!isImageFile && !(isPdfFile && {{ $allowPdf ? 'true' : 'false' }})) {
                this.errorMessage = 'Format non pris en charge. Utilisez JPG, PNG, WebP' + ({{ $allowPdf ? 'true' : 'false' }} ? ' ou PDF.' : '.');
                event.target.value = '';
                return;
            }

            this.isPdf = isPdfFile;
            this.fileName = file.name;

            if (isImageFile) {
                const compressed = await this.compressImage(file, 2000, 0.85);
                if (compressed.size > maxBytes) {
                    this.errorMessage = 'Le fichier dépasse la taille maximale autorisée ({{ $maxSizeMb }} Mo).';
                    event.target.value = '';
                    return;
                }
                this.rawFile = compressed;
                this.previewUrl = URL.createObjectURL(compressed);
            } else {
                if (file.size > maxBytes) {
                    this.errorMessage = 'Le PDF dépasse la taille maximale autorisée ({{ $maxSizeMb }} Mo).';
                    event.target.value = '';
                    return;
                }
                this.rawFile = file;
                this.previewUrl = null;
            }
        },

        compressImage(file, maxDim, quality) {
            return new Promise((resolve) => {
                const img = new Image();
                const objectUrl = URL.createObjectURL(file);
                img.onload = () => {
                    URL.revokeObjectURL(objectUrl);
                    let { width, height } = img;
                    if (width > maxDim || height > maxDim) {
                        const ratio = Math.min(maxDim / width, maxDim / height);
                        width = Math.round(width * ratio);
                        height = Math.round(height * ratio);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);
                    const outType = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
                    canvas.toBlob((blob) => {
                        resolve(blob ? new File([blob], file.name, { type: outType }) : file);
                    }, outType, quality);
                };
                img.onerror = () => {
                    URL.revokeObjectURL(objectUrl);
                    resolve(file);
                };
                img.src = objectUrl;
            });
        },

        submitUpload() {
            if (!this.rawFile) {
                this.errorMessage = 'Veuillez sélectionner ou capturer un document.';
                return;
            }

            this.uploading = true;
            this.progress = 0;
            this.errorMessage = '';
            this.successMessage = '';

            const formData = new FormData();
            formData.append('type', this.selectedType);
            formData.append('file', this.rawFile, this.fileName || 'document.jpg');
            @if ($replaceDocumentId)
                formData.append('replace_document_id', '{{ $replaceDocumentId }}');
            @endif

            const xhr = new XMLHttpRequest();
            xhr.open('POST', '{{ $action }}', true);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name=&quot;csrf-token&quot;]')?.content || '');

            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable) {
                    this.progress = Math.round((e.loaded / e.total) * 100);
                }
            };

            xhr.onload = () => {
                this.uploading = false;
                if (xhr.status >= 200 && xhr.status < 300) {
                    this.successMessage = 'Document envoyé et sécurisé.';
                    this.progress = 100;
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    try {
                        const data = JSON.parse(xhr.responseText);
                        this.errorMessage = data?.errors?.file?.[0] || data?.message || 'Erreur lors de l\'envoi du document.';
                    } catch {
                        this.errorMessage = 'Erreur serveur lors de l\'envoi du document.';
                    }
                }
            };

            xhr.onerror = () => {
                this.uploading = false;
                this.errorMessage = 'Connexion interrompue pendant l\'envoi.';
            };

            xhr.send(formData);
        }
    }"
    class="rounded-2xl bg-surface border border-border p-5 space-y-4"
>
    @if (! empty($documentTypes))
        <x-ui.select
            name="type"
            label="Type de document"
            :options="$documentTypes"
            x-model="selectedType"
        />
    @endif

    <div class="flex flex-col sm:flex-row gap-3">
        <!-- Sélection classique -->
        <label class="flex-1 cursor-pointer rounded-xl border border-dashed border-border bg-background px-4 py-3 text-center hover:border-brand transition">
            <span class="block text-xs font-semibold text-foreground">Choisir un fichier</span>
            <span class="block text-[11px] text-muted-foreground mt-0.5">JPG, PNG, WebP{{ $allowPdf ? ', PDF' : '' }} · max {{ $maxSizeMb }} Mo</span>
            <input
                type="file"
                accept="image/jpeg,image/png,image/webp{{ $allowPdf ? ',application/pdf' : '' }}"
                @change="handleFileChange($event)"
                class="sr-only"
            >
        </label>

        <!-- Prise de photo directe uniquement sur téléphone -->
        <label
            x-show="isMobilePhone"
            x-cloak
            class="md:hidden cursor-pointer rounded-xl border border-brand/30 bg-primary-soft px-4 py-3 text-center hover:bg-primary hover:text-background text-primary transition"
        >
            <span class="block text-xs font-bold">Prendre une photo</span>
            <span class="block text-[11px] opacity-80 mt-0.5">Caméra mobile</span>
            <input
                type="file"
                accept="image/*"
                capture="environment"
                @change="handleFileChange($event)"
                class="sr-only"
            >
        </label>
    </div>

    <!-- Aperçu -->
    <template x-if="previewUrl">
        <div class="rounded-xl border border-border bg-background p-3 flex items-center gap-3">
            <img :src="previewUrl" alt="Aperçu du document" class="w-16 h-16 rounded-lg object-cover border border-border">
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold text-foreground truncate" x-text="fileName"></p>
                <p class="text-[11px] text-brand">Compressé et prêt pour l'envoi sécurisé</p>
            </div>
        </div>
    </template>

    <template x-if="isPdf && fileName">
        <div class="rounded-xl border border-border bg-background px-4 py-2.5 text-xs font-semibold text-foreground" x-text="'PDF sélectionné : ' + fileName"></div>
    </template>

    <!-- Barre de progression -->
    <div x-show="uploading || progress > 0" x-cloak class="space-y-1">
        <div class="w-full h-2 rounded-full bg-border overflow-hidden">
            <div class="h-full bg-primary transition-all duration-150" :style="'width:' + progress + '%'"></div>
        </div>
        <p class="text-[11px] font-medium text-muted-foreground text-right" x-text="progress + '%'"></p>
    </div>

    <p x-show="errorMessage" x-cloak class="text-xs font-medium text-destructive" x-text="errorMessage"></p>
    <p x-show="successMessage" x-cloak class="text-xs font-semibold text-brand" x-text="successMessage"></p>

    <div class="flex justify-end">
        <x-ui.button type="button" variant="primary" size="sm" @click="submitUpload()" ::disabled="uploading">
            <span x-show="!uploading">Envoyer le document</span>
            <span x-show="uploading" x-cloak>Envoi en cours...</span>
        </x-ui.button>
    </div>
</div>
