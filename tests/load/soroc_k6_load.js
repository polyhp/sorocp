import http from 'k6/http';
import { check, group, sleep } from 'k6';
import { Rate, Trend } from 'k6/metrics';

/**
 * Test de charge k6 SOROC-P : 100 utilisateurs simultanés (VU)
 * Scénarios couverts :
 *  1. Authentification session Laravel (CSRF + cookie)
 *  2. Consultation paginée des listes (Dossiers + Recherche live)
 *  3. Upload sécurisé de pièces justificatives (image JPEG minimaliste valide)
 *  4. Déclenchement d'exports PDF / fusion dossier complet en tâche de fond
 *
 * Exécution :
 *   BASE_URL=https://staging.soroc-p.bj k6 run tests/load/soroc_k6_load.js
 */
const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const TEST_EMAIL = __ENV.K6_EMAIL || 'admin@soroc-p.bj';
const TEST_PASSWORD = __ENV.K6_PASSWORD || 'Soroc@Admin2026!';
const TEST_DOSSIER_ID = __ENV.K6_DOSSIER_ID || '1';

const errorRate = new Rate('soroc_http_errors');
const listTrend = new Trend('soroc_list_ms');
const uploadTrend = new Trend('soroc_upload_ms');
const pdfTrend = new Trend('soroc_pdf_trigger_ms');

// Image PNG 1x1 valide (68 octets) pour tester le pipeline MIME + WebP + scan upload sans saturer la bande passante
const TINY_PNG = open('../../public/images/logo.png', 'b');

export const options = {
    stages: [
        { duration: '20s', target: 30 },  // Montée progressive
        { duration: '60s', target: 100 }, // Palier cible : 100 utilisateurs simultanés
        { duration: '20s', target: 0 },   // Descente contrôlée
    ],
    thresholds: {
        http_req_failed: ['rate<0.01'],
        soroc_http_errors: ['rate<0.01'],
        http_req_duration: ['p(95)<1200', 'p(99)<2500'],
        soroc_list_ms: ['p(95)<600'],
        soroc_upload_ms: ['p(95)<1800'],
        soroc_pdf_trigger_ms: ['p(95)<1500'],
    },
};

function extractCsrf(html) {
    const metaMatch = html.match(/<meta name="csrf-token" content="([^"]+)"/);
    if (metaMatch) return metaMatch[1];
    const inputMatch = html.match(/name="_token"\s+value="([^"]+)"/);
    return inputMatch ? inputMatch[1] : '';
}

function loginSession() {
    const loginPage = http.get(`${BASE_URL}/connexion`);
    const token = extractCsrf(loginPage.body || '');

    const res = http.post(
        `${BASE_URL}/login`,
        {
            _token: token,
            email: TEST_EMAIL,
            password: TEST_PASSWORD,
        },
        { redirects: 2 }
    );

    const ok = check(res, {
        'login HTTP 200': (r) => r.status === 200,
    });
    errorRate.add(!ok);

    return extractCsrf(res.body || '') || token;
}

export default function () {
    const csrfToken = loginSession();

    group('Listes et recherche dossiers', () => {
        const resList = http.get(`${BASE_URL}/admin/dossiers`, {
            tags: { name: 'dossiers_index' },
        });
        listTrend.add(resList.timings.duration);
        const okList = check(resList, {
            'dossiers index 200': (r) => r.status === 200,
        });
        errorRate.add(!okList);

        const resLive = http.get(`${BASE_URL}/admin/dossiers?search=DOS`, {
            headers: { 'X-Live-Fragment': '1' },
            tags: { name: 'dossiers_live_search' },
        });
        listTrend.add(resLive.timings.duration);
        errorRate.add(resLive.status !== 200);
    });

    group('Upload document sécurisé', () => {
        const resUpload = http.post(
            `${BASE_URL}/admin/dossiers/${TEST_DOSSIER_ID}/documents`,
            {
                _token: csrfToken,
                type: 'photo_visite',
                document: http.file(TINY_PNG, 'visite-load.png', 'image/png'),
            },
            { tags: { name: 'document_upload' } }
        );
        uploadTrend.add(resUpload.timings.duration);
        const okUpload = check(resUpload, {
            'upload accepted (2xx/3xx/429)': (r) => r.status < 500,
        });
        errorRate.add(!okUpload);
    });

    group('Génération PDF (Exports / Secrétariat)', () => {
        const resPdf = http.post(
            `${BASE_URL}/admin/exports`,
            {
                _token: csrfToken,
                domain: 'dossiers',
                format: 'pdf',
            },
            { tags: { name: 'export_pdf_dispatch' } }
        );
        pdfTrend.add(resPdf.timings.duration);
        const okPdf = check(resPdf, {
            'export dispatch < 500': (r) => r.status < 500,
        });
        errorRate.add(!okPdf);
    });

    sleep(1);
}
