// Composant carte Leaflet + OpenStreetMap + Nominatim proxy chargé paresseusement à la demande
import { decodePlusCode, encodePlusCode } from '../utils/plus-code';

let leafletLoaderPromise = null;

/**
 * Calcul Haversine côté client (distance en mètres entre deux points GPS).
 */
window.sorocHaversineMeters = function sorocHaversineMeters(lat1, lng1, lat2, lng2) {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const R = 6371000;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2
        + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a))));
};

function ensureLeafletLoaded() {
    if (window.L) {
        return Promise.resolve(window.L);
    }

    if (leafletLoaderPromise) {
        return leafletLoaderPromise;
    }

    leafletLoaderPromise = new Promise((resolve, reject) => {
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
        script.onerror = () => reject(new Error('Impossible de charger Leaflet.'));
        document.body.appendChild(script);
    });

    return leafletLoaderPromise;
}

function initLocationPicker(root) {
    if (root.dataset.initialized === '1') {
        return;
    }
    root.dataset.initialized = '1';

    const readonly = root.dataset.readonly === '1';
    const searchUrl = root.dataset.searchUrl;
    const reverseUrl = root.dataset.reverseUrl;
    const wireModel = root.dataset.wireModel;

    const latInput = root.querySelector('[data-loc-lat]');
    const lngInput = root.querySelector('[data-loc-lng]');
    const plusCodeInput = root.querySelector('[data-loc-pluscode]');
    const precisionInput = root.querySelector('[data-loc-precision]');
    const sourceInput = root.querySelector('[data-loc-source]');
    const communeInput = root.querySelector('[data-loc-commune]');
    const quartierInput = root.querySelector('[data-loc-quartier]');
    const departementInput = root.querySelector('[data-loc-departement]');
    const repereInput = root.querySelector('[data-loc-repere]');

    const warningEl = root.querySelector('[data-loc-warning]');
    const warningMetersEl = root.querySelector('[data-loc-warning-meters]');
    const statusEl = root.querySelector('[data-loc-status]');

    const gpsBtn = root.querySelector('[data-loc-gps]');
    const watchBtn = root.querySelector('[data-loc-watch]');
    const watchDot = root.querySelector('[data-loc-watch-dot]');
    const watchLabel = root.querySelector('[data-loc-watch-label]');
    const realtimeDot = root.querySelector('[data-loc-live-dot]');
    const realtimeText = root.querySelector('[data-loc-realtime-text]');
    const realtimeMeta = root.querySelector('[data-loc-realtime-meta]');
    const mapToggleBtn = root.querySelector('[data-loc-map-toggle]');
    const mapWrap = root.querySelector('[data-loc-map-wrap]');
    const mapSkeleton = root.querySelector('[data-loc-skeleton]');
    const mapEl = root.querySelector('[data-loc-map]');

    const searchInput = root.querySelector('[data-loc-search]');
    const resultsWrap = root.querySelector('[data-loc-search-results]');
    const linksWrap = root.querySelector('[data-loc-links]');
    const gmapsLink = root.querySelector('[data-loc-gmaps]');
    const waLink = root.querySelector('[data-loc-whatsapp]');

    let mapInstance = null;
    let marker = null;
    let searchTimer = null;
    let searchController = null;
    let reverseController = null;
    let watchId = null;
    let lastReverseAt = 0;

    function updateRealtimeBar(lat, lng, source, precision = null, isLiveWatching = false) {
        if (realtimeDot) {
            realtimeDot.classList.remove('bg-amber-400', 'bg-emerald-500', 'animate-pulse');
            realtimeDot.classList.add(Number.isFinite(lat) && Number.isFinite(lng) ? 'bg-emerald-500' : 'bg-amber-400');
            if (isLiveWatching) realtimeDot.classList.add('animate-pulse');
        }
        if (realtimeText) {
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
                if (root.dataset.compactVisitor === '1') {
                    realtimeText.textContent = `Code Map : ${encodePlusCode(lat, lng)}`;
                } else {
                    const precTxt = Number.isFinite(precision) && precision > 0 ? ` (±${Math.round(precision)} m)` : '';
                    const prefix = isLiveWatching ? 'GPS temps réel' : 'Position';
                    realtimeText.textContent = `${prefix} : ${lat.toFixed(6)}, ${lng.toFixed(6)}${precTxt}`;
                }
            } else {
                realtimeText.textContent = root.dataset.compactVisitor === '1'
                    ? 'En attente de position — cliquez sur Ma position ou saisissez un Code unique Map'
                    : 'Localisation en attente — recherchez un quartier, cliquez sur la carte ou activez le suivi temps réel';
            }
        }
        if (realtimeMeta) {
            const nowStr = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            realtimeMeta.textContent = `${source || sourceInput?.value || 'CARTE'}${isLiveWatching ? ' • LIVE ' + nowStr : ''}`;
        }
    }

    function showStatus(msg) {
        if (!statusEl) return;
        statusEl.textContent = msg;
        statusEl.classList.remove('hidden');
    }

    function updateAccuracyWarning(meters) {
        if (!warningEl) return;
        const show = Number.isFinite(meters) && meters > 100;
        warningEl.classList.toggle('hidden', !show);
        if (warningMetersEl && show) {
            warningMetersEl.textContent = String(Math.round(meters));
        }
    }

    function updateLinksAndLivewire(pushToWire = true) {
        const lat = parseFloat(latInput?.value || '');
        const lng = parseFloat(lngInput?.value || '');
        const valid = Number.isFinite(lat) && Number.isFinite(lng);

        if (linksWrap) {
            linksWrap.classList.toggle('hidden', !valid);
        }

        if (valid) {
            const gUrl = `https://www.google.com/maps/dir/?api=1&destination=${lat.toFixed(7)},${lng.toFixed(7)}`;
            if (gmapsLink) gmapsLink.href = gUrl;
            if (waLink) {
                const label = waLink.dataset.label || 'Localisation';
                const repere = repereInput?.value || '';
                const text = encodeURIComponent(`${label} — Repère : ${repere} ${gUrl}`.trim());
                waLink.href = `https://wa.me/?text=${text}`;
            }
        }

        if (pushToWire && wireModel && window.Livewire) {
            const wireRoot = root.closest('[wire\\:id]');
            const component = wireRoot ? window.Livewire.find(wireRoot.getAttribute('wire:id')) : null;
            if (component) {
                component.set(wireModel, {
                    latitude: valid ? lat : null,
                    longitude: valid ? lng : null,
                    precision_metres: precisionInput?.value ? Number(precisionInput.value) : null,
                    commune: communeInput?.value || null,
                    quartier: quartierInput?.value || null,
                    departement: departementInput?.value || null,
                    point_de_repere: repereInput?.value || '',
                    source: sourceInput?.value || 'CARTE',
                });
            }
        }
    }

    function syncExternalLinksAndLivewire() {
        const lat = parseFloat(latInput?.value || '');
        const lng = parseFloat(lngInput?.value || '');
        const prec = parseFloat(precisionInput?.value || '');
        updateRealtimeBar(lat, lng, sourceInput?.value || 'CARTE', Number.isFinite(prec) ? prec : null, watchId !== null);
        updateLinksAndLivewire(true);
    }

    async function reverseGeocode(lat, lng) {
        if (readonly || !reverseUrl) return;
        if (reverseController) reverseController.abort();
        reverseController = new AbortController();

        try {
            const resp = await fetch(`${reverseUrl}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`, {
                signal: reverseController.signal,
                headers: { 'Accept': 'application/json' },
            });
            if (!resp.ok) return;
            const json = await resp.json();
            const d = json.data;
            if (!d) return;

            if (quartierInput && d.quartier) quartierInput.value = d.quartier;
            if (departementInput && d.departement) departementInput.value = d.departement;
            if (communeInput && d.commune) {
                const match = Array.from(communeInput.options).find(
                    (o) => o.value.toLowerCase() === d.commune.toLowerCase()
                );
                if (match) communeInput.value = match.value;
            }
            syncExternalLinksAndLivewire();
        } catch (err) {
            if (err.name !== 'AbortError') {
                // Ne bloque pas la saisie manuelle en cas de réseau faible
            }
        }
    }

    function applyCoordinates(lat, lng, source, precision = null, runReverse = true, updatePlusCode = true) {
        if (latInput) latInput.value = Number(lat).toFixed(7);
        if (lngInput) lngInput.value = Number(lng).toFixed(7);
        if (updatePlusCode && plusCodeInput && Number.isFinite(Number(lat)) && Number.isFinite(Number(lng))) {
            plusCodeInput.value = encodePlusCode(Number(lat), Number(lng));
        }
        if (sourceInput && source) sourceInput.value = source;

        if (precision !== null && precisionInput) {
            const rounded = Math.round(precision);
            precisionInput.value = String(rounded);
            updateAccuracyWarning(rounded);
        } else if (source === 'CARTE') {
            updateAccuracyWarning(0);
        }

        if (marker && mapInstance) {
            marker.setLatLng([lat, lng]);
            mapInstance.setView([lat, lng], Math.max(mapInstance.getZoom(), 15));
        }

        updateRealtimeBar(Number(lat), Number(lng), source, precision, watchId !== null);
        syncExternalLinksAndLivewire();

        if (runReverse) {
            reverseGeocode(lat, lng);
        }
    }

    async function openMapLazy() {
        if (!mapWrap || !mapEl) return;

        mapWrap.classList.remove('hidden');
        if (mapToggleBtn) mapToggleBtn.textContent = 'Masquer la carte';

        try {
            const L = await ensureLeafletLoaded();
            if (!L) return;

            const startLat = parseFloat(latInput?.value || '') || 6.3702928;
            const startLng = parseFloat(lngInput?.value || '') || 2.3912362;

            if (!mapInstance) {
                mapInstance = L.map(mapEl).setView([startLat, startLng], 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(mapInstance);

                marker = L.marker([startLat, startLng], { draggable: !readonly }).addTo(mapInstance);

                if (!readonly) {
                    marker.on('dragend', () => {
                        const pos = marker.getLatLng();
                        applyCoordinates(pos.lat, pos.lng, 'CARTE', null, true);
                    });

                    mapInstance.on('click', (e) => {
                        applyCoordinates(e.latlng.lat, e.latlng.lng, 'CARTE', null, true);
                    });
                }
            }

            if (mapSkeleton) mapSkeleton.classList.add('hidden');
            setTimeout(() => mapInstance.invalidateSize(), 100);
        } catch {
            if (mapSkeleton) {
                mapSkeleton.innerHTML = '<span class="text-xs font-medium text-destructive">Carte indisponible hors ligne — saisissez les champs manuellement.</span>';
            }
        }
    }

    if (mapToggleBtn && mapWrap) {
        mapToggleBtn.addEventListener('click', () => {
            const isHidden = mapWrap.classList.contains('hidden');
            if (isHidden) {
                openMapLazy();
            } else {
                mapWrap.classList.add('hidden');
                mapToggleBtn.textContent = readonly ? 'Voir sur la carte' : 'Afficher la carte OpenStreetMap';
            }
        });
    }

    // Import paresseux automatique via IntersectionObserver uniquement si autoMapOnVisible est activé
    if (root.dataset.autoLoad === '1' && 'IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                obs.disconnect();
                openMapLazy();
            }
        }, { threshold: 0.1 });
        obs.observe(root);
    }

    if (!readonly && gpsBtn) {
        const checkSecureContextHint = () => {
            if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(window.location.hostname)) {
                showStatus('GPS navigateur bloqué sur HTTP non sécurisé : utilisez http://localhost:8000 (ou HTTPS), la recherche d\'adresse ou la carte interactive.');
                return false;
            }
            return true;
        };

        gpsBtn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                showStatus('La géolocalisation n\'est pas supportée par ce navigateur.');
                return;
            }
            if (!checkSecureContextHint()) return;

            const original = gpsBtn.textContent;
            gpsBtn.textContent = 'Acquisition GPS...';
            if (root.dataset.noAutoMap !== '1') {
                openMapLazy();
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    applyCoordinates(pos.coords.latitude, pos.coords.longitude, 'GPS', pos.coords.accuracy, true);
                    gpsBtn.textContent = 'Position enregistrée ✓';
                    showStatus(`Coordonnées GPS capturées (précision ±${Math.round(pos.coords.accuracy)} m).`);
                    setTimeout(() => { gpsBtn.textContent = original; }, 2500);
                },
                (err) => {
                    gpsBtn.textContent = original;
                    const msg = err.code === 1
                        ? 'Accès GPS refusé. Vous pouvez choisir la position directement sur la carte ou utiliser la barre de recherche.'
                        : 'Signal GPS trop faible ou délai dépassé. Utilisez la recherche ou cliquez sur la carte.';
                    showStatus(msg);
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        if (watchBtn) {
            const stopWatch = () => {
                if (watchId !== null) {
                    navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                }
                watchBtn.setAttribute('aria-pressed', 'false');
                watchBtn.classList.remove('bg-emerald-600', 'text-white', 'border-emerald-600');
                if (watchDot) watchDot.classList.remove('bg-white', 'animate-ping');
                if (watchLabel) watchLabel.textContent = 'Suivi temps réel';
                const lat = parseFloat(latInput?.value || '');
                const lng = parseFloat(lngInput?.value || '');
                updateRealtimeBar(lat, lng, sourceInput?.value, parseFloat(precisionInput?.value || ''), false);
            };

            watchBtn.addEventListener('click', () => {
                if (watchId !== null) {
                    stopWatch();
                    showStatus('Suivi GPS temps réel mis en pause.');
                    return;
                }
                if (!navigator.geolocation) {
                    showStatus('La géolocalisation n\'est pas supportée par ce navigateur.');
                    return;
                }
                if (!checkSecureContextHint()) return;

                openMapLazy();
                watchBtn.setAttribute('aria-pressed', 'true');
                watchBtn.classList.add('bg-emerald-600', 'text-white', 'border-emerald-600');
                if (watchDot) watchDot.classList.add('bg-white', 'animate-ping');
                if (watchLabel) watchLabel.textContent = 'Suivi actif...';
                showStatus('Suivi GPS temps réel activé : déplacement automatique du repère sur la carte.');

                watchId = navigator.geolocation.watchPosition(
                    (pos) => {
                        const now = Date.now();
                        const shouldReverse = now - lastReverseAt > 8000;
                        if (shouldReverse) lastReverseAt = now;
                        applyCoordinates(pos.coords.latitude, pos.coords.longitude, 'GPS', pos.coords.accuracy, shouldReverse);
                    },
                    (err) => {
                        stopWatch();
                        showStatus(err.code === 1
                            ? 'Suivi temps réel refusé : autorisez la géolocalisation dans votre navigateur.'
                            : 'Impossible d\'obtenir un flux GPS continu.');
                    },
                    { enableHighAccuracy: true, maximumAge: 3000, timeout: 15000 }
                );
            });
        }
    }

    // Recherche Nominatim via proxy Laravel (debounce 300 ms + indicateur visuel)
    if (!readonly && searchInput && resultsWrap && searchUrl) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            const q = searchInput.value.trim();

            if (q.length < 2) {
                resultsWrap.classList.add('hidden');
                resultsWrap.innerHTML = '';
                return;
            }

            resultsWrap.innerHTML = '<p class="px-3.5 py-2.5 text-xs text-muted-foreground">Recherche de localisation en cours...</p>';
            resultsWrap.classList.remove('hidden');

            searchTimer = setTimeout(async () => {
                if (searchController) searchController.abort();
                searchController = new AbortController();

                try {
                    const resp = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                        signal: searchController.signal,
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!resp.ok) {
                        resultsWrap.innerHTML = '<p class="px-3.5 py-2.5 text-xs text-destructive">Service de recherche momentanément indisponible.</p>';
                        return;
                    }
                    const json = await resp.json();
                    const items = json.data || [];

                    if (!items.length) {
                        resultsWrap.innerHTML = '<p class="px-3.5 py-2.5 text-xs text-muted-foreground">Aucun résultat trouvé.</p>';
                        resultsWrap.classList.remove('hidden');
                        return;
                    }

                    resultsWrap.replaceChildren(...items.map((item) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'w-full text-left px-3.5 py-2.5 text-xs hover:bg-primary-soft transition block';
                        btn.textContent = item.label;
                        btn.addEventListener('click', () => {
                            if (quartierInput && item.quartier) quartierInput.value = item.quartier;
                            if (departementInput && item.departement) departementInput.value = item.departement;
                            if (communeInput && item.commune) {
                                const match = Array.from(communeInput.options).find(
                                    (o) => o.value.toLowerCase() === item.commune.toLowerCase()
                                );
                                if (match) communeInput.value = match.value;
                            }
                            openMapLazy().then(() => {
                                applyCoordinates(item.latitude, item.longitude, 'RECHERCHE', null, false);
                            });
                            resultsWrap.classList.add('hidden');
                            searchInput.value = item.label;
                        });
                        return btn;
                    }));
                    resultsWrap.classList.remove('hidden');
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        resultsWrap.innerHTML = '<p class="px-3.5 py-2.5 text-xs text-muted-foreground">Recherche hors ligne impossible — cliquez sur la carte ou saisissez manuellement.</p>';
                    }
                }
            }, 300);
        });
    }

    if (!readonly && plusCodeInput) {
        const handlePlusCodeInput = () => {
            const decoded = decodePlusCode(plusCodeInput.value);
            if (decoded) {
                applyCoordinates(decoded.latitude, decoded.longitude, 'GPS', null, false, false);
                showStatus(`Code unique Map reconnu (${plusCodeInput.value.trim().toUpperCase()}).`);
            }
        };
        plusCodeInput.addEventListener('change', handlePlusCodeInput);
        plusCodeInput.addEventListener('input', () => {
            if (plusCodeInput.value.trim().includes('+') && plusCodeInput.value.trim().length >= 11) {
                handlePlusCodeInput();
            }
        });
    }

    [latInput, lngInput, communeInput, quartierInput, departementInput, repereInput].forEach((el) => {
        if (el) el.addEventListener('change', syncExternalLinksAndLivewire);
    });

    if (repereInput) {
        let repereTimer = null;
        repereInput.addEventListener('input', () => {
            clearTimeout(repereTimer);
            repereTimer = setTimeout(syncExternalLinksAndLivewire, 350);
        });
    }

    updateLinksAndLivewire(false);
}

function scanAndInitLocationPickers() {
    document.querySelectorAll('[data-location-picker]').forEach(initLocationPicker);
}

scanAndInitLocationPickers();
document.addEventListener('livewire:navigated', scanAndInitLocationPickers);

if ('MutationObserver' in window && document.body) {
    let scheduled = false;
    const observer = new MutationObserver(() => {
        if (scheduled) return;
        scheduled = true;
        queueMicrotask(() => {
            scheduled = false;
            scanAndInitLocationPickers();
        });
    });
    observer.observe(document.body, { childList: true, subtree: true });
}
