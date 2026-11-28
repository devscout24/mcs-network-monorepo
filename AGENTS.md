# MCS Network Monorepo (`mcs-network-monoripo`)

This file provides context about the MCS Network fullstack monorepo for AI coding assistants.

## Project Overview

**MCS Network** connects motorhome and caravan owners across the UK with certified, insured mobile engineers for habitation checks, gas safety, electrical inspections, damp/water checks, and on-site repairs.

- **Workspace Architecture**: Better Fullstack + Nx (`nx.json`) + Bun Workspaces (`package.json`)
- **Frontend (`apps/web`)**: Next.js 16 (App Router), React 19, TypeScript 5, Tailwind CSS v4, shadcn/ui, React Hook Form, Zod, Playwright & Bun test suite.
- **Backend (`apps/server`)**: PHP 8.3+/8.4+ Laravel 12 REST API & Dual-Theme Super Admin Suite (Blade + Alpine.js), Eloquent ORM, Laravel Sanctum, Stripe two-phase payment holds & webhooks, DomPDF inspection reports, OpenAPI 3.0 / Swagger UI, PHPStan/Larastan, and PHPUnit.
- **Shared Packages (`packages/*`)**:
  - `packages/env`: `@mcs-network-monoripo/env` (`@t3-oss/env-nextjs` + Zod typed environment configuration)
  - `packages/config`: `@mcs-network-monoripo/config` (shared base TypeScript configuration)

## Project Structure

```
mcs-network-monoripo/
├── .agents/skills/            # Domain skills (mcs-backend, mcs-frontend-api, mcs-network)
├── .github/workflows/
│   └── ci-deploy.yml          # Path-filtered CI & automatic CloudPanel VPS deployment
├── apps/
│   ├── server/                # Laravel 12 REST API + Super Admin CMS (https://admin.mcsnetwork.co.uk)
│   └── web/                   # Next.js 16 Customer & Engineer Portal (https://mcsnetwork.co.uk)
├── packages/
│   ├── config/                # Shared TypeScript base configuration
│   └── env/                   # Shared @t3-oss/env-nextjs schema
├── scripts/native/            # Native PHP/Laravel task runners for Nx & root scripts
├── bts.jsonc                  # Better Fullstack Stack Graph configuration
├── nx.json                    # Nx workspace task orchestration & caching
└── package.json               # Bun workspace root & unified developer scripts
```

## Common Commands (from Monorepo Root)

- `bun install` — Install TypeScript/Frontend workspace dependencies
- `bun run setup:server` — Install Composer packages, create `.env` + SQLite DB, generate app key, and run migrations + seeders in `apps/server`
- `bun run dev` — Start Next.js (`http://localhost:3000`) and Laravel (`http://127.0.0.1:8000`) concurrently
- `bun run dev:web` — Start Next.js dev server only
- `bun run dev:server` — Start Laravel API & Admin server only
- `bun run check-types` — Run Nx TypeScript type checks across `packages/env` and `apps/web`
- `bun run lint` — Run ESLint across workspace packages
- `bun run build` — Build production bundles via Nx (`apps/web/.next`)
- `bun run test` — Run frontend unit & component tests (`bun test`)
- `bun run test:e2e` — Run Playwright E2E browser tests (`apps/web/e2e`)
- `bun run test:server` — Run Laravel PHPUnit test suite (`php artisan test`)
- `bun run check:server` — Validate `composer.json` and lint all PHP files in `apps/server`

## Cloud Deployment Architecture

Pushing to `main` (or `master`) on GitHub triggers `.github/workflows/ci-deploy.yml`:
1. **Path-Filtered Detection**: Detects changes in `apps/server/**` and/or `apps/web/**` + `packages/**`.
2. **Backend Deploy (`deploy-backend`)**: Runs PHPUnit on SQLite in-memory, syncs `apps/server/` via `rsync` over SSH to `network-admin@191.215.41.7:/home/network-admin/htdocs/admin.mcsnetwork.co.uk` (preserving production `.env` and `storage/`), and executes `apps/server/.deploy/deploy.sh` (Composer `--no-dev`, migrations, storage symlink, queue restart, `artisan optimize`, OPcache reset).
3. **Frontend Deploy (`deploy-frontend`)**: Runs Nx typecheck, unit tests, and Next.js build, syncs the monorepo web workspace (`package.json`, `bun.lock`, `nx.json`, `packages/`, `apps/web/`) via `rsync` over SSH to `mcsnetwork-frontend@191.215.41.7:/home/mcsnetwork/htdocs/mcsnetwork.co.uk`, and executes `apps/web/.deploy/deploy.sh` (Bun install, Next.js build, PM2 `mcs-network-frontend` restart in `apps/web`, Varnish cache purge, and HTTP 200 + CSS chunk verification).

## Better Fullstack project context

`bts.jsonc` is the authority for the current Stack Graph. Its `stackParts` array owns role selection and `ownerPartId` bindings. Top-level option fields are a compatibility projection and must not become a second mutation path.

### Stack Parts, ownership, and evidence

- `backend.orm:php:eloquent`. It belongs to `backend:php:laravel`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.
- `backend.testing:php:phpunit`. It belongs to `backend:php:laravel`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.
- `backend:php:laravel`. Its generated target is `apps/server`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.
- `continuousIntegration:universal:github-actions`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.
- `frontend.css:typescript:tailwind`. It belongs to `frontend:typescript:next`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.
- `frontend.forms:typescript:react-hook-form`. It belongs to `frontend:typescript:next`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.
- `frontend.ui:typescript:shadcn-ui`. It belongs to `frontend:typescript:next`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.
- `frontend:typescript:next`. Its generated target is `apps/web`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.
- `workspaceRunner:universal:nx`. Evidence is `listed` with `unverified` freshness. Verification maintainer: @Marve10s.

### Installed-version authority

Use `bts.jsonc` for the generator and schema version. Use local package manifests and lockfiles for installed dependency versions. Do not assume that documentation for a newer Better Fullstack release matches this project.

### Compatibility and lifecycle safety

Run `create-better-fullstack context --json` for bounded roles, capabilities, evidence, compatibility issues, and safe next actions. Run `create-better-fullstack doctor --json` before repairing graph drift. Existing-project writes must start with a plan and use the exact review token. Use `create-better-fullstack recipes check --json` before editing recipe-owned paths or managed regions, and use recipe history plus project recovery commands to undo a reviewed operation.

User code outside an explicit Better Fullstack managed region is not generator-owned. Missing or changed managed-region hashes stop recipe planning for manual review.

<!-- <better-fullstack:recipes sha256=e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855> -->

<!-- </better-fullstack:recipes> -->

## PHP service ownership

- Read `apps/server/PHP.md` and `apps/server/README.md`. Composer owns `apps/server`; keep TypeScript dependency changes outside it.
