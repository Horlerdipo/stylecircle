# Style Circle

Virtual try-on with social validation. A shopper tries on garments, packages the
result as a **Style Group**, and friends vote and comment before the purchase.

HackTheFashion 2026 — Try-On Commerce. Stack: Laravel 12 + Inertia/React,
Laravel Reverb, Horizon, PostgreSQL, Redis, Clothsy AI.

The full architectural specification is in
`Style Circle — Architectural Specification.md`. The versioned REST API under
`/api/v1` is the product; Inertia pages are a first-party client of the same
Actions.

## Requirements

- Docker with Compose v2
- PHP 8.4 with `pdo_pgsql`, `redis`, `gd`
- Node 22

## Local setup

```bash
cp .env.example .env
composer install
npm install
docker compose up -d          # app, reverb, horizon, scheduler, postgres, redis
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
npm run dev                   # Vite on :5173, proxied through the app
```

Open <http://localhost:8000>. Reverb listens on `:8080`, PostgreSQL on `:5432`,
Redis on `:6390`.

Run the test suite and quality gates (PHPStan is at level 9 with Larastan):

```bash
docker compose exec app composer test        # Pest
docker compose exec app composer phpstan     # PHPStan level 9
docker compose exec app composer lint        # Pint, check only
docker compose exec app composer ide-helper  # regenerate model docblocks
```

Laravel Boost is installed (`composer require laravel/boost --dev`); run
`php artisan boost:update` after pulling to refresh its guidelines and skills.

Or run PHP on the host instead of in containers, once `.env` points at the
published ports (`REDIS_PORT=6390`): `composer dev` starts the web server,
Reverb, Horizon, logs and Vite together.

## Clothsy

Clothsy is the only rate-limited dependency: 12 try-on starts per minute per
account, one credit per finished try-on, and the hackathon allocation is 100
renders. Everything treats it as a queued, cached, priority-ordered service.

- `CLOTHSY_MOCK=1` (default) routes every call to a local fake, so development
  and tests cost nothing. Keep it on unless you are deliberately spending a
  credit.
- `CLOTHSY_KEY` is server-side only and never reaches the browser.
- Results are copied into our own storage within 24 hours; Clothsy result URLs
  expire.

## Layout

Business logic lives in `app/Actions` — one class per use case, shared by the API
and Inertia controllers. The convention and enforcement rules are documented in
[`docs/actions.md`](docs/actions.md).

```
app/Actions/            # business logic shared by web and API
app/Http/Controllers/   # Api/V1 controllers and Web (Inertia) controllers
app/Http/Resources/     # response shapes shared by both clients
app/Models/  Enums/  Policies/  Events/  Jobs/
app/Services/Clothsy/   # ClothsyClient and the mock
resources/js/Pages/     # Board, Join, CreateGroup, Photos ...
tests/Feature/Api/      # primary test suite
```

## Object storage

Local disks are the default. To mirror production S3/MinIO:

```bash
docker compose --profile storage up -d
```

then set `FILESYSTEM_PRIVATE_DISK=s3`, `FILESYSTEM_PUBLIC_DISK=s3_public`,
`AWS_ENDPOINT=http://127.0.0.1:9000` and `AWS_USE_PATH_STYLE_ENDPOINT=true`.
