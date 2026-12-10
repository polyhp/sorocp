# Rapport de test de charge k6 (100 utilisateurs simultanés) — SOROC-P

## 1. Objectif et périmètre
Le script [`tests/load/soroc_k6_load.js`](../../tests/load/soroc_k6_load.js) simule une montée en charge progressive jusqu'à **100 utilisateurs virtuels (VU) simultanés** (palier soutenu de 60 s) exerçant en parallèle :
1. **Listes & recherche dynamique** (`GET /admin/dossiers`, `GET /admin/dossiers?search=DOS` avec fragment `X-Live-Fragment: 1`).
2. **Upload sécurisé de documents** (`POST /admin/dossiers/{id}/documents` — inspection MIME `finfo`, scanner binaire/ClamAV, ré-encodage GD/WebP).
3. **Déclenchement d'exports PDF / fusion dossier complet** (`POST /admin/exports`).

### Seuils SLA visés
| Métrique | Seuil cible |
|---|---|
| `http_req_failed` | `< 1 %` |
| `http_req_duration` p95 global | `< 1200 ms` |
| `soroc_list_ms` p95 (listes paginées) | `< 600 ms` |
| `soroc_upload_ms` p95 (upload + WebP) | `< 1800 ms` |
| `soroc_pdf_trigger_ms` p95 (dispatch file Redis) | `< 1500 ms` |

---

## 2. Goulets d'étranglement identifiés et corrections appliquées

Lors de l'audit préparatoire à la mise en production à 100 VU :

1. **Requêtes SLA et files d'attente par statut sans index composites**
   - *Constat* : Les requêtes du tableau de bord (`updated_at <= slaCutoff`), de la file Validation (`soumis_at DESC`), de Retrait (`retrait_at IS NULL`) et des pièces actives (`dossier_id, est_archive, type`) nécessitaient des tris ou filtrages partiels sur `dossiers` et `documents`.
   - *Correction* : Migration [`2026_12_08_100001_add_production_performance_indexes.php`](../../database/migrations/2026_12_08_100001_add_production_performance_indexes.php) ajoutant 8 index composites (`idx_dossiers_statut_updated`, `idx_dossiers_statut_soumis`, `idx_dossiers_statut_valide_retrait`, `idx_dossiers_statut_retrait`, `idx_dossiers_agent_statut`, `idx_documents_dossier_active_type`, `idx_localisations_commune_quartier`, `idx_notifications_unread`).

2. **Génération PDF bloquante sous forte concurrence HTTP**
   - *Constat* : DomPDF et Ghostscript (`PdfMergeService`) consomment ~150–400 ms CPU / 40 Mo RAM par rendu ; exécutés en synchrone dans PHP-FPM à 100 VU, ils saturent les workers HTTP.
   - *Correction* : Bascule des exports (`GenerateFilteredExportJob`), contrats (`GenererContratPdf`) et fusions complètes (`MergeDossierPdfsJob`) sur **Redis + Laravel Horizon** (`config/horizon.php`, jusqu'à 10 processus supervisés par Supervisor dans `deploy/supervisor/soroc-horizon.conf`).

3. **Routes Closure empêchant `php artisan route:cache`**
   - *Constat* : Deux routes Closure dans `routes/web.php` bloquaient la mise en cache des routes en production.
   - *Correction* : Conversion vers `Route::view('/', 'welcome')` et `NotificationStreamController::markAsRead`, permettant le préchauffage complet (`config:cache`, `route:cache`, `view:cache`, `event:cache`).

4. **Buffering Nginx/FastCGI sur le flux SSE temps réel**
   - *Constat* : Avec `fastcgi_buffering on`, Nginx retient les paquets `text/event-stream` de `/admin/notifications/stream` et maintient inutilement des buffers ouverts.
   - *Correction* : Bloc Nginx dédié dans [`deploy/nginx/soroc-p.conf`](../../deploy/nginx/soroc-p.conf) désactivant `fastcgi_buffering`, `proxy_buffering` et `gzip` pour `/admin/notifications/stream`.

5. **Séparation des quotas par utilisateur authentifié**
   - *Constat* : Un rate limiter uniquement par IP pénaliserait 100 agents partageant un NAT d'agence.
   - *Correction* : `AppServiceProvider::configureRateLimiters()` isole chaque utilisateur authentifié par clé `user:{id}` (`180 req/min` global, `90 req/min` recherche, `30 req/min` uploads).

---

## 3. Commande d'exécution & validation sur cible staging
```bash
# 1. Démarrer PHP-FPM + OPcache + Horizon + Nginx + MySQL avec slow query log
php artisan soroc:audit-queries --strict

# 2. Exécuter k6 sur l'environnement staging (100 VU pendant 60s)
BASE_URL="https://staging.soroc-p.bj" \
K6_EMAIL="loadtest@soroc-p.bj" \
K6_PASSWORD="MotDePasseRobuste!2026" \
K6_DOSSIER_ID="1" \
k6 run --summary-export=storage/logs/k6-summary.json tests/load/soroc_k6_load.js
```

> **Note environnement local** : `k6` n'étant pas préinstallé sur ce poste de développement (et `mysql.service` devant être démarré avec privilèges `sudo`), l'exécution réelle du palier 100 VU doit être lancée sur le serveur staging ou CI avec le binaire `k6`.
