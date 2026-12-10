// resources/js/pages/admin-shell.js
if (!window.__sorocShell) {
    window.__sorocShell = true;

    const KEY = 'soroc_sidebar_collapsed';
    const q = (s) => document.querySelector(s);
    const isDesktop = () => window.innerWidth >= 1024;

    const setDrawer = (open) => {
        const sb = q('#admin-sidebar'), ov = q('#admin-sidebar-overlay');
        if (!sb || !ov) return;
        sb.classList.toggle('-translate-x-full', !open);
        sb.classList.toggle('translate-x-0', open);
        ov.classList.toggle('opacity-0', !open);
        ov.classList.toggle('pointer-events-none', !open);
        document.body.classList.toggle('overflow-hidden', open && !isDesktop());
        document.querySelectorAll('[data-sidebar-open]')
            .forEach((b) => b.setAttribute('aria-expanded', String(open)));
    };

    const setCollapsed = (c, persist = true) => {
        const sb = q('#admin-sidebar');
        if (!sb) return;
        sb.classList.toggle('lg:w-20', c);
        sb.classList.toggle('lg:w-64', !c);
        sb.querySelectorAll('[data-sidebar-label],[data-sidebar-submenu]')
            .forEach((el) => el.classList.toggle('lg:hidden', c));
        q('[data-sidebar-collapse-icon]')?.classList.toggle('rotate-180', c);
        q('[data-sidebar-collapse]')?.setAttribute('aria-expanded', String(!c));
        if (persist) { try { localStorage.setItem(KEY, c ? '1' : '0'); } catch (_) { } }
    };

    const isCollapsed = () => q('#admin-sidebar')?.classList.contains('lg:w-20');

    const setUserMenu = (open) => {
        q('[data-user-menu-panel]')?.classList.toggle('hidden', !open);
        q('[data-user-menu-btn]')?.setAttribute('aria-expanded', String(open));
        q('[data-user-menu-chevron]')?.classList.toggle('rotate-180', open);
    };

    // Un seul écouteur, délégué : survit aux remplacements de DOM
    document.addEventListener('click', (e) => {
        const t = e.target;

        if (t.closest('[data-sidebar-open]')) { e.preventDefault(); return setDrawer(true); }
        if (t.closest('[data-sidebar-close]') || t.closest('#admin-sidebar-overlay')) {
            e.preventDefault(); return setDrawer(false);
        }
        if (t.closest('[data-sidebar-collapse]')) {
            e.preventDefault(); return setCollapsed(!isCollapsed());
        }

        const gBtn = t.closest('[data-sidebar-group-btn]');
        if (gBtn) {
            e.preventDefault();
            const sub = gBtn.closest('[data-sidebar-group]')?.querySelector('[data-sidebar-submenu]');
            if (!sub) return;
            if (isCollapsed() && isDesktop()) setCollapsed(false);
            const open = isCollapsed() ? true : sub.classList.contains('hidden');
            sub.classList.toggle('hidden', !open);
            gBtn.setAttribute('aria-expanded', String(open));
            gBtn.querySelector('[data-sidebar-chevron]')?.classList.toggle('rotate-180', open);
            return;
        }

        if (t.closest('[data-user-menu-btn]')) {
            e.preventDefault();
            return setUserMenu(q('[data-user-menu-panel]')?.classList.contains('hidden'));
        }
        if (!t.closest('[data-user-menu]')) setUserMenu(false);

        if (t.closest('#admin-sidebar a[href]') && !isDesktop()) setDrawer(false);

        // Ligne ou carte cliquable
        if (!t.closest('a, button, input, select, textarea, [data-viewer-trigger]')) {
            const row = t.closest('[data-href]');
            if (row?.dataset.href) window.location.href = row.dataset.href;
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { setDrawer(false); setUserMenu(false); }
    });
    window.addEventListener('resize', () => { if (isDesktop()) setDrawer(false); });
    window.addEventListener('pageshow', () => setDrawer(false));

    const init = () => {
        let c = false;
        try { c = localStorage.getItem(KEY) === '1'; } catch (_) { }
        setCollapsed(c, false);
    };
    document.addEventListener('DOMContentLoaded', init);
    document.addEventListener('livewire:navigated', init);
    if (document.readyState !== 'loading') init();
}