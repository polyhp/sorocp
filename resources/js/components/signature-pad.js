// Pad de signature numérique tactile/souris réutilisable (encodage PNG pour PDF)

function initSignaturePad(container) {
    if (container.dataset.initialized === '1') return;
    container.dataset.initialized = '1';

    const canvas = container.querySelector('[data-signature-canvas]');
    const hiddenInput = container.querySelector('[data-signature-input]');
    const clearBtn = container.querySelector('[data-signature-clear]');
    const statusEl = container.querySelector('[data-signature-status]');

    if (!(canvas instanceof HTMLCanvasElement) || !hiddenInput) return;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    ctx.strokeStyle = '#111827';
    ctx.lineWidth = 2.2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    let drawing = false;
    let hasInk = false;

    function getPos(e) {
        const rect = canvas.getBoundingClientRect();
        return {
            x: ((e.clientX - rect.left) / rect.width) * canvas.width,
            y: ((e.clientY - rect.top) / rect.height) * canvas.height,
        };
    }

    function start(e) {
        drawing = true;
        const p = getPos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
        canvas.setPointerCapture(e.pointerId);
        if (e.cancelable) e.preventDefault();
    }

    function move(e) {
        if (!drawing) return;
        const p = getPos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        hasInk = true;
        if (e.cancelable) e.preventDefault();
    }

    function stop() {
        if (!drawing) return;
        drawing = false;
        if (hasInk) {
            hiddenInput.value = canvas.toDataURL('image/png');
            if (statusEl) statusEl.textContent = 'Signature capturée ✓';
        }
    }

    canvas.addEventListener('pointerdown', start);
    canvas.addEventListener('pointermove', move);
    canvas.addEventListener('pointerup', stop);
    canvas.addEventListener('pointercancel', stop);
    canvas.addEventListener('lostpointercapture', stop);

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            hiddenInput.value = '';
            hasInk = false;
            if (statusEl) {
                statusEl.textContent = container.dataset.required === '1'
                    ? 'Signature obligatoire sur l’écran (téléphone, tablette ou souris)'
                    : 'Signature optionnelle sur l’écran (téléphone, tablette ou souris)';
            }
        });
    }
}

document.querySelectorAll('[data-signature-pad]').forEach(initSignaturePad);
