import Alpine from 'alpinejs';

if (!document.querySelector('[wire\\:id]') && !window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}

function createSpinnerSvg() {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'animate-spin h-4 w-4 shrink-0');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');

    const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
    circle.setAttribute('class', 'opacity-25');
    circle.setAttribute('cx', '12');
    circle.setAttribute('cy', '12');
    circle.setAttribute('r', '10');
    circle.setAttribute('stroke', 'currentColor');
    circle.setAttribute('stroke-width', '4');

    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('class', 'opacity-75');
    path.setAttribute('fill', 'currentColor');
    path.setAttribute('d', 'M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z');

    svg.appendChild(circle);
    svg.appendChild(path);

    return svg;
}

function activateButtonLoader(button) {
    if (!button || button.dataset.loadingActive === 'true') {
        return;
    }

    button.dataset.loadingActive = 'true';
    button.dataset.originalHtml = button.innerHTML;

    const customText = button.dataset.loadingText;
    const labelText = customText && customText.trim() !== ''
        ? customText.trim()
        : (button.textContent || '').trim();

    const span = document.createElement('span');
    span.textContent = labelText || 'Chargement...';

    button.replaceChildren(createSpinnerSvg(), span);
    button.classList.add('cursor-wait', 'opacity-80');

    if (button.tagName === 'BUTTON') {
        button.disabled = true;
    } else {
        button.setAttribute('aria-disabled', 'true');
        button.classList.add('pointer-events-none');
    }
}

function showNavigationSkeletonOverlay() {
    const main = document.querySelector('main');
    if (!main || main.querySelector('[data-page-skeleton]')) {
        return;
    }

    const overlay = document.createElement('div');
    overlay.dataset.pageSkeleton = 'true';
    overlay.className = 'mt-4 space-y-4 animate-pulse';
    overlay.innerHTML = `
        <div class="h-10 w-64 rounded-xl bg-border/60"></div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="h-24 rounded-2xl bg-border/50"></div>
            <div class="h-24 rounded-2xl bg-border/50"></div>
            <div class="h-24 rounded-2xl bg-border/50"></div>
        </div>
        <div class="h-56 rounded-2xl bg-border/40"></div>
    `;
    main.prepend(overlay);
}

function resetAllLoaders() {
    document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
        delete form.dataset.submitting;
    });

    document.querySelectorAll('[data-page-skeleton]').forEach((el) => el.remove());

    document.querySelectorAll('[data-loading-active="true"]').forEach((button) => {
        if (button.dataset.originalHtml !== undefined) {
            button.innerHTML = button.dataset.originalHtml;
        }
        delete button.dataset.loadingActive;
        delete button.dataset.originalHtml;
        button.classList.remove('cursor-wait', 'opacity-80', 'pointer-events-none');

        if (button.tagName === 'BUTTON') {
            button.disabled = false;
        } else {
            button.removeAttribute('aria-disabled');
        }
    });
}

// Retour visuel immédiat sans attendre la réponse serveur sur toute soumission standard
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    if (form.hasAttribute('data-no-loader') || form.hasAttribute('data-live-form') || form.closest('[wire\\:id]')) {
        return;
    }

    if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    const submitter = event.submitter || form.querySelector('button[type="submit"]:not(:disabled), input[type="submit"]:not(:disabled)');
    if (!submitter || submitter.hasAttribute('data-no-loader')) {
        return;
    }

    if (submitter.name && !form.querySelector(`input[type="hidden"][data-submitter-mirror="${submitter.name}"]`)) {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = submitter.name;
        hidden.value = submitter.value;
        hidden.dataset.submitterMirror = submitter.name;
        form.appendChild(hidden);
    }

    form.dataset.submitting = 'true';
    activateButtonLoader(submitter);
});

// Retour optimiste immédiat + squelette gris lors de la navigation
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('a[data-nav-loader="true"]');
    if (!trigger || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || trigger.target === '_blank') {
        return;
    }

    activateButtonLoader(trigger);
    showNavigationSkeletonOverlay();
});

// Boutons avec changement optimiste immédiat côté client
document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-optimistic-toggle]');
    if (!btn) {
        return;
    }

    const pressed = btn.getAttribute('aria-pressed') === 'true';
    btn.setAttribute('aria-pressed', pressed ? 'false' : 'true');
});

window.addEventListener('pageshow', () => {
    resetAllLoaders();
});
