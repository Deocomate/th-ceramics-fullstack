# Deployment Guide

## Prerequisites

- PHP 8.2+ with extensions: BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML, GD (for image processing)
- MariaDB 10.3+ or MySQL 8.0+
- Composer 2.x
- Web server: Nginx or Apache

## Demo deployment on CyberPanel / LiteSpeed

For the demo, use the deployment root and SSH identity recorded in the private deployment report. The server runs branch `main`; its public storage link targets `storage/app/public`, and media also exists in `public/assets`. Preserve the server `.env`, `APP_KEY`, `.user.ini`, media and storage link when pulling code.

Keep full SQL, media, environment and code backups in a private directory outside the deployment root. Download SQL/media backups and compare SHA-256 before local replacement. Credentials belong in the existing server environment or a private temporary MySQL options file, never shell arguments or Git.

### Deploy from a developer machine

Push `main`, then run from the repository root on Windows:

```powershell
.\scripts\deploy.ps1 -DryRun   # list the commits and steps, change nothing
.\scripts\deploy.ps1           # run the tests, then deploy
```

[`scripts/deploy.ps1`](../scripts/deploy.ps1) refuses to run unless the local checkout equals `origin/main` with no uncommitted changes (`-SkipTests` skips the local test run). It connects over SSH and runs [`scripts/deploy.sh`](../scripts/deploy.sh) from the commit being deployed. That script backs up the database to `../backups/deploys/` beside the deployment root (the last ten are kept), runs `composer install` only when `composer.lock` changed, enters maintenance only for dependency or migration changes, migrates, rebuilds caches and requests `/up`. It stops before touching anything when tracked files were edited on the server.

One-time setup, taking the account from the private deployment report:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-deploy-key.ps1 -User <site-account>
```

[`scripts/setup-deploy-key.ps1`](../scripts/setup-deploy-key.ps1) creates the key `~/.ssh/th_demo_deploy`, installs its public half on the server (the password is asked this one time) and writes the `th-demo` alias to `~/.ssh/config`. The key has no passphrase, so anyone who can read that file can log in as the site account; remove its line from the server's `~/.ssh/authorized_keys` if the machine is lost.

The script does not back up media and does not run one-time data commands; do those by hand when a release needs them.

### Rollback

A failed deploy without new migrations restores the previous revision by itself. With new migrations the site stays in maintenance and the script prints the previous revision and the database backup. On the server: `git reset --hard <previous>`, `composer install --no-dev --optimize-autoloader --no-interaction`, import that backup with the `mysql` client using a private options file, run `php artisan optimize:clear`, then `config:cache`, `route:cache`, `view:cache` and `php artisan up`.

The legacy catalog conversion is a one-time step and the demo database was converted on 2026-10-07, so routine deployments skip `scripts/migrate-legacy-catalog.php`. Its `--verify` mode compares the canonical tables with the frozen legacy tables and reports a mismatch for every product edited in admin after the conversion; that output is expected and is not a deployment failure. Only a database that still has an empty `products` table needs the conversion: rehearse it on a restored copy with the [catalog runbook](product-refactor-runbook.md), then run `--apply --backup=/absolute/private/path/final-database.sql.gz` followed by `--verify` right after `migrate`.

Original catalog PDFs are private: they live on the `local` disk under `storage/app/private/catalog/files` and readers only receive page images from `storage/app/public/catalog/pages`. On a database that still has catalog files on the public disk, run `php artisan media:privatize --dry-run`, then `php artisan media:privatize` right after `migrate` (`--reverse` moves them back). Every catalog then needs page images before its reader works again: open Admin › Catalog and press "Tạo ảnh trang" on each card, keeping the tab open until it reloads. Until then the reader returns 404 and the content archive export fails on the missing file. After the deploy, confirm that `/storage/catalog/files/<name>.pdf` answers 403 or 404.

Self-hosted product videos (`.mp4`, `.webm`) are private as well: the same `media:privatize` run moves every such file from the public disk to `storage/app/private` under an unchanged path, including files no product references. Pages play them through `/media/video/{path}`, a relative signed URL that expires after `CONTENT_PROTECTION_VIDEO_URL_TTL_MINUTES` (default 240) and refuses direct navigation, cross-site requests and a Referer from another host. PHP streams the file, so watch worker load when several visitors play video at once. After the deploy, confirm that an old `/storage/.../videos/<name>.mp4` URL answers 403 or 404, that a product video plays and seeks, and that pasting its `/media/video/...` URL into a new tab answers 403.

The demo has no Supervisor. The deployment account's crontab runs `php artisan queue:work database --stop-when-empty` and `php artisan schedule:run` every minute from the deployment root, logging to `storage/logs/queue-cron.log` and `storage/logs/scheduler-cron.log`. Both entries must `cd` into the deployment root; a wrong path fails silently and leaves mail queued, so after a deploy check that `queue-cron.log` is being written and the `jobs` table drains.

Do not run seeders on the demo database. Check `/up`, public catalog pages, representative image URLs and the deployed revision. Before deploying a release that renames or moves queued classes, let the worker drain the `jobs` table and clear `failed_jobs`; legacy class aliases no longer exist, so payloads serialized under an old class name cannot be restored. For rollback, retain the prior revision, matching dependencies and verified full dump; follow the catalog runbook instead of migration rollback.

## Content protection

The protection layers ship switched off where they can misfire: the two client switches (copy deterrence and DevTools detection, on the admin page Hệ thống › Cài đặt website, `/admin/cai-dat`) default to off, while the server layers (private files, hotlink rules, headers) are always on. Deploy the code first, turn on deterrence next, and turn on DevTools detection only after Search Console's live URL test renders the home page and a product page normally and the client has approved the wording of the warning page.

### Rewrite rules

`.htaccess` and `public/.htaccess` carry the same block between `# BEGIN content-protection` and `# END content-protection` (`HtaccessProtectionBlockTest` keeps them identical). It refuses site-copy User-Agents such as HTTrack, wget and curl everywhere except `/up` and localhost, and refuses image, video and PDF requests that come from another site unless the Referer is a listed search engine or social network. To allow another source, add it to the allowlist in both files.

OpenLiteSpeed picked up a changed `.htaccess` within one to three minutes on the demo without a restart. Restart LiteSpeed from CyberPanel or as root when the rules must apply at once, or wait five minutes before verifying. Because curl is refused, health probes and scripts that call the site must send a browser User-Agent or use `/up`.

The sample Nginx configuration below does not read `.htaccess`, so these rules need a hand translation there. Its static-asset `location` also answers a missing image with 404 directly, so the old JPG/PNG URL of a converted image never reaches the middleware that redirects it to the WebP file; add `try_files $uri /index.php?$query_string;` to that block if old image URLs must keep working.

### One-time media commands

Run these after `migrate` on a database that predates the protection work, inside the maintenance window and after a fresh SQL and media backup.

| Command | Purpose |
|---|---|
| `php artisan media:convert-webp --dry-run` | Lists the images over 1 MB or over their preset dimensions and the tables that will be scanned. Writes nothing. |
| `php artisan media:convert-webp --force` | Converts them to WebP, rewrites every database reference in one transaction and moves the originals to `storage/app/private/media-originals/<run>/`. Add `--include-seeders` when product media points into `seeders/` (it does on the demo). Prints the run id. |
| `php artisan media:convert-webp --verify=<run>` | Must report a clean result before the site reopens: no old path left in the database, every converted file present, no new dangling reference. |
| `php artisan media:convert-webp --restore=<run> --force` | Puts the originals and the database references back. |
| `php artisan media:privatize --dry-run`, then without the flag | Moves catalog PDFs and `.mp4`/`.webm` files to the private disk. `--reverse` moves them back. |

Static images under `public/assets/images` were converted in the repository; the `rewrite_static_asset_image_references` data migration points stored references at them during `migrate`. Do not use `media:optimize` for this: it renames files without updating the database. Record the run id of each conversion in the rollout log; it is the only handle for a restore.

### Verification script

`scripts/verify-content-protection.php` sends real requests and prints one PASS, FAIL or SKIP line per check; it exits with 1 when a check fails. It needs PHP with the curl extension, sends only read requests and uses no credentials. Run it from a machine other than the server (the rules exempt localhost):

```bash
php scripts/verify-content-protection.php https://<domain> \
  --detail-url=https://<domain>/san-pham/<category>/<id> \
  --video-page=https://<domain>/san-pham/<category>/<id-with-video> \
  --old-image-url=https://<domain>/assets/images/home-hero-01.png \
  --old-pdf-path=https://<domain>/storage/catalog/files/<name>.pdf \
  --old-video-path=https://<domain>/storage/<dir>/videos/<name>.mp4 \
  --guard=off
```

Each option also accepts a path, but Git Bash on Windows rewrites an argument that starts with `/` into a Windows path, so pass full URLs there. A check whose option is missing is reported as SKIP, not as a pass. `--guard=off` expects no protection script on the home page and `--guard=on` expects it; use `off` before the switches are on and `on` after both are on. Against `php artisan serve` the checks marked `*` fail, because that server does not read `.htaccess`.

### Rollback by layer

| Problem | Way back |
|---|---|
| DevTools detection misfires | Turn the switch off on Hệ thống › Cài đặt website in admin; it applies on the next page load. |
| Deterrence annoys visitors | Turn the other switch off. |
| Hotlink rule blocks a legitimate source | Add the source to the allowlist in both `.htaccess` files, or remove the `content-protection` block; restart LiteSpeed or wait for the reload. |
| Broken images or references after the WebP conversion | `php artisan media:convert-webp --restore=<run> --force` for images in `storage`. For static images: `php artisan migrate:rollback --step=1` while the data migration is the latest one, then redeploy the revision from before the conversion. |
| Flipbook or video fails | `php artisan media:privatize --reverse`, then redeploy the previous revision. The added columns and tables can stay. |
| Page breaks because of a minified asset | Redeploy the revision from before the asset build. |

## Environment Configuration

### 1. Clone and Install

```bash
git clone <repository-url> /var/www/th-ceramics
cd /var/www/th-ceramics
composer install --no-dev --optimize-autoloader
```

### 2. Environment File

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Configure .env for Production

```env
APP_NAME="Thanh Hải Ceramics"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://th-ceramics.com

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=th_ceramics_fullstack
DB_USERNAME=th_ceramics_user
DB_PASSWORD=<strong-password>

SESSION_DRIVER=database
SESSION_LIFETIME=120

CACHE_STORE=database

QUEUE_CONNECTION=database

# Google OAuth (required for client Google login)
GOOGLE_CLIENT_ID=your-google-client-id
GOOGLE_CLIENT_SECRET=your-google-client-secret
GOOGLE_REDIRECT_URI="${APP_URL}/tai-khoan/google/callback"

# Mail (production: use SES, SendGrid, or SMTP -- NOT Mailtrap)
MAIL_MAILER=smtp
MAIL_HOST=email-smtp.region.amazonaws.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@th-ceramics.com
MAIL_FROM_NAME="${APP_NAME}"
```

To stay out of spam folders, send from a mailbox on the site's own domain (not a free or unrelated Gmail account) and publish that domain's SPF, DKIM and DMARC records for the server that sends. The header logo travels inside each message, so mail does not depend on the site's image hotlink rules.

### 4. Database Setup

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE th_ceramics_fullstack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Create user
mysql -u root -p -e "CREATE USER 'th_ceramics_user'@'localhost' IDENTIFIED BY '<strong-password>';"
mysql -u root -p -e "GRANT ALL PRIVILEGES ON th_ceramics_fullstack.* TO 'th_ceramics_user'@'localhost';"
mysql -u root -p -e "FLUSH PRIVILEGES;"

# Run migrations and seeders
php artisan migrate --force
php artisan db:seed --force
```

### 5. Storage & Cache

```bash
# Create storage symlink (public/uploads -> storage/app/public)
php artisan storage:link

# Cache configuration and routes
php artisan config:cache
php artisan route:cache
php artisan view:cache

# The initial migrations already create jobs and failed_jobs.
```

Frontend assets are served from `public/assets/` and CDN endpoints. Hand-written JS and CSS are kept in `resources/js` and `resources/css` and reach the server only as the committed minified builds, so deployment itself runs no build step and needs no Node.js. Run `composer run build:assets` on a dev machine before committing a JS or CSS change; `BuiltAssetsFreshnessTest` fails when the committed builds are stale. After a deploy, confirm that `/assets/js/app.js` answers 404. For an existing database, back it up before running migrations or seeders.

## Web Server Configuration

### Nginx

```nginx
server {
    listen 80;
    server_name th-ceramics.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name th-ceramics.com;

    root /var/www/th-ceramics/public;
    index index.php;

    ssl_certificate     /etc/ssl/certs/th-ceramics.crt;
    ssl_certificate_key /etc/ssl/private/th-ceramics.key;

    # Force HTTPS
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";

    # Configure maximum upload size (Laravel validation limit: 200MB)
    client_max_body_size 220M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param APP_ENV production;

        # Increase read timeout for large catalog uploads
        fastcgi_read_timeout 300s;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Cache static assets
    location ~* \.(css|js|jpg|jpeg|png|gif|ico|svg|webp)$ {
        expires 30d;
        add_header Cache-Control "public, no-transform";
    }
}
```

### PHP-FPM / php.ini Settings

For large catalog file uploads (which can reach up to 200MB), the following PHP configuration changes are required in `php.ini` (e.g. `/etc/php/8.2/fpm/php.ini`):

```ini
# Increase upload limits to support files up to 220MB (accounting for headers/metadata)
upload_max_filesize = 220M
post_max_size = 220M

# Increase timeout durations to prevent uploads on slow connections from terminating
max_execution_time = 300
max_input_time = 300
```

Remember to restart the PHP-FPM service after saving changes:
```bash
sudo systemctl restart php8.2-fpm
```

### Apache

```apache
<VirtualHost *:80>
    ServerName th-ceramics.com
    Redirect permanent / https://th-ceramics.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName th-ceramics.com
    DocumentRoot /var/www/th-ceramics/public

    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/th-ceramics.crt
    SSLCertificateKeyFile /etc/ssl/private/th-ceramics.key

    <Directory /var/www/th-ceramics>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## Queue Worker

The application uses `database` queue driver. Run a persistent queue worker (required for order emails, contact form, and consultation request notifications):

```bash
# Using Supervisor (/etc/supervisor/conf.d/th-ceramics-worker.conf)
[program:th-ceramics-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/th-ceramics/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/th-ceramics/storage/logs/queue-worker.log
```

## Task Scheduler

Run Laravel's scheduled tasks by adding the following Cron entry:

```bash
* * * * * cd /var/www/th-ceramics && php artisan schedule:run >> /dev/null 2>&1
```

This is required even if no tasks are currently scheduled — it ensures future scheduled tasks execute without additional server configuration.

## Maintenance

```bash
# Enable maintenance mode
php artisan down --refresh=30 --retry=60

# Disable maintenance mode
php artisan up

# View logs
tail -f storage/logs/laravel.log

# Seed additional data (if needed)
php artisan db:seed --class=ProductTypeSeeder --force
```

## File Permissions

```bash
sudo chown -R www-data:www-data /var/www/th-ceramics
sudo chmod -R 755 /var/www/th-ceramics
sudo chmod -R 775 /var/www/th-ceramics/storage
sudo chmod -R 775 /var/www/th-ceramics/bootstrap/cache
```

## Health Check

The application has a health check route at `/up` (configured in `bootstrap/app.php`). Monitor this endpoint for uptime checks.

## Backup Strategy

```bash
# 1. Database backup (schedule via cron)
mysqldump -u th_ceramics_user -p th_ceramics_fullstack > /backups/th-ceramics-$(date +%Y%m%d).sql

# 2. Storage files backup
rsync -av /var/www/th-ceramics/storage/app/public/ /backups/storage/

# 3. Environment file backup (keep a secure copy)
cp /var/www/th-ceramics/.env /backups/.env.production

# Recommended: rotate backups older than 30 days
find /backups -name "*.sql" -mtime +30 -delete
```

## Authentication Deployment

See `docs/authentication-setup.md` for:
- Google OAuth production redirect URI configuration
- Mail driver setup for password reset emails
- Queue worker requirement (ShouldQueue notifications)
- Full deployment checklist

## Troubleshooting

| Issue | Solution |
|-------|----------|
| White screen after deploy | Check storage/logs/laravel.log; run `php artisan config:clear` |
| Image uploads not showing | Ensure `php artisan storage:link` was run; check symlink |
| 403 on admin routes | Verify user role in database; check RoleMiddleware configuration |
| Database connection errors | Verify DB credentials in .env; ensure MariaDB is running |
| Queue jobs not processing | Confirm queue worker is running; check supervisor logs |
| E-commerce toggle not reflecting on site | Run `php artisan cache:clear` if using a non-database cache store; `TrangChu` save auto-busts `site_ecommerce_enabled` when using the default cache driver |
