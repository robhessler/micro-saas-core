# Micro SaaS Core

A reusable, self-hosted Laravel foundation for three kinds of apps:

- **Subscription SaaS apps**: accounts, teams, plans and billing.
- **Internal company apps**: company login, roles, audit log, with billing switched off.
- **Functional SaaS demos**: seeded sample data, one-click demo logins and scheduled resets.

It uses PHP and MySQL only, needs no hosted services, and deploys anywhere: Docker, a VPS, or shared LAMP hosting.

## Stack

| Concern | Choice |
| --- | --- |
| Language / framework | PHP 8.3+, Laravel 13 |
| Database | MySQL 8 (MariaDB works). Queue, cache and sessions also use MySQL. |
| Auth | Laravel Fortify: login, registration, email verification, password reset, 2FA |
| UI | Blade + Tailwind CSS, Livewire/Alpine for interactivity, assets built and served locally |
| Email | Any SMTP server |
| Deploy | Docker Compose (nginx, PHP-FPM, queue worker, scheduler, MySQL) or any PHP host |

## Run locally

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# point DB_* in .env at a MySQL database, then:
php artisan migrate
php artisan serve
```

Emails are written to `storage/logs/laravel.log` while `MAIL_MAILER=log`.

## Run with Docker

```bash
cp .env.example .env      # set APP_KEY (php artisan key:generate --show), APP_URL and DB_* passwords
docker compose up -d --build
```

The app is served on `http://localhost:${APP_PORT:-8080}`. Migrations run automatically when the `app` container starts. The `queue` and `scheduler` containers run background jobs and scheduled tasks.

## Billing

Plans, subscriptions and invoices live in this app's database. How money is collected is a pluggable **gateway**:

- `manual` (default) needs no outside service. Each period it issues an invoice and emails it. The customer pays by bank transfer, and you mark it paid with `php artisan billing:mark-paid INV-2026-000001 --reference=...` (an admin screen comes in a later PR). Unpaid invoices move the subscription to *past due*, then to *suspended* after `BILLING_GRACE_DAYS`.
- Card processors: implement `App\Billing\Contracts\PaymentGateway`, register the class in `config/billing.php`, and set `BILLING_GATEWAY`. Webhooks arrive at `POST /billing/webhook/{gateway}`.

Plans and their limits are defined in `config/billing.php`. In code:

```php
$organization->subscribed();          // any paid plan (always true when billing is off)
$organization->subscribed('business');
$organization->planLimit('members');  // null = unlimited
Route::middleware('subscribed')->...  // or 'subscribed:business'
```

`php artisan billing:renew` runs hourly from the scheduler.

## Admin and operations

- `php artisan app:make-admin you@example.com` grants access to `/admin`: users, organizations, invoices (mark paid / void), feature flags, failed jobs, the global audit log, application logs and health checks. Admins can **sign in as** a user to see what they see. Both directions are audited.
- **Feature flags:** `Feature::active('key')` or `@feature('key') … @endfeature`. Turn a flag on for everyone or for specific organizations in `/admin/features`.
- **Health:** `GET /health` returns 200 or 503 for uptime monitors. It checks the database, cache, disk, scheduler heartbeat and queue backlog. Add `?token=HEALTH_TOKEN` for per-check detail.
- **Backups:** `php artisan app:backup` writes a gzipped `mysqldump` to `storage/app/backups` and prunes files older than `BACKUP_KEEP_DAYS`. It runs nightly at 02:30. Copy that folder off the server (rsync, restic, etc.).
- **Scheduler:** run `php artisan schedule:run` every minute from cron (Docker's `scheduler` container does this for you), plus one `php artisan queue:work` process.

## Tests

```bash
php artisan test          # SQLite in memory by default
DB_CONNECTION=mysql DB_DATABASE=testing php artisan test   # against MySQL
vendor/bin/pint           # code style
```

## Demo mode

Set `DEMO_MODE=true` on a **separate** install to get one-click persona logins, a banner, sample data (`DemoSeeder`) and a wipe every `DEMO_RESET_MINUTES`. Password, email and 2FA changes are blocked, and email goes to the log. `php artisan demo:reset` refuses to run unless demo mode is on.

## Docs

- [Starting a new app from this foundation](docs/new-app.md): SaaS, internal and demo profiles.
- [Deploying](docs/deploy.md): Docker Compose, a plain VPS, or shared hosting.
