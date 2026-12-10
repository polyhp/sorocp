// Carte lecture seule multi-marqueurs (client, garant, visite GPS)

let validationLeafletPromise = null;

function loadLeafletOnce() {
    if (window.L) return Promise.resolve(window.L);
    if (validationLeafletPromise) return validationLeafletPromise;

    validationLeafletPromise = new Promise((resolve, reject) => {
        if (!document.getElementById('leaflet-css-lazy')) {
            const link = document.createElement('link');
            link.id = 'leaflet-css-lazy';
            link.rel = 'stylesheet';
            link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(link);
        }

        const script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.async = true;
        script.onload = () => resolve(window.L);
        script.onerror = () => reject(new Error('Leaflet indisponible'));
        document.body.appendChild(script);
    });

    return validationLeafletPromise;
}

function initValidationGeoMap() {
    const root = document.querySelector('[data-validation-map]');
    if (!root) return;

    const toggleBtn = root.querySelector('[data-validation-map-toggle]');
    const mapWrap = root.querySelector('[data-validation-map-wrap]');
    const mapCanvas = root.querySelector('[data-validation-map-canvas]');

    let points = {};
    try {
        points = JSON.parse(root.dataset.points || '{}');
    } catch {
        points = {};
    }

    let initialized = false;

    async function renderMap() {
        if (initialized || !mapCanvas) return;
        initialized = true;

        const L = await loadLeafletOnce();
        const coords = [];

        const map = L.map(mapCanvas).setView([6.3702928, 2.3912362], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        const addPin = (pt, color, label) => {
            if (!pt || !Number.isFinite(pt.lat) || !Number.isFinite(pt.lng)) return null;
            coords.push([pt.lat, pt.lng]);
            return L.circleMarker([pt.lat, pt.lng], {
                radius: 9,
                color: '#ffffff',
                weight: 2,
                fillColor: color,
                fillOpacity: 0.95,
            }).addTo(map).bindPopup(`<strong>${label}</strong><br>${pt.desc || ''}`);
        };

        addPin(points.client, '#005235', 'Domicile client');
        addPin(points.garant, '#4338ca', 'Domicile garant');
        addPin(points.visite, '#dc2626', 'Position GPS visite');

        if (points.client && points.visite && Number.isFinite(points.client.lat) && Number.isFinite(points.visite.lat)) {
            L.polyline(
                [[points.client.lat, points.client.lng], [points.visite.lat, points.visite.lng]],
                { color: '#dc2626', dashArray: '6, 6', weight: 2 }
            ).addTo(map);
        }

        if (coords.length === 1) {
            map.setView(coords[0], 15);
        } else if (coords.length > 1) {
            map.fitBounds(L.latLngBounds(coords), { padding: [30, 30] });
        }

        setTimeout(() => map.invalidateSize(), 150);
    }

    if (toggleBtn && mapWrap) {
        toggleBtn.addEventListener('click', () => {
            const hidden = mapWrap.classList.toggle('hidden');
            toggleBtn.textContent = hidden ? 'Afficher la carte comparative' : 'Masquer la carte';
            if (!hidden) renderMap();
        });
    }
}

initValidationGeoMap();
