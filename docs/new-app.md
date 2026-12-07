# Starting a new app from Micro SaaS Core

Each new product is a **copy** of this repository that you then customize. Keep this repo as the upstream so fixes can flow into your apps.

## 1. Copy the foundation

```bash
git clone https://github.com/robhessler/micro-saas-core.git my-app
cd my-app
git remote rename origin core          # keep core as an upstream
git remote add origin git@github.com:you/my-app.git
git push -u origin main
```

To pull later improvements from the core: `git fetch core && git merge core/main`.

## 2. Pick a profile

Set these in `.env`. Everything else is the same code.

| Setting | Subscription SaaS | Internal company app | Public demo |
| --- | --- | --- | --- |
| `BILLING_ENABLED` | `true` | `false` | `true` (to show billing) |
| `SAAS_REGISTRATION` | `true` | `false` (invite only) | `false` |
| `SAAS_PERSONAL_ORGANIZATIONS` | `true` | `false` | `false` |
| `DEMO_MODE` | `false` | `false` | `true` |

For an **internal app**: seed the company organization and its first admin once (for example in a small seeder or with `php artisan tinker`), then invite staff from **Team → Invite someone**.

For a **demo**: edit `database/seeders/DemoSeeder.php` so the sample data matches the product, and adjust the personas in `config/demo.php`.

## 3. Customize

- **Name and branding:** `APP_NAME`, `resources/views/welcome.blade.php` (landing page) and the colours in the Blade views (Tailwind classes).
- **Plans:** `config/billing.php`. Prices are in cents. Add limits (e.g. `'projects' => 5`) and check them with `$organization->planLimit('projects')`.
- **Permissions:** add strings to `App\Enums\Role::permissions()` and check them with `$user->can('projects.delete', $organization)`.
- **Your product:** add models with an `organization_id` column, and always scope queries to `auth()->user()->currentOrganization`. Put routes inside the existing `['auth', 'verified', 'organization']` group. Add `'subscribed'` for paid-only features.
- **Audit important actions:** `Audit::log('project.deleted', $project)`.
- **Gate unfinished features:** `Feature::active('new-editor')`.

## 4. Build features the Laravel way

```bash
php artisan make:model Project -mf      # model, migration, factory
php artisan make:controller ProjectController
php artisan make:test ProjectTest
```
