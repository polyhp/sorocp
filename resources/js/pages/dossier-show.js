(function () {
    const buttons = document.querySelectorAll('[data-tab-btn]');
    const panels = document.querySelectorAll('[data-tab-panel]');

    function hydrateDeferredImages(container) {
        if (!container) return;
        container.querySelectorAll('img[data-deferred-src]').forEach((img) => {
            const targetSrc = img.dataset.deferredSrc;
            if (targetSrc) {
                img.src = targetSrc;
                img.removeAttribute('data-deferred-src');
            }
        });
    }

    function activateTab(key) {
        buttons.forEach((btn) => {
            const active = btn.dataset.tabBtn === key;
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            btn.classList.toggle('bg-primary', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-muted-foreground', !active);
            btn.classList.toggle('hover:text-foreground', !active);
            btn.classList.toggle('hover:bg-surface', !active);
        });

        panels.forEach((panel) => {
            const visible = panel.dataset.tabPanel === key;
            panel.classList.toggle('hidden', !visible);
            if (visible) {
                hydrateDeferredImages(panel);
            }
        });
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.tabBtn;
            activateTab(key);
            const url = new URL(window.location.href);
            url.searchParams.set('tab', key);
            window.history.replaceState({}, '', url);
        });
    });

    // Hydrater uniquement l'onglet actif initial
    panels.forEach((panel) => {
        if (!panel.classList.contains('hidden')) {
            hydrateDeferredImages(panel);
        }
    });

    window.goToTab = activateTab;

    document.querySelectorAll('[data-toggle-target]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const target = document.getElementById(trigger.dataset.toggleTarget);
            if (!target) return;
            const willShow = target.classList.contains('hidden');
            target.classList.toggle('hidden', !willShow);
            const labelOpen = trigger.dataset.labelOpen;
            const labelClosed = trigger.dataset.labelClosed;
            if (labelOpen && labelClosed) {
                trigger.textContent = willShow ? labelOpen : labelClosed;
            }
        });
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-viewer-trigger]');
        if (!trigger) return;
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('open-document-viewer', {
            detail: {
                url: trigger.dataset.viewerUrl,
                title: trigger.dataset.viewerTitle || 'Document',
                isPdf: trigger.dataset.viewerPdf === '1',
            },
        }));
    });
})();
