/**
 * Visionneuse de documents SOROC-P (JavaScript natif, sans dépendance).
 * Ouvre images et PDF directement dans l'interface : zoom, rotation, déplacement, galerie, clavier, tactile.
 *
 * Déclencheur : tout élément portant data-viewer-open et :
 *   data-viewer-src       URL d'affichage (obligatoire)
 *   data-viewer-title     titre
 *   data-viewer-type      "image" (défaut) ou "pdf"
 *   data-viewer-download  URL de téléchargement (facultatif)
 *   data-viewer-group     nom de galerie : les éléments du même groupe se parcourent avec ← →
 *   data-viewer-id        identifiant unique (évite les doublons dans la galerie)
 */
export function initDocumentViewer() {
    const root = document.getElementById('doc-viewer');
    if (!root) return;

    const $ = (s) => root.querySelector(s);
    const stage = $('[data-viewer-stage]');
    const img = $('[data-viewer-img]');
    const frame = $('[data-viewer-frame]');
    const loader = $('[data-viewer-loader]');
    const errorBox = $('[data-viewer-error]');
    const titleEl = $('[data-viewer-title]');
    const counterEl = $('[data-viewer-counter]');
    const dlLink = $('[data-viewer-download]');
    const newTabLink = $('[data-viewer-newtab]');
    const zoomLabel = $('[data-viewer-zoomlabel]');
    const imageOnly = root.querySelectorAll('[data-image-only]');
    const navBtns = root.querySelectorAll('[data-viewer-action="prev"], [data-viewer-action="next"]');

    const MIN = 1, MAX = 8;
    let items = [], index = 0, lastFocus = null, isOpen = false;
    let base = 1;                                   // échelle d'ajustement à l'écran
    const view = { scale: 1, x: 0, y: 0, rot: 0 }; // état courant
    const pointers = new Map();
    let pinchDist = 0, moved = 0, lastTap = 0;

    /* ---------- Ouverture / fermeture ---------- */
    const toItem = (n) => ({
        id: n.dataset.viewerId || n.dataset.viewerSrc,
        src: n.dataset.viewerSrc,
        title: n.dataset.viewerTitle || 'Document',
        type: n.dataset.viewerType || 'image',
        download: n.dataset.viewerDownload || n.dataset.viewerSrc,
    });

    // Clic sur un élément [data-viewer-open] : on ouvre la galerie de son groupe
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-viewer-open]');
        if (!trigger) return;
        e.preventDefault();
        const group = trigger.dataset.viewerGroup;
        const nodes = group
            ? [...document.querySelectorAll('[data-viewer-open]')].filter((n) => n.dataset.viewerGroup === group)
            : [trigger];
        const seen = new Set();
        items = [];
        nodes.forEach((n) => {
            const it = toItem(n);
            if (seen.has(it.id)) return;
            seen.add(it.id);
            items.push(it);
        });
        const triggerId = toItem(trigger).id;
        open(Math.max(0, items.findIndex((i) => i.id === triggerId)));
    });

    // API publique, utilisée par l'ancien code Alpine : window.SorocViewer.open([{src, title, type, download}], 0)
    window.SorocViewer = {
        open(list, i = 0) {
            items = (list || []).map((it, k) => ({
                id: it.id || 'api-' + k,
                src: it.src,
                title: it.title || 'Document',
                type: it.type || 'image',
                download: it.download || it.src,
            }));
            if (items.length) open(i);
        },
    };

    function open(i) {
        lastFocus = document.activeElement;
        isOpen = true;
        root.classList.remove('hidden');
        root.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        requestAnimationFrame(() => root.classList.remove('opacity-0'));
        navBtns.forEach((b) => b.classList.toggle('hidden', items.length < 2));
        show(i);
        $('[data-viewer-action="close"]').focus();
    }

    function close() {
        if (!isOpen) return;
        isOpen = false;
        root.classList.add('opacity-0');
        document.body.classList.remove('overflow-hidden');
        setTimeout(() => {
            if (isOpen) return;
            root.classList.add('hidden');
            root.setAttribute('aria-hidden', 'true');
            img.removeAttribute('src');
            frame.src = 'about:blank';
        }, 180);
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    /* ---------- Affichage d'un élément ---------- */
    function show(i) {
        index = (i + items.length) % items.length;
        const item = items[index];
        titleEl.textContent = item.title;
        counterEl.textContent = items.length > 1 ? `${index + 1} / ${items.length}` : '';
        dlLink.href = item.download;
        newTabLink.href = item.src;
        errorBox.classList.add('hidden');
        loader.classList.remove('hidden');

        const isPdf = item.type === 'pdf';
        imageOnly.forEach((n) => n.classList.toggle('hidden', isPdf));
        img.classList.toggle('hidden', isPdf);
        frame.classList.toggle('hidden', !isPdf);

        if (isPdf) {
            img.removeAttribute('src');
            frame.onload = () => loader.classList.add('hidden');
            frame.src = item.src;
        } else {
            frame.src = 'about:blank';
            img.style.opacity = '0';
            img.onload = () => {
                loader.classList.add('hidden');
                resetView();
                img.style.opacity = '1';
                preload(index + 1); preload(index - 1);
            };
            img.onerror = () => { loader.classList.add('hidden'); errorBox.classList.remove('hidden'); };
            img.src = item.src;
        }
    }

    function preload(i) {
        if (items.length < 2) return;
        const it = items[(i + items.length) % items.length];
        if (it.type !== 'pdf') { const im = new Image(); im.src = it.src; }
    }

    /* ---------- Transformations ---------- */
    function stageSize() { const r = stage.getBoundingClientRect(); return { w: r.width, h: r.height }; }
    function rotated() {
        const swap = Math.abs(view.rot / 90) % 2 === 1;
        return { w: swap ? img.naturalHeight : img.naturalWidth, h: swap ? img.naturalWidth : img.naturalHeight };
    }
    function computeBase() {
        const s = stageSize(), r = rotated();
        if (!r.w || !r.h) return 1;
        base = Math.min((s.w - 24) / r.w, (s.h - 24) / r.h, 3);
    }
    function clamp() {
        const s = stageSize(), r = rotated();
        const maxX = Math.max(0, (r.w * base * view.scale + s.w) / 2 - 80);
        const maxY = Math.max(0, (r.h * base * view.scale + s.h) / 2 - 80);
        view.x = Math.min(maxX, Math.max(-maxX, view.x));
        view.y = Math.min(maxY, Math.max(-maxY, view.y));
        if (view.scale <= 1.001) { view.x = 0; view.y = 0; }
    }
    function apply(animate) {
        clamp();
        img.style.transition = animate ? 'transform .18s ease' : 'none';
        img.style.transform =
            `translate(-50%, -50%) translate(${view.x}px, ${view.y}px) rotate(${view.rot}deg) scale(${base * view.scale})`;
        zoomLabel.textContent = Math.round(view.scale * 100) + ' %';
        stage.style.cursor = view.scale > 1 ? 'grab' : 'default';
    }
    function resetView() {
        view.scale = 1; view.x = 0; view.y = 0; view.rot = 0;
        computeBase();
        img.style.width = img.naturalWidth + 'px';
        img.style.height = img.naturalHeight + 'px';
        apply(false);
    }
    function zoomAt(factor, px, py) {
        const s1 = view.scale;
        const s2 = Math.min(MAX, Math.max(MIN, s1 * factor));
        if (s2 === s1) return;
        const rect = stage.getBoundingClientRect();
        const cx = (px ?? rect.left + rect.width / 2) - (rect.left + rect.width / 2);
        const cy = (py ?? rect.top + rect.height / 2) - (rect.top + rect.height / 2);
        view.x = cx - (cx - view.x) * (s2 / s1);
        view.y = cy - (cy - view.y) * (s2 / s1);
        view.scale = s2;
        apply(true);
    }
    function rotate(deg) {
        view.rot = (view.rot + deg) % 360;
        view.scale = 1; view.x = 0; view.y = 0;
        computeBase();
        apply(true);
    }

    /* ---------- Souris, tactile, molette ---------- */
    stage.addEventListener('wheel', (e) => {
        if (items[index]?.type === 'pdf') return;
        e.preventDefault();
        zoomAt(e.deltaY < 0 ? 1.15 : 1 / 1.15, e.clientX, e.clientY);
    }, { passive: false });

    stage.addEventListener('pointerdown', (e) => {
        if (items[index]?.type === 'pdf') return;
        stage.setPointerCapture(e.pointerId);
        pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        moved = 0;
        if (pointers.size === 2) {
            const [a, b] = [...pointers.values()];
            pinchDist = Math.hypot(a.x - b.x, a.y - b.y);
        }
        if (view.scale > 1) stage.style.cursor = 'grabbing';
    });

    stage.addEventListener('pointermove', (e) => {
        const p = pointers.get(e.pointerId);
        if (!p) return;
        if (pointers.size === 2) {
            pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
            const [a, b] = [...pointers.values()];
            const dist = Math.hypot(a.x - b.x, a.y - b.y);
            if (pinchDist) zoomAt(dist / pinchDist, (a.x + b.x) / 2, (a.y + b.y) / 2);
            pinchDist = dist;
            moved = 99;
            return;
        }
        const dx = e.clientX - p.x, dy = e.clientY - p.y;
        pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        moved += Math.abs(dx) + Math.abs(dy);
        if (view.scale > 1) { view.x += dx; view.y += dy; apply(false); }
    });

    const endPointer = (e) => {
        if (!pointers.has(e.pointerId)) return;
        pointers.delete(e.pointerId);
        pinchDist = 0;
        stage.style.cursor = view.scale > 1 ? 'grab' : 'default';
        if (moved < 6 && pointers.size === 0) {
            const now = Date.now();
            if (now - lastTap < 300) { // double clic / double tape : zoom ou retour
                view.scale > 1 ? (view.scale = 1, apply(true)) : zoomAt(2.5, e.clientX, e.clientY);
                lastTap = 0;
            } else {
                lastTap = now;
                if (e.target === stage && view.scale <= 1.001) setTimeout(() => { if (lastTap && Date.now() - lastTap >= 280) close(); }, 300);
            }
        }
    };
    stage.addEventListener('pointerup', endPointer);
    stage.addEventListener('pointercancel', endPointer);

    /* ---------- Boutons ---------- */
    root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-viewer-action]');
        if (btn) {
            const a = btn.dataset.viewerAction;
            if (a === 'close') close();
            else if (a === 'prev') show(index - 1);
            else if (a === 'next') show(index + 1);
            else if (a === 'zoom-in') zoomAt(1.4);
            else if (a === 'zoom-out') zoomAt(1 / 1.4);
            else if (a === 'rotate-left') rotate(-90);
            else if (a === 'rotate-right') rotate(90);
            else if (a === 'reset') { view.rot = 0; resetView(); }
        } else if (e.target.hasAttribute('data-viewer-close')) {
            close();
        }
    });

    /* ---------- Clavier ---------- */
    document.addEventListener('keydown', (e) => {
        if (!isOpen) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowLeft') show(index - 1);
        else if (e.key === 'ArrowRight') show(index + 1);
        else if (e.key === '+' || e.key === '=') zoomAt(1.4);
        else if (e.key === '-') zoomAt(1 / 1.4);
        else if (e.key === '0') { view.rot = 0; resetView(); }
        else if (e.key.toLowerCase() === 'r') rotate(e.shiftKey ? -90 : 90);
        else if (e.key === 'Tab') { // garde le focus dans la visionneuse
            const f = [...root.querySelectorAll('button:not(.hidden), a[href]:not(.hidden)')].filter((n) => n.offsetParent !== null);
            if (!f.length) return;
            const first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    window.addEventListener('resize', () => { if (isOpen && items[index]?.type !== 'pdf' && img.naturalWidth) { computeBase(); apply(false); } });
}