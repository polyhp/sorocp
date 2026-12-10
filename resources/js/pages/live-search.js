(function () {
    const TYPING_DEBOUNCE_MS = 400;

    function buildSkeletonHtml(rowCount = 6) {
        const rows = Array.from({ length: rowCount }, () => `
            <div class="rounded-2xl border border-border bg-background p-4 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <div class="h-10 w-10 rounded-full bg-border/70 shrink-0"></div>
                    <div class="space-y-2 flex-1 max-w-md">
                        <div class="h-3.5 w-2/3 rounded-lg bg-border/70"></div>
                        <div class="h-3 w-1/2 rounded-lg bg-border/50"></div>
                    </div>
                </div>
                <div class="hidden sm:block h-6 w-20 rounded-full bg-border/60 shrink-0"></div>
                <div class="h-8 w-24 rounded-xl bg-border/60 shrink-0"></div>
            </div>
        `).join('');

        return `
            <div data-live-skeleton="true" class="space-y-3 animate-pulse" aria-label="Chargement en cours">
                <div class="flex items-center justify-between px-1">
                    <div class="h-3.5 w-32 rounded bg-border/70"></div>
                    <div class="h-3.5 w-44 rounded bg-border/50 hidden sm:block"></div>
                </div>
                ${rows}
            </div>
        `;
    }

    document.querySelectorAll('form[data-live-form]').forEach((form) => {
        const targetSelector = form.dataset.liveTarget || '#dossiers-results';
        const targetEl = document.querySelector(targetSelector);
        if (!targetEl) return;

        const progressEl = form.closest('.rounded-2xl')?.querySelector('[data-live-progress]')
            || form.querySelector('[data-live-progress]');
        const searchInput = form.querySelector('input[type="search"], input[name="search"]');
        const statutHidden = form.querySelector('[data-live-statut]');

        let debounceTimer = null;
        let activeController = null;
        let lastHtmlHash = targetEl.innerHTML;

        function buildUrlFromForm() {
            const url = new URL(form.action || window.location.href, window.location.origin);
            const data = new FormData(form);
            for (const [key, value] of data.entries()) {
                const str = String(value).trim();
                if (str !== '') {
                    url.searchParams.set(key, str);
                }
            }
            return url.toString();
        }

        // Changement optimiste instantané des pastilles de statut avant réponse serveur
        function updateStatusChips(selectedValue) {
            const chipsWrap = form.querySelector('[data-status-chips]');
            if (!chipsWrap) return;
            chipsWrap.querySelectorAll('[data-chip]').forEach((chip) => {
                const active = chip.dataset.chip === selectedValue;
                chip.classList.toggle('bg-primary', active);
                chip.classList.toggle('text-white', active);
                chip.classList.toggle('shadow-soft', active);
                chip.classList.toggle('border', !active);
                chip.classList.toggle('border-border', !active);
                chip.classList.toggle('bg-surface', !active);
                chip.classList.toggle('text-muted-foreground', !active);
            });
        }

        function showGraySkeleton() {
            if (targetEl.querySelector('[data-live-skeleton="true"]')) {
                return;
            }
            targetEl.setAttribute('aria-busy', 'true');
            targetEl.innerHTML = buildSkeletonHtml(5);
        }

        async function fetchAndSwap(requestUrl, pushHistory = true) {
            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();

            if (progressEl) progressEl.classList.remove('hidden');
            showGraySkeleton();

            try {
                const response = await fetch(requestUrl, {
                    signal: activeController.signal,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Live-Fragment': '1',
                        'Accept': 'text/html',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const freshTarget = doc.querySelector(targetSelector);
                const nextHtml = freshTarget ? freshTarget.innerHTML : html;

                // Ne pas redessiner si le contenu retourné est identique à l'état précédent
                if (nextHtml && nextHtml !== lastHtmlHash) {
                    targetEl.innerHTML = nextHtml;
                    lastHtmlHash = nextHtml;
                } else if (targetEl.querySelector('[data-live-skeleton="true"]')) {
                    targetEl.innerHTML = lastHtmlHash;
                }

                if (pushHistory) {
                    window.history.replaceState({}, '', requestUrl);
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    window.location.href = requestUrl;
                }
            } finally {
                targetEl.removeAttribute('aria-busy');
                if (progressEl) progressEl.classList.add('hidden');
            }
        }

        function scheduleLiveFetch(delayMs) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                fetchAndSwap(buildUrlFromForm());
            }, delayMs);
        }

        if (searchInput) {
            // Attend que l'utilisateur ait fini de taper (400 ms de pause)
            searchInput.addEventListener('input', () => scheduleLiveFetch(TYPING_DEBOUNCE_MS));

            document.addEventListener('keydown', (e) => {
                if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
                    const tag = (document.activeElement?.tagName || '').toUpperCase();
                    if (tag !== 'INPUT' && tag !== 'TEXTAREA' && tag !== 'SELECT') {
                        e.preventDefault();
                        searchInput.focus();
                        searchInput.select();
                    }
                }
            });
        }

        form.querySelectorAll('select, input[type="date"]').forEach((field) => {
            field.addEventListener('change', () => scheduleLiveFetch(0));
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            e.stopPropagation();
            scheduleLiveFetch(0);
        });

        form.addEventListener('click', (e) => {
            const chip = e.target.closest('[data-chip]');
            if (chip && statutHidden) {
                e.preventDefault();
                statutHidden.value = chip.dataset.chip || '';
                updateStatusChips(statutHidden.value);
                scheduleLiveFetch(0);
                return;
            }

            const resetLink = e.target.closest('[data-reset]');
            if (resetLink) {
                e.preventDefault();
                form.reset();
                if (searchInput) searchInput.value = '';
                if (statutHidden) {
                    statutHidden.value = '';
                    updateStatusChips('');
                }
                form.querySelectorAll('select, input[type="date"]').forEach((el) => {
                    el.value = '';
                });
                fetchAndSwap(resetLink.href);
            }
        });

        targetEl.addEventListener('click', (e) => {
            const link = e.target.closest('thead a[href], nav a[href], [data-reset]');
            if (!link) return;
            e.preventDefault();
            fetchAndSwap(link.href);
        });
    });
})();
