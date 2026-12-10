// Compression d'image côté client (~1600 px) avec aperçu et barre de progression Livewire

function compressImageFile(file, maxDimension = 1600, quality = 0.84) {
    return new Promise((resolve) => {
        if (!file || !file.type || !file.type.startsWith('image/')) {
            resolve(file);
            return;
        }

        const reader = new FileReader();
        reader.onerror = () => resolve(file);
        reader.onload = () => {
            const img = new Image();
            img.onerror = () => resolve(file);
            img.onload = () => {
                const longestSide = Math.max(img.width, img.height);
                const needsResize = longestSide > maxDimension;

                if (!needsResize && file.size <= 450 * 1024) {
                    resolve(file);
                    return;
                }

                const scale = needsResize ? maxDimension / longestSide : 1;
                const targetW = Math.max(1, Math.round(img.width * scale));
                const targetH = Math.max(1, Math.round(img.height * scale));

                const canvas = document.createElement('canvas');
                canvas.width = targetW;
                canvas.height = targetH;

                const ctx = canvas.getContext('2d');
                if (!ctx) {
                    resolve(file);
                    return;
                }

                ctx.drawImage(img, 0, 0, targetW, targetH);

                canvas.toBlob(
                    (blob) => {
                        if (!blob) {
                            resolve(file);
                            return;
                        }

                        const baseName = file.name.replace(/\.[^/.]+$/, '');
                        const compressed = new File([blob], `${baseName}.jpg`, {
                            type: 'image/jpeg',
                            lastModified: Date.now(),
                        });

                        resolve(compressed.size < file.size ? compressed : file);
                    },
                    'image/jpeg',
                    quality
                );
            };
            img.src = String(reader.result || '');
        };
        reader.readAsDataURL(file);
    });
}

document.addEventListener('change', async (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file') {
        return;
    }

    const wireProperty = input.dataset.compressUpload;
    if (!wireProperty) {
        return;
    }

    const originalFile = input.files?.[0];
    if (!originalFile) {
        return;
    }

    const container = input.closest('[data-upload-box]');
    const previewImg = container?.querySelector('[data-upload-preview]');
    const infoEl = container?.querySelector('[data-upload-info]');
    const progressWrap = container?.querySelector('[data-upload-progress-wrap]');
    const progressBar = container?.querySelector('[data-upload-progress-bar]');
    const progressPct = container?.querySelector('[data-upload-progress-pct]');

    const maxDim = Number(input.dataset.maxDimension || 1600);
    const compressedFile = await compressImageFile(originalFile, maxDim);

    if (previewImg instanceof HTMLImageElement && compressedFile.type.startsWith('image/')) {
        previewImg.src = URL.createObjectURL(compressedFile);
        previewImg.classList.remove('hidden');
    }

    if (infoEl) {
        const beforeKb = Math.round(originalFile.size / 1024);
        const afterKb = Math.round(compressedFile.size / 1024);
        infoEl.textContent = beforeKb !== afterKb
            ? `Compressée : ${afterKb} Ko (avant : ${beforeKb} Ko)`
            : `${afterKb} Ko`;
        infoEl.classList.remove('hidden');
    }

    const wireRoot = input.closest('[wire\\:id]');
    const component = wireRoot && window.Livewire ? window.Livewire.find(wireRoot.getAttribute('wire:id')) : null;

    if (!component) {
        return;
    }

    if (progressWrap) progressWrap.classList.remove('hidden');
    if (progressBar) progressBar.style.width = '5%';
    if (progressPct) progressPct.textContent = '5%';

    component.upload(
        wireProperty,
        compressedFile,
        () => {
            if (progressBar) progressBar.style.width = '100%';
            if (progressPct) progressPct.textContent = '100%';
            setTimeout(() => {
                if (progressWrap) progressWrap.classList.add('hidden');
            }, 900);
        },
        () => {
            if (progressWrap) progressWrap.classList.add('hidden');
        },
        (progressEvent) => {
            const pct = Math.max(5, Math.min(99, Math.round(progressEvent.detail?.progress ?? 50)));
            if (progressBar) progressBar.style.width = `${pct}%`;
            if (progressPct) progressPct.textContent = `${pct}%`;
        }
    );
});
