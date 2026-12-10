# Procédure de déploiement en production (VPS Ubuntu 24.04 / Laravel Forge) — SOROC-P

## 1. Prérequis serveur
- **OS** : Ubuntu 24.04 LTS
- **Runtime** : PHP 8.3 (`php8.3-fpm`, extensions `pdo_mysql`, `gd`, `zip`, `mbstring`, `xml`, `bcmath`, `fileinfo`, `redis`, `opcache`)
- **Base de données** : MySQL 8.0 (`innodb_buffer_pool_size`, `slow_query_log`)
- **File & Cache** : Redis 7 (`CACHE_STORE=failover`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis`)
- **Outils système** : Nginx, Supervisor, Ghostscript (`/usr/bin/gs`), Node.js 20 LTS, `mysqldump`, optionnellement `clamav-daemon`

## 2. Provisionnement initial (VPS vierge)
1. Copier les configurations système du dépôt :
   - [`deploy/php/opcache.ini`](../deploy/php/opcache.ini) -> `/etc/php/8.3/fpm/conf.d/99-soroc-opcache.ini` et `/etc/php/8.3/cli/conf.d/99-soroc-opcache.ini`
   - [`deploy/mysql/slow-query.cnf`](../deploy/mysql/slow-query.cnf) -> `/etc/mysql/mysql.conf.d/99-soroc-tuning.cnf`
   - [`deploy/nginx/soroc-p.conf`](../deploy/nginx/soroc-p.conf) -> `/etc/nginx/sites-available/soroc-p.conf` (lien symbolique dans `sites-enabled/` + certificat Let's Encrypt `certbot --nginx`)
   - [`deploy/supervisor/soroc-horizon.conf`](../deploy/supervisor/soroc-horizon.conf) -> `/etc/supervisor/conf.d/soroc-horizon.conf`
2. Activer le scheduler Laravel (sauvegardes quotidiennes + snapshots Horizon) dans la crontab de `www-data` :
   ```cron
   * * * * * cd /var/www/soroc-p && php artisan schedule:run >> /dev/null 2>&1
   ```
3. Vérifier les variables critiques `.env` en production :
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://soroc-p.example.com
   SOROC_FORCE_HTTPS=true
   TRUSTED_PROXIES=*
   CACHE_STORE=failover
   QUEUE_CONNECTION=redis
   SESSION_DRIVER=redis
   SOROC_PDF_ASYNC=true
   SOROC_CLAMAV_ENABLED=true
   BACKUP_ARCHIVE_PASSWORD=cle-chiffrement-zip-backup
   BACKUP_ALERT_EMAIL=ops@soroc-p.bj
   ```

## 3. Déploiement Laravel Forge (script de déploiement)
```bash
cd /home/forge/soroc-p.example.com
git pull origin main
$FORGE_COMPOSER install --no-interaction --prefer-dist --optimize-autoloader --no-dev
npm ci && npm run build

if [ -f artisan ]; then
    $FORGE_PHP artisan migrate --force
    $FORGE_PHP artisan optimize:clear
    $FORGE_PHP artisan config:cache
    $FORGE_PHP artisan route:cache
    $FORGE_PHP artisan view:cache
    $FORGE_PHP artisan event:cache
    $FORGE_PHP artisan horizon:terminate
fi
```
En mode Forge, ajouter un Daemon pour `php artisan horizon` et activer le Scheduler Laravel.

## 4. Option Laravel Octane (FrankenPHP / Swoole)
Si la montée en charge dépasse PHP-FPM, activer [`deploy/supervisor/soroc-octane.conf`](../deploy/supervisor/soroc-octane.conf) et faire pointer Nginx `proxy_pass http://127.0.0.1:8080`. Attention à bien redémarrer Octane après chaque déploiement (`php artisan octane:reload`).
