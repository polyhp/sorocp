(function () {
    const bouton = document.getElementById('remonter');
    if (!bouton) return;
    const SEUIL = 10;

    function majBouton() {
        const visible = (window.scrollY || document.documentElement.scrollTop) > SEUIL;
        bouton.classList.toggle('opacity-0', !visible);
        bouton.classList.toggle('translate-y-6', !visible);
        bouton.classList.toggle('pointer-events-none', !visible);
        bouton.tabIndex = visible ? 0 : -1;
        bouton.setAttribute('aria-hidden', visible ? 'false' : 'true');
    }

    window.addEventListener('scroll', majBouton, { passive: true });
    majBouton();

    bouton.addEventListener('click', () => {
        const reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduit ? 'auto' : 'smooth' });
    });
})();
