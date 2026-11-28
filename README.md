# MCS Network — Fullstack Monorepo

Unified **Better Fullstack + Nx + Bun** monorepo powering **MCS Network** — connecting motorhome and caravan owners across the UK with certified, insured mobile engineers.

- **Customer & Engineer Web App (`apps/web`)**: [https://mcsnetwork.co.uk](https://mcsnetwork.co.uk) — Next.js 16, React 19, TypeScript 5, Tailwind CSS v4, shadcn/ui, React Hook Form, Zod.
- **REST API & Super Admin CMS (`apps/server`)**: [https://admin.mcsnetwork.co.uk](https://admin.mcsnetwork.co.uk) — Laravel 12, Eloquent ORM, Sanctum, Stripe Two-Phase Payments, DomPDF Inspection Reports, Dual-Theme Blade Admin Suite, OpenAPI 3.0 / Swagger UI, PHPUnit.

---

## 📂 Monorepo Architecture

```text
mcs-network-monoripo/
├── .agents/skills/              # AI domain skills (mcs-backend, mcs-frontend-api, mcs-network)
├── .github/workflows/
│   └── ci-deploy.yml            # Unified CI & automatic CloudPanel VPS deployment
├── apps/
│   ├── server/                  # Laravel 12 Backend API + Super Admin CMS
│   │   ├── .deploy/deploy.sh    # Production VPS deploy script (admin.mcsnetwork.co.uk)
│   │   ├── app/                 # Controllers, Models, Services, Mailables, Middleware
│   │   ├── database/            # Migrations, Factories & Seeders
│   │   ├── docs/                # OpenAPI 3.0 spec, Postman collection & DBML schema
│   │   ├── resources/views/     # Dual-theme Super Admin Blade UI, PDF reports & Emails
│   │   ├── routes/              # api.php & web.php (including admin subdomain routing)
│   │   └── tests/               # PHPUnit Feature & Unit test suites
│   └── web/                     # Next.js 16 Customer & Engineer Portal
│       ├── .deploy/deploy.sh    # Production VPS PM2 deploy script (mcsnetwork.co.uk)
│       ├── e2e/                 # Playwright end-to-end browser tests
│       ├── public/              # Brand SVGs, icons & static assets
│       ├── src/                 # App Router pages, components, hooks, API client & schemas
│       └── tests/               # Bun unit & component test suites
├── packages/
│   ├── config/                  # @mcs-network-monoripo/config — shared TS config
│   └── env/                     # @mcs-network-monoripo/env — typed @t3-oss/env-nextjs schema
├── scripts/native/              # PHP/Laravel task runners integrated with Nx & root scripts
├── bts.jsonc                    # Better Fullstack Stack Graph manifest
├── nx.json                      # Nx task runner & build cache config
└── package.json                 # Bun workspaces root
```

---

## 🚀 Quick Start (Local Development)

### Prerequisites
- **Bun** `>= 1.3.14`
- **PHP** `>= 8.3` & **Composer** `>= 2.x`

### 1. Install Dependencies & Setup Database
```bash
cd mcs-network-monoripo

# Install JS/TS workspace packages
bun install

# Install PHP dependencies, generate APP_KEY, and migrate + seed SQLite database
bun run setup:server
```

### 2. Run Fullstack Development Servers
```bash
bun run dev
```
- **Next.js Web App**: `http://localhost:3000`
- **Laravel REST API**: `http://127.0.0.1:8000/api`
- **Super Admin Dashboard**: `http://127.0.0.1:8000/admin` (`superadmin@mcsnetwork.co.uk` / `password123`)
- **Swagger API Docs**: `http://127.0.0.1:8000/docs`

---

## 🛠️ Workspace Scripts

| Command | Description |
| --- | --- |
| `bun run dev` | Run `apps/web` (`:3000`) and `apps/server` (`:8000`) concurrently |
| `bun run dev:web` | Start Next.js frontend dev server (`nx run web:dev`) |
| `bun run dev:server` | Start Laravel backend server (`127.0.0.1:8000`) |
| `bun run build` | Build production bundles across the Nx workspace |
| `bun run check-types` | Run TypeScript `tsc --noEmit` across `packages/env` and `apps/web` |
| `bun run lint` | Run ESLint across workspace projects |
| `bun run test` | Run frontend unit & component tests (`bun test`) |
| `bun run test:e2e` | Run Playwright E2E tests (`apps/web/e2e`) |
| `bun run check:server` | Validate `composer.json` & run `php -l` across `apps/server` |
| `bun run test:server` | Run Laravel PHPUnit test suite (`php artisan test`) |

---

## ☁️ Automatic GitHub Cloud Deployment

Pushing to `main` (or `master`) on GitHub runs [`.github/workflows/ci-deploy.yml`](.github/workflows/ci-deploy.yml) with smart path-based change detection (`dorny/paths-filter`):

1. **Backend (`apps/server/**` changed)**
   - Runs PHP 8.4 syntax lint & full PHPUnit test suite (in-memory SQLite).
   - Syncs `apps/server/` via `rsync` over SSH to `network-admin@191.215.41.7:/home/network-admin/htdocs/admin.mcsnetwork.co.uk/` (preserving production `.env` and `storage/`).
   - Runs `apps/server/.deploy/deploy.sh` (Composer `--no-dev`, `artisan migrate --force`, `storage:link`, `queue:restart`, `artisan optimize`, OPcache reset).

2. **Frontend (`apps/web/**` or `packages/**` changed)**
   - Runs Bun install, Nx TypeScript checks, unit tests, and Next.js production build.
   - Syncs the workspace frontend files (`package.json`, `bun.lock`, `nx.json`, `packages/`, `apps/web/`) via `rsync` over SSH to `mcsnetwork-frontend@191.215.41.7:/home/mcsnetwork/htdocs/mcsnetwork.co.uk/`.
   - Runs `apps/web/.deploy/deploy.sh` (Bun install, Next.js build in `apps/web`, PM2 `mcs-network-frontend` restart on port `3000`, Varnish cache purge, and HTTP 200 + CSS chunk verification).

### Required GitHub Repository Secrets

Configure these in **GitHub → Settings → Secrets and variables → Actions**:

| Secret | Description |
| --- | --- |
| `SSH_PRIVATE_KEY` | Shared SSH private key if the same key accesses both VPS users (used as fallback) |
| `BACKEND_SSH_PRIVATE_KEY` | *(Optional)* Dedicated SSH private key for `network-admin@191.215.41.7` (overrides `SSH_PRIVATE_KEY`) |
| `FRONTEND_SSH_PRIVATE_KEY` | *(Optional)* Dedicated SSH private key for `mcsnetwork-frontend@191.215.41.7` (overrides `SSH_PRIVATE_KEY`) |
| `SSH_KNOWN_HOSTS` | *(Optional)* Known hosts entry for `191.215.41.7` (auto-scanned via `ssh-keyscan` if omitted) |
| `NEXT_PUBLIC_API_URL` | Production backend API URL (defaults to `https://admin.mcsnetwork.co.uk/api`) |
