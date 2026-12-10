// Mode hors ligne IndexedDB + capture GPS + synchronisation idempotente pour le module VISITE
import { decodePlusCode, encodePlusCode } from '../utils/plus-code';

const DB_NAME = 'soroc_visite_offline';
const DB_VERSION = 1;
const STORE_NAME = 'pending_visits';

function openOfflineDb() {
    return new Promise((resolve, reject) => {
        if (!('indexedDB' in window)) {
            reject(new Error('IndexedDB non supporté par ce navigateur.'));
            return;
        }

        const request = window.indexedDB.open(DB_NAME, DB_VERSION);
        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(STORE_NAME)) {
                db.createObjectStore(STORE_NAME, { keyPath: 'dossierId' });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function idbGetAll() {
    const db = await openOfflineDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_NAME, 'readonly');
        const req = tx.objectStore(STORE_NAME).getAll();
        req.onsuccess = () => resolve(req.result || []);
        req.onerror = () => reject(req.error);
    });
}

async function idbPut(record) {
    const db = await openOfflineDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_NAME, 'readwrite');
        tx.objectStore(STORE_NAME).put(record);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

async function idbDelete(dossierId) {
    const db = await openOfflineDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_NAME, 'readwrite');
        tx.objectStore(STORE_NAME).delete(Number(dossierId));
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
    });
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

let leafletLoaderPromise = null;

function ensureLeafletLoaded() {
    if (window.L) {
        return Promise.resolve(window.L);
    }
    if (leafletLoaderPromise) {
        return leafletLoaderPromise;
    }

    leafletLoaderPromise = new Promise((resolve, reject) => {
        if (!document.getElementById('leaflet-visite-css')) {
            const link = document.createElement('link');
            link.id = 'leaflet-visite-css';
            link.rel = 'stylesheet';
            link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(link);
        }

        const script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.async = true;
        script.onload = () => resolve(window.L);
        script.onerror = () => reject(new Error('Leaflet indisponible.'));
        document.body.appendChild(script);
    });

    return leafletLoaderPromise;
}

function computeHaversine(lat1, lng1, lat2, lng2) {
    if (typeof window.sorocHaversineMeters === 'function') {
        return window.sorocHaversineMeters(lat1, lng1, lat2, lng2);
    }

    const toRad = (deg) => (deg * Math.PI) / 180;
    const R = 6371000;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2
        + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a))));
}

async function refreshSyncBanner() {
    const banners = document.querySelectorAll('[data-visite-sync-banner]');
    if (!banners.length) return;

    let items = [];
    try {
        items = await idbGetAll();
    } catch {
        items = [];
    }

    const online = navigator.onLine;
    const queued = items.filter((item) => item.status === 'queued');
    const conflicts = items.filter((item) => item.status === 'conflict');
    const validationErrors = items.filter((item) => item.status === 'validation_error');

    banners.forEach((banner) => {
        const dot = banner.querySelector('[data-sync-dot]');
        const statusText = banner.querySelector('[data-sync-status-text]');
        const queueText = banner.querySelector('[data-sync-queue-text]');
        const trigger = banner.querySelector('[data-sync-trigger]');

        if (dot) {
            dot.className = `h-2.5 w-2.5 rounded-full ${conflicts.length ? 'bg-destructive' : (online ? 'bg-emerald-500' : 'bg-amber-500')}`;
        }

        if (statusText) {
            if (conflicts.length) {
                statusText.textContent = `Conflit de version détecté (${conflicts.length}) — rechargez le dossier`;
            } else if (validationErrors.length) {
                statusText.textContent = validationErrors[0].validationMessage || 'Une fiche hors ligne nécessite une correction avant synchronisation.';
            } else if (!online) {
                statusText.textContent = 'Mode hors ligne actif • Sauvegarde locale IndexedDB';
            } else {
                statusText.textContent = 'En ligne • Synchronisation automatique prête';
            }
        }

        if (queueText) {
            const parts = [`${queued.length} fiche${queued.length > 1 ? 's' : ''} en file locale`];
            if (conflicts.length) {
                parts.push(`${conflicts.length} conflit${conflicts.length > 1 ? 's' : ''}`);
            }
            if (validationErrors.length) {
                parts.push(`${validationErrors.length} fiche${validationErrors.length > 1 ? 's' : ''} à corriger`);
            }
            queueText.textContent = parts.join(' • ');
        }

        if (trigger) {
            trigger.classList.toggle('hidden', !online || queued.length === 0);
        }
    });
}

function buildFormDataFromPayload(payload) {
    const fd = new FormData();
    fd.append('sync_token', payload.syncToken);
    fd.append('version', String(payload.version));
    fd.append('avis', payload.avis || '');
    if (payload.note) fd.append('note', String(payload.note));
    if (payload.gpsLat !== '' && payload.gpsLat !== null) fd.append('gps_visite_lat', String(payload.gpsLat));
    if (payload.gpsLng !== '' && payload.gpsLng !== null) fd.append('gps_visite_lng', String(payload.gpsLng));
    if (payload.codeUniqueMap) fd.append('code_unique_map', String(payload.codeUniqueMap));
    if (payload.gpsPrecision !== '' && payload.gpsPrecision !== null) fd.append('gps_visite_precision_metres', String(payload.gpsPrecision));
    if (payload.gpsCapturedAt) fd.append('gps_visite_captured_at', payload.gpsCapturedAt);
    if (payload.gpsGarantLat !== '' && payload.gpsGarantLat !== null) fd.append('gps_garant_lat', String(payload.gpsGarantLat));
    if (payload.gpsGarantLng !== '' && payload.gpsGarantLng !== null) fd.append('gps_garant_lng', String(payload.gpsGarantLng));
    if (payload.codeUniqueMapGarant) fd.append('code_unique_map_garant', String(payload.codeUniqueMapGarant));
    if (payload.gpsGarantPrecision !== '' && payload.gpsGarantPrecision !== null) fd.append('gps_garant_precision_metres', String(payload.gpsGarantPrecision));
    if (payload.commentaireEcart) fd.append('commentaire_ecart', payload.commentaireEcart);

    if (payload.checklist && typeof payload.checklist === 'object') {
        Object.entries(payload.checklist).forEach(([key, val]) => {
            if (val) fd.append(`checklist[${key}]`, '1');
        });
    }

    if (Array.isArray(payload.photos)) {
        payload.photos.forEach((photoEntry, idx) => {
            if (photoEntry?.blob) {
                fd.append('photos[]', photoEntry.blob, photoEntry.name || `visite_${idx + 1}.jpg`);
            }
        });
    }

    if (payload.signatureAgent) fd.append('signature_agent', payload.signatureAgent);
    if (payload.signatureClient) fd.append('signature_client', payload.signatureClient);
    if (payload.signatureGarant) fd.append('signature_garant', payload.signatureGarant);

    return fd;
}

async function syncPendingVisits() {
    if (!navigator.onLine) {
        await refreshSyncBanner();
        return { synced: 0, conflicts: 0 };
    }

    let items = [];
    try {
        items = await idbGetAll();
    } catch {
        return { synced: 0, conflicts: 0 };
    }

    let synced = 0;
    let conflicts = 0;

    for (const item of items) {
        if (item.status !== 'queued' || !item.syncUrl) {
            continue;
        }

        try {
            const resp = await fetch(item.syncUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                },
                body: buildFormDataFromPayload(item),
            });

            if (resp.ok) {
                await idbDelete(item.dossierId);
                synced++;
            } else if (resp.status === 409) {
                const body = await resp.json().catch(() => ({}));
                await idbPut({
                    ...item,
                    status: 'conflict',
                    conflictMessage: body.message || 'Conflit de version avec le serveur.',
                });
                conflicts++;
            } else if (resp.status === 422) {
                const body = await resp.json().catch(() => ({}));
                await idbPut({
                    ...item,
                    status: 'validation_error',
                    validationMessage: body.message || 'Données invalides : ajoutez la photo signée puis resoumettez la visite.',
                });
            }
        } catch {
            // Réseau retombé : conserver en file locale
        }
    }

    await refreshSyncBanner();
    return { synced, conflicts };
}

function initVisiteSheet() {
    const sheet = document.querySelector('[data-visite-sheet]');
    if (!sheet) {
        return;
    }

    const dossierId = Number(sheet.dataset.dossierId);
    const syncUrl = sheet.dataset.syncUrl;
    const clientLat = parseFloat(sheet.dataset.clientLat || '');
    const clientLng = parseFloat(sheet.dataset.clientLng || '');
    const maxDistance = Number(sheet.dataset.maxDistance || 150);

    const form = sheet.querySelector('[data-visite-form]');
    if (!form) return;

    const gpsStatus = form.querySelector('[data-gps-status]');
    const gpsBtn = form.querySelector('[data-capture-gps]');
    const latInput = form.querySelector('[data-field="gps_lat"]');
    const lngInput = form.querySelector('[data-field="gps_lng"]');
    const plusCodeInput = form.querySelector('[data-field="code_unique_map"]');
    const precisionInput = form.querySelector('[data-field="gps_precision"]');
    const capturedInput = form.querySelector('[data-field="gps_captured_at"]');
    const garantGpsStatus = form.querySelector('[data-garant-gps-status]');
    const garantGpsBtn = form.querySelector('[data-capture-garant-gps]');
    const garantLatInput = form.querySelector('[data-field="gps_garant_lat"]');
    const garantLngInput = form.querySelector('[data-field="gps_garant_lng"]');
    const garantPlusCodeInput = form.querySelector('[data-field="code_unique_map_garant"]');
    const garantPrecisionInput = form.querySelector('[data-field="gps_garant_precision"]');
    const distanceBadge = form.querySelector('[data-distance-badge]');
    const ecartWrap = form.querySelector('[data-ecart-comment-wrap]');
    const ecartTextarea = form.querySelector('[data-field="commentaire_ecart"]');
    const photosInput = form.querySelector('[data-field="photos"]');
    const noteInput = form.querySelector('[data-field="note"]');
    const checklistInputs = Array.from(form.querySelectorAll('[data-checklist]'));
    const signatureAgentInput = form.querySelector('input[name="signature_agent"]');
    const signatureClientInput = form.querySelector('input[name="signature_client"]');
    const signatureGarantInput = form.querySelector('input[name="signature_garant"]');
    const validationSummary = form.querySelector('[data-validation-summary]');
    const agentMapToggle = form.querySelector('[data-agent-map-toggle]');
    const agentMapWrap = form.querySelector('[data-agent-map-wrap]');
    const agentMapElement = form.querySelector('[data-agent-map]');
    const agentMapStatus = form.querySelector('[data-agent-map-status]');
    let agentMap = null;
    let agentClientMarker = null;
    let agentGarantMarker = null;
    const fieldLabels = {
        avis: 'Avis de visite',
        gps_visite_precision_metres: 'Précision GPS du client',
        gps_garant_precision_metres: 'Précision GPS du garant',
        signature_agent: 'Signature de l’agent de visite',
        signature_client: 'Signature du client',
        signature_garant: 'Signature du garant',
        commentaire_ecart: 'Justification de l’écart GPS',
        sync_token: 'Référence de synchronisation',
        version: 'Version du dossier',
    };

    function showValidationErrors(errors, fallbackMessage = '') {
        if (!validationSummary) {
            window.alert(fallbackMessage || 'La soumission a échoué. Rechargez la fiche et réessayez.');
            return;
        }

        const messages = Object.entries(errors || {}).flatMap(([field, fieldErrors]) => {
            const label = fieldLabels[field] || field;
            const values = Array.isArray(fieldErrors) ? fieldErrors : [fieldErrors];
            const input = Array.from(form.elements).find((element) => (
                element.name === field || element.name === `${field}[]`
            ));

            if (input) {
                input.setAttribute('aria-invalid', 'true');
                input.classList.add('border-destructive', 'ring-1', 'ring-destructive');
            }

            return values
                .filter((message) => typeof message === 'string' && message.trim() !== '')
                .map((message) => `${label} : ${message}`);
        });

        validationSummary.replaceChildren();
        const heading = document.createElement('p');
        heading.className = 'mb-1 font-semibold';
        heading.textContent = messages.length
            ? 'La soumission est bloquée. Corrigez les éléments suivants :'
            : 'La soumission a échoué.';
        validationSummary.appendChild(heading);

        const displayedMessages = messages.length ? messages : [fallbackMessage || 'Aucun détail fourni par le serveur.'];
        const list = document.createElement('ul');
        list.className = 'list-disc space-y-1 pl-5';
        displayedMessages.forEach((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            list.appendChild(item);
        });
        validationSummary.appendChild(list);
        validationSummary.classList.remove('hidden');
        validationSummary.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function clearValidationErrors() {
        if (validationSummary) {
            validationSummary.replaceChildren();
            validationSummary.classList.add('hidden');
        }
        form.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
            field.removeAttribute('aria-invalid');
            field.classList.remove('border-destructive', 'ring-1', 'ring-destructive');
        });
    }

    form.addEventListener('invalid', (event) => {
        event.preventDefault();
        const invalidFields = Array.from(form.querySelectorAll(':invalid'));
        const errors = {};

        invalidFields.forEach((field) => {
            const key = field.name.replace(/\[\]$/, '') || field.id || 'formulaire';
            const label = fieldLabels[key] || field.labels?.[0]?.textContent?.trim() || key;
            let message = 'Veuillez vérifier cette valeur.';
            if (field.validity.valueMissing) message = 'Ce champ est obligatoire.';
            if (field.validity.typeMismatch) message = 'La valeur saisie n’est pas valide.';
            if (field.validity.tooShort) message = 'La valeur saisie est trop courte.';
            if (field.validity.tooLong) message = 'La valeur saisie est trop longue.';
            if (field.validity.rangeUnderflow) message = 'La valeur est trop petite.';
            if (field.validity.rangeOverflow) message = 'La valeur est trop grande.';
            errors[label] = [message];
            field.setAttribute('aria-invalid', 'true');
            field.classList.add('border-destructive', 'ring-1', 'ring-destructive');
        });

        showValidationErrors(errors);
    }, true);

    form.addEventListener('input', clearValidationErrors);
    form.addEventListener('change', clearValidationErrors);

    function updateNoteFromChecklist() {
        if (!noteInput || checklistInputs.length === 0) {
            return;
        }

        const checkedCount = checklistInputs.filter((checkbox) => checkbox.checked).length;
        noteInput.value = String(Math.max(1, checkedCount));
        noteInput.dispatchEvent(new Event('change', { bubbles: true }));
    }

    checklistInputs.forEach((checkbox) => {
        checkbox.addEventListener('change', updateNoteFromChecklist);
    });

    async function openAgentMap() {
        if (!agentMapWrap || !agentMapElement) return;
        agentMapWrap.classList.remove('hidden');
        if (agentMapToggle) agentMapToggle.textContent = 'Masquer la carte';

        try {
            const L = await ensureLeafletLoaded();
            if (!agentMap) {
                const startLat = Number.isFinite(clientLat) ? clientLat : 6.3702928;
                const startLng = Number.isFinite(clientLng) ? clientLng : 2.3912362;
                agentMap = L.map(agentMapElement).setView([startLat, startLng], 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(agentMap);

                if (Number.isFinite(clientLat) && Number.isFinite(clientLng)) {
                    L.circleMarker([clientLat, clientLng], {
                        radius: 7,
                        color: '#2563eb',
                        fillColor: '#3b82f6',
                        fillOpacity: 0.8,
                    }).addTo(agentMap).bindPopup('Domicile déclaré du client');
                }
            }
            setTimeout(() => agentMap?.invalidateSize(), 100);
        } catch {
            if (agentMapStatus) {
                agentMapStatus.textContent = 'Carte indisponible hors ligne. Les coordonnées restent enregistrées automatiquement.';
            }
        }
    }

    function updateAgentMapMarker(type, lat, lng) {
        if (!agentMapElement) return;
        openAgentMap().then(() => {
            if (!window.L || !agentMap) return;
            const markerOptions = type === 'garant'
                ? { color: '#d97706', fillColor: '#f59e0b', label: 'Position du garant capturée' }
                : { color: '#16a34a', fillColor: '#22c55e', label: 'Position du client capturée' };

            const existing = type === 'garant' ? agentGarantMarker : agentClientMarker;
            if (existing) {
                existing.setLatLng([lat, lng]);
            } else {
                const marker = window.L.circleMarker([lat, lng], {
                    radius: 8,
                    color: markerOptions.color,
                    fillColor: markerOptions.fillColor,
                    fillOpacity: 0.9,
                }).addTo(agentMap).bindPopup(markerOptions.label);
                if (type === 'garant') agentGarantMarker = marker;
                else agentClientMarker = marker;
            }

            agentMap.setView([lat, lng], Math.max(agentMap.getZoom(), 15));
            if (agentMapStatus) {
                agentMapStatus.textContent = markerOptions.label;
            }
        });
    }

    if (agentMapToggle && agentMapWrap) {
        agentMapToggle.addEventListener('click', () => {
            if (agentMapWrap.classList.contains('hidden')) {
                openAgentMap();
            } else {
                agentMapWrap.classList.add('hidden');
                agentMapToggle.textContent = 'Afficher la carte';
            }
        });
    }

    function evaluateDistance() {
        const lat = parseFloat(latInput?.value || '');
        const lng = parseFloat(lngInput?.value || '');

        if (!Number.isFinite(lat) || !Number.isFinite(lng) || !Number.isFinite(clientLat) || !Number.isFinite(clientLng)) {
            if (distanceBadge) distanceBadge.classList.add('hidden');
            return;
        }

        const meters = computeHaversine(clientLat, clientLng, lat, lng);
        const exceeded = meters > maxDistance;

        if (distanceBadge) {
            distanceBadge.classList.remove('hidden');
            distanceBadge.className = `rounded-xl border px-3.5 py-2.5 text-xs font-semibold ${
                exceeded
                    ? 'border-destructive/40 bg-destructive/10 text-destructive'
                    : 'border-primary/30 bg-primary-soft/60 text-primary'
            }`;
            distanceBadge.textContent = exceeded
                ? `Attention : écart mesuré de ${meters} m (> ${maxDistance} m). Un commentaire justificatif est obligatoire.`
                : `Écart avec le domicile déclaré : ${meters} m (conforme ≤ ${maxDistance} m).`;
        }

        if (ecartWrap) {
            ecartWrap.classList.toggle('hidden', !exceeded);
        }
        if (ecartTextarea) {
            ecartTextarea.required = exceeded;
        }
    }

    function captureAgentGps() {
        if (!navigator.geolocation) {
            if (gpsStatus) gpsStatus.textContent = 'Géolocalisation indisponible sur cet appareil.';
            return;
        }

        if (gpsStatus) gpsStatus.textContent = 'Acquisition GPS en cours...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                if (latInput) latInput.value = pos.coords.latitude.toFixed(7);
                if (lngInput) lngInput.value = pos.coords.longitude.toFixed(7);
                if (plusCodeInput) plusCodeInput.value = encodePlusCode(pos.coords.latitude, pos.coords.longitude);
                if (precisionInput) precisionInput.value = String(Math.min(50000, Math.max(0, Math.round(pos.coords.accuracy))));
                if (capturedInput) capturedInput.value = new Date(pos.timestamp || Date.now()).toISOString();
                if (gpsStatus) {
                    gpsStatus.textContent = `Position capturée à ${new Date().toLocaleTimeString()} (Code Map généré automatiquement).`;
                }
                updateAgentMapMarker('client', pos.coords.latitude, pos.coords.longitude);
                evaluateDistance();
            },
            () => {
                if (gpsStatus) gpsStatus.textContent = 'GPS non capturé automatiquement — cliquez sur "Ma position" ou saisissez le Code unique Map.';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    }

    function captureGarantGps() {
        if (!navigator.geolocation) {
            if (garantGpsStatus) garantGpsStatus.textContent = 'Géolocalisation indisponible sur cet appareil.';
            return;
        }

        if (garantGpsStatus) garantGpsStatus.textContent = 'Acquisition GPS garant en cours...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                if (garantLatInput) garantLatInput.value = pos.coords.latitude.toFixed(7);
                if (garantLngInput) garantLngInput.value = pos.coords.longitude.toFixed(7);
                if (garantPlusCodeInput) garantPlusCodeInput.value = encodePlusCode(pos.coords.latitude, pos.coords.longitude);
                if (garantPrecisionInput) garantPrecisionInput.value = String(Math.min(50000, Math.max(0, Math.round(pos.coords.accuracy))));
                if (garantGpsStatus) {
                    garantGpsStatus.textContent = `Position garant capturée à ${new Date().toLocaleTimeString()} (Code Map saisi automatiquement).`;
                }
                updateAgentMapMarker('garant', pos.coords.latitude, pos.coords.longitude);
            },
            () => {
                if (garantGpsStatus) garantGpsStatus.textContent = 'GPS non capturé — réessayez « Ma position » ou saisissez le Code unique Map.';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    }

    async function collectPayload(status = 'queued') {
        const checklist = {};
        form.querySelectorAll('[data-checklist]').forEach((cb) => {
            checklist[cb.dataset.checklist] = cb.checked;
        });

        const photos = [];
        if (photosInput?.files?.length) {
            for (const file of Array.from(photosInput.files).slice(0, 5)) {
                photos.push({ name: file.name, type: file.type, blob: file });
            }
        }
        return {
            dossierId,
            syncUrl,
            status,
            syncToken: form.querySelector('[data-field="sync_token"]')?.value || '',
            version: Number(form.querySelector('[data-field="version"]')?.value || 1),
            avis: form.querySelector('[data-field="avis"]')?.value || '',
            note: Number(noteInput?.value || 4),
            gpsLat: latInput?.value || '',
            gpsLng: lngInput?.value || '',
            codeUniqueMap: plusCodeInput?.value || '',
            gpsPrecision: precisionInput?.value || '',
            gpsCapturedAt: capturedInput?.value || '',
            gpsGarantLat: garantLatInput?.value || '',
            gpsGarantLng: garantLngInput?.value || '',
            codeUniqueMapGarant: garantPlusCodeInput?.value || '',
            gpsGarantPrecision: garantPrecisionInput?.value || '',
            commentaireEcart: ecartTextarea?.value || '',
            checklist,
            photos,
            signatureAgent: signatureAgentInput?.value || '',
            signatureClient: signatureClientInput?.value || '',
            signatureGarant: signatureGarantInput?.value || '',
            updatedAt: new Date().toISOString(),
        };
    }

    if (gpsBtn) gpsBtn.addEventListener('click', captureAgentGps);
    if (garantGpsBtn) garantGpsBtn.addEventListener('click', captureGarantGps);
    if (latInput) latInput.addEventListener('change', evaluateDistance);
    if (lngInput) lngInput.addEventListener('change', evaluateDistance);
    if (plusCodeInput) {
        const applyPlusCode = () => {
            const decoded = decodePlusCode(plusCodeInput.value);
            if (!decoded) return;
            if (latInput) latInput.value = decoded.latitude.toFixed(7);
            if (lngInput) lngInput.value = decoded.longitude.toFixed(7);
            if (capturedInput && !capturedInput.value) capturedInput.value = new Date().toISOString();
            if (gpsStatus) gpsStatus.textContent = `Code unique Map reconnu (${plusCodeInput.value.trim().toUpperCase()}).`;
            evaluateDistance();
        };
        plusCodeInput.addEventListener('change', applyPlusCode);
        plusCodeInput.addEventListener('input', () => {
            if (plusCodeInput.value.trim().includes('+') && plusCodeInput.value.trim().length >= 11) {
                applyPlusCode();
            }
        });
    }
    if (garantPlusCodeInput) {
        const applyGarantPlusCode = () => {
            const decoded = decodePlusCode(garantPlusCodeInput.value);
            if (!decoded) return;
            if (garantLatInput) garantLatInput.value = decoded.latitude.toFixed(7);
            if (garantLngInput) garantLngInput.value = decoded.longitude.toFixed(7);
            if (garantGpsStatus) garantGpsStatus.textContent = `Code unique Map garant reconnu (${garantPlusCodeInput.value.trim().toUpperCase()}).`;
        };
        garantPlusCodeInput.addEventListener('change', applyGarantPlusCode);
        garantPlusCodeInput.addEventListener('input', () => {
            if (garantPlusCodeInput.value.trim().includes('+') && garantPlusCodeInput.value.trim().length >= 11) {
                applyGarantPlusCode();
            }
        });
    }

    // Restauration d'un brouillon IndexedDB s'il existe
    idbGetAll().then((items) => {
        const saved = items.find((i) => Number(i.dossierId) === dossierId);
        if (!saved) return;

        if (saved.syncToken && form.querySelector('[data-field="sync_token"]')) {
            form.querySelector('[data-field="sync_token"]').value = saved.syncToken;
        }
        if (saved.avis && form.querySelector('[data-field="avis"]')) {
            form.querySelector('[data-field="avis"]').value = saved.avis;
        }
        if (saved.commentaireEcart && ecartTextarea) ecartTextarea.value = saved.commentaireEcart;
        if (saved.gpsLat && latInput) latInput.value = saved.gpsLat;
        if (saved.gpsLng && lngInput) lngInput.value = saved.gpsLng;
        if (saved.codeUniqueMap && plusCodeInput) plusCodeInput.value = saved.codeUniqueMap;
        if (saved.gpsPrecision && precisionInput) precisionInput.value = saved.gpsPrecision;
        if (saved.gpsCapturedAt && capturedInput) capturedInput.value = saved.gpsCapturedAt;
        if (saved.gpsGarantLat && garantLatInput) garantLatInput.value = saved.gpsGarantLat;
        if (saved.gpsGarantLng && garantLngInput) garantLngInput.value = saved.gpsGarantLng;
        if (saved.codeUniqueMapGarant && garantPlusCodeInput) garantPlusCodeInput.value = saved.codeUniqueMapGarant;
        if (saved.gpsGarantPrecision && garantPrecisionInput) garantPrecisionInput.value = saved.gpsGarantPrecision;

        evaluateDistance();
    }).catch(() => {});

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const payload = await collectPayload('queued');

        const missingSignatures = {};
        if (!payload.signatureAgent) {
            missingSignatures.signature_agent = ['La signature de l’agent de visite est obligatoire.'];
        }
        if (!payload.signatureClient) {
            missingSignatures.signature_client = ['La signature du client est obligatoire.'];
        }
        if (!payload.signatureGarant) {
            missingSignatures.signature_garant = ['La signature du garant est obligatoire.'];
        }
        if (Object.keys(missingSignatures).length > 0) {
            showValidationErrors(missingSignatures);
            return;
        }

        if (!navigator.onLine) {
            await idbPut(payload);
            await refreshSyncBanner();
            window.alert('Vous êtes hors ligne. Votre fiche de visite, le document signé et les photos sont enregistrés sur l\'appareil et seront synchronisés dès le retour du réseau.');
            return;
        }

        let resp;
        try {
            resp = await fetch(syncUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                },
                body: buildFormDataFromPayload(payload),
            });
        } catch {
            await idbPut(payload);
            await refreshSyncBanner();
            window.alert('Connexion instable : fiche sauvegardée en file locale IndexedDB pour synchronisation automatique.');
            return;
        }

        const json = await resp.json().catch(() => null);

        if (resp.ok) {
            await idbDelete(dossierId).catch(() => {});
            window.location.href = `${window.location.origin}/admin/visites/${dossierId}`;
            return;
        }

        if (resp.status === 409) {
            await idbPut({ ...payload, status: 'conflict', conflictMessage: json?.message });
            await refreshSyncBanner();
            showValidationErrors({}, json?.message || 'Le dossier a été modifié ailleurs. Rechargez la fiche avant de réessayer.');
            return;
        }

        if (resp.status === 403) {
            showValidationErrors(
                {},
                json?.message || 'Vous n’êtes pas autorisé à soumettre cette visite. Vérifiez votre permission et l’affectation du dossier.'
            );
            return;
        }

        if (resp.status === 419) {
            showValidationErrors({}, 'Votre session a expiré. Rechargez la page, puis resoumettez la visite.');
            return;
        }

        const validationErrors = json?.errors && typeof json.errors === 'object' ? json.errors : {};
        showValidationErrors(
            validationErrors,
            json?.message || `Le serveur a refusé la soumission (HTTP ${resp.status}). Réessayez ou contactez un administrateur.`
        );
    });
}

document.querySelectorAll('[data-sync-trigger]').forEach((btn) => {
    btn.addEventListener('click', () => {
        syncPendingVisits();
    });
});

window.addEventListener('online', () => {
    syncPendingVisits();
});

window.addEventListener('offline', () => {
    refreshSyncBanner();
});

initVisiteSheet();
refreshSyncBanner();
syncPendingVisits();
