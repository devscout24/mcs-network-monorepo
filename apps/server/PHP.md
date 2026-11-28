# MCS Network — Laravel 12 Backend (`apps/server`)

Enterprise Laravel 12 REST API & Dual-Theme Super Admin CMS powering **MCS Network** (`https://admin.mcsnetwork.co.uk`).

Composer owns PHP dependencies and scripts inside `apps/server`. Keep TypeScript workspace dependency changes outside this directory.

## Setup & Commands

From `apps/server`:

```sh
composer install --no-interaction
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed --force
php artisan serve --host=127.0.0.1 --port=8000
```

Or from the monorepo root (`mcs-network-monoripo`):

```sh
bun run setup:server
bun run dev:server
bun run check:server
bun run test:server
```

## Key Endpoints

- **Health Check**: `GET http://127.0.0.1:8000/api/health`
- **Super Admin Portal**: `http://127.0.0.1:8000/admin`
- **OpenAPI / Swagger UI**: `http://127.0.0.1:8000/docs` (and `/api/documentation`)
- **REST API Base**: `http://127.0.0.1:8000/api`
