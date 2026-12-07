# Blush and Bloom

Laravel 13 storefront with Bun frontend bundling, configured for one-click Vercel deployment.

## Local Development

Requirements: PHP 8.3+ (`pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`), Composer, and Bun.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
bun install
bun run vercel-build
php artisan serve
```

Or run `bun run start` to check everything, watch assets, and start Laravel together.

Open `http://localhost:8000`. The admin dashboard is at `/admin` (any username, password from `ADMIN_PASSWORD` in `.env`, defaults to `bloom`).

## Deploying to Vercel

Import this repository directly into Vercel and click **Deploy** — it works out of the box with zero required configuration:

- `vercel.json` configures `vercel-php@0.9.0` (PHP 8.5), builds frontend assets & country flags into `public/`, and routes static files via CDN and all application routes to `api/index.php`.
- `bootstrap/app.php` automatically configures `/tmp` caches/views, cookie sessions, a project-scoped fallback `APP_KEY` if unset, and auto-migrates/seeds the database on cold start.

### Recommended Vercel Environment Variables (Production)

| Variable | Description |
| --- | --- |
| `APP_KEY` | Generate with `php artisan key:generate --show` |
| `ADMIN_PASSWORD` | Password for `/admin` (defaults to `bloom`) |
| `DATABASE_URL` | Optional PostgreSQL URL (Neon, Supabase, Vercel Postgres) for persistent orders/messages across serverless cold starts. When omitted, falls back automatically to ephemeral `/tmp/database.sqlite`. |

## Customization

- **Products**: edit `database/seeders/ProductSeeder.php` and run `php artisan db:seed --class=ProductSeeder`.
- **Store settings**: edit `config/shop.php`.
