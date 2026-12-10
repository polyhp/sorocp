(function () {
    if (window.__sorocViewerInitialized) return;
    window.__sorocViewerInitialized = true;

    const modal = document.getElementById('soroc-document-viewer');
    const titleEl = document.getElementById('soroc-viewer-title');
    const controlsEl = document.getElementById('soroc-viewer-image-controls');
    const zoomLabelEl = document.getElementById('soroc-viewer-zoom-label');
    const openTabEl = document.getElementById('soroc-viewer-open-tab');
    const imgEl = document.getElementById('soroc-viewer-img');
    const pdfEl = document.getElementById('soroc-viewer-pdf');
    const skeletonEl = document.getElementById('soroc-viewer-skeleton');

    if (!modal || !imgEl || !pdfEl) return;

    let zoom = 1;
    let rotation = 0;

    function applyTransform() {
        imgEl.style.transform = `scale(${zoom}) rotate(${rotation}deg)`;
        if (zoomLabelEl) {
            zoomLabelEl.textContent = `${Math.round(zoom * 100)}%`;
        }
        imgEl.classList.toggle('cursor-zoom-out', zoom > 1);
        imgEl.classList.toggle('cursor-zoom-in', zoom <= 1);
    }

    function resetTransform() {
        zoom = 1;
        rotation = 0;
        applyTransform();
    }

    function showSkeleton(show) {
        if (skeletonEl) {
            skeletonEl.classList.toggle('hidden', !show);
        }
    }

    function openSorocViewer(url, title, isPdf) {
        if (!url) return;

        resetTransform();
        if (titleEl) titleEl.textContent = title || 'Document';
        if (openTabEl) openTabEl.href = url;

        if (isPdf) {
            imgEl.classList.add('hidden');
            imgEl.removeAttribute('src');
            showSkeleton(true);
            pdfEl.onload = () => showSkeleton(false);
            pdfEl.src = url;
            pdfEl.classList.remove('hidden');
            if (controlsEl) controlsEl.classList.add('hidden');
        } else {
            pdfEl.classList.add('hidden');
            pdfEl.src = 'about:blank';
            showSkeleton(true);
            imgEl.onload = () => showSkeleton(false);
            imgEl.onerror = () => showSkeleton(false);
            imgEl.src = url;
            imgEl.alt = title || 'Document';
            imgEl.classList.remove('hidden');
            if (controlsEl) controlsEl.classList.remove('hidden');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeSorocViewer() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        pdfEl.src = 'about:blank';
        showSkeleton(false);
        resetTransform();
    }

    window.openViewer = openSorocViewer;

    window.addEventListener('open-document-viewer', (event) => {
        const detail = event.detail || {};
        openSorocViewer(detail.url, detail.title, Boolean(detail.isPdf));
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-viewer-trigger]');
        if (trigger) {
            event.preventDefault();
            event.stopPropagation();
            openSorocViewer(
                trigger.dataset.viewerUrl,
                trigger.dataset.viewerTitle || 'Document',
                trigger.dataset.viewerPdf === '1'
            );
            return;
        }

        const actionBtn = event.target.closest('[data-viewer-action]');
        if (actionBtn && modal.contains(actionBtn)) {
            const action = actionBtn.dataset.viewerAction;
            if (action === 'zoom-in') {
                zoom = Math.min(3, Number((zoom + 0.25).toFixed(2)));
                applyTransform();
            } else if (action === 'zoom-out') {
                zoom = Math.max(0.5, Number((zoom - 0.25).toFixed(2)));
                applyTransform();
            } else if (action === 'rotate-left') {
                rotation -= 90;
                applyTransform();
            } else if (action === 'rotate-right') {
                rotation += 90;
                applyTransform();
            } else if (action === 'reset') {
                resetTransform();
            } else if (action === 'close') {
                closeSorocViewer();
            }
            return;
        }

        if (event.target === modal) {
            closeSorocViewer();
        }
    });

    imgEl.addEventListener('click', () => {
        zoom = zoom > 1 ? 1 : 2;
        applyTransform();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeSorocViewer();
        }
    });
})();
