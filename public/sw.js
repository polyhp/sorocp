const CACHE_NAME = 'soroc-p-v1';

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET' || !req.url.startsWith(self.location.origin)) {
        return;
    }

    // Ne jamais mettre en cache les documents privés signés ou pages authentifiées sensibles
    if (req.url.includes('/admin/documents') || req.url.includes('/admin/exports')) {
        return;
    }

    if (req.destination === 'style' || req.destination === 'script' || req.destination === 'font' || req.destination === 'image') {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) =>
                cache.match(req).then((cached) =>
                    cached || fetch(req).then((resp) => {
                        if (resp.ok) cache.put(req, resp.clone());
                        return resp;
                    })
                )
            )
        );
    }
});
