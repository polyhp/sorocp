// Flux SSE temps réel pour les notifications in-app (non bloquant pour les requêtes HTTP)

function initNotificationsSse() {
    const badge = document.querySelector('[data-sse-badge]');
    const toast = document.querySelector('[data-sse-toast]');
    const streamUrl = badge?.dataset.streamUrl;

    if (!badge || !streamUrl || !('EventSource' in window)) {
        return;
    }

    let lastSeenCount = Number(badge.textContent || '0');
    let es = null;

    const connect = () => {
        if (es || document.hidden) {
            return;
        }
        es = new EventSource(streamUrl);

        es.addEventListener('notifications', (event) => {
            try {
                const payload = JSON.parse(event.data);
                const count = Number(payload.unread_count || 0);

                badge.textContent = String(count);
                badge.classList.toggle('hidden', count === 0);

                if (toast && count > lastSeenCount && Array.isArray(payload.notifications) && payload.notifications.length) {
                    const latest = payload.notifications[0];
                    toast.textContent = latest.message || 'Nouvelle notification SOROC-P';
                    toast.classList.remove('hidden');
                    setTimeout(() => toast.classList.add('hidden'), 6000);
                }
                lastSeenCount = count;
            } catch {
                // Ignorer payload SSE malformé
            }
        });

        es.onerror = () => {
            // La directive serveur `retry: 15000` gère l'intervalle sans saturer PHP
        };
    };

    const disconnect = () => {
        if (es) {
            es.close();
            es = null;
        }
    };

    // Différer après le chargement initial pour ne jamais concurrencer le rendu / clics
    setTimeout(connect, 600);

    window.addEventListener('beforeunload', disconnect);
    window.addEventListener('pagehide', disconnect);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            disconnect();
        } else {
            connect();
        }
    });
}

initNotificationsSse();
