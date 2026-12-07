# Deploying

The app needs PHP 8.3+, MySQL 8 (or MariaDB 10.11+), a web server, one queue worker and a once-a-minute cron. No hosted services are required. Pick whichever option fits the server.

## Checklist for any server

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://app.example.com
APP_KEY=            # php artisan key:generate --show
DB_*                # your MySQL database
MAIL_MAILER=smtp    # plus MAIL_HOST / MAIL_PORT / MAIL_USERNAME / MAIL_PASSWORD
MAIL_FROM_ADDRESS=hello@example.com
HEALTH_TOKEN=       # any long random string
```

After deploying, create your admin account: register, then run `php artisan app:make-admin you@example.com`.

## Option A: Docker Compose (any Linux box)

```bash
git clone … app && cd app
cp .env.example .env && nano .env     # set the values above; DB_HOST is overridden to "mysql"
docker compose up -d --build
docker compose exec app php artisan app:make-admin you@example.com
```

This runs nginx on `APP_PORT` (default 8080), PHP-FPM, a queue worker, the scheduler and MySQL, with data in named volumes. Put HTTPS in front with any reverse proxy, e.g. Caddy:

```
app.example.com {
    reverse_proxy localhost:8080
}
```

**Update:** `git pull && docker compose up -d --build`. Migrations run when the app container starts.

**Backups:** nightly dumps land in the `storage` volume under `backups/`. Copy them off the machine, for example with `docker compose cp app:/var/www/html/storage/app/backups ./backups` from a cron job, then rsync or restic.

## Option B: A plain VPS (Ubuntu/Debian, nginx + PHP-FPM)

```bash
sudo apt install nginx mysql-server php8.3-fpm php8.3-{mysql,mbstring,xml,curl,zip,intl,bcmath} composer nodejs npm
cd /var/www && git clone … app && cd app
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate   # then edit .env
php artisan migrate --force
php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache
```

Point nginx's `root` at `/var/www/app/public`. `docker/nginx/default.conf` is a working example: change `fastcgi_pass app:9000` to `unix:/run/php/php8.3-fpm.sock`.

**Cron** (`sudo crontab -u www-data -e`):

```
* * * * * cd /var/www/app && php artisan schedule:run >> /dev/null 2>&1
```

**Queue worker** (`/etc/systemd/system/app-queue.service`):

```ini
[Unit]
Description=App queue worker
After=network.target mysql.service

[Service]
User=www-data
WorkingDirectory=/var/www/app
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always

[Install]
WantedBy=multi-user.target
```

`sudo systemctl enable --now app-queue`. **HTTPS:** `sudo certbot --nginx`.

**Update:**

```bash
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
sudo systemctl restart app-queue php8.3-fpm
```

## Option C: Shared hosting (cPanel and similar)

This works if the host offers PHP 8.3+, MySQL, SSH or a file manager, and cron.

1. Build locally: `composer install --no-dev -o && npm ci && npm run build`.
2. Upload the whole project **outside** `public_html` (e.g. `~/app`).
3. Make `public_html` point at `~/app/public`. Either set the domain's document root to it, or replace `public_html` with a symlink: `ln -s ~/app/public ~/public_html`.
4. Create the MySQL database in the control panel, fill in `.env`, then run `php artisan migrate --force` over SSH.
5. Add one cron entry: `* * * * * cd ~/app && php artisan schedule:run`.
6. If you can't keep a queue worker running, set `QUEUE_CONNECTION=sync` so jobs run in the request, or add a second cron entry: `* * * * * cd ~/app && php artisan queue:work --stop-when-empty --max-time=55`.

## Running a public demo

Use a **separate install and database**, never one with real data. Set `DEMO_MODE=true`, `SAAS_REGISTRATION=false`, then run `php artisan demo:reset` once. The scheduler wipes and reseeds every `DEMO_RESET_MINUTES`. The login page shows one-click persona buttons, and emails go to the log.

## Monitoring

- Point an uptime monitor (Uptime Kuma is self-hosted) at `https://app.example.com/health`. It returns 503 if the database, cache, disk, scheduler or queue is unhealthy.
- `/admin/health`, `/admin/jobs` and `/admin/logs` show the details.
