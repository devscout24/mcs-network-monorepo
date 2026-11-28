# MCS Network — Backend Platform & Super Admin CMS

Enterprise Laravel 12 REST API and Super Admin Dashboard powering the **MCS Network** (UK Mobile Caravan & Motorhome Servicing Network).

![PHP Version](https://img.shields.io/badge/PHP-8.5-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel Version](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Tests](https://img.shields.io/badge/Tests-106%20Passed%20(887%20assertions)-success?style=flat-square)
![Design System](https://img.shields.io/badge/UI-Dual%20Theme%20(Figma%20Light%20%2B%20Obsidian%20Dark)-blue?style=flat-square)

---

## 📖 Overview

The MCS Network backend provides high-performance API services for mobile engineers, customer bookings, automated dispatch, Stripe pre-authorized payment holds, and a full-featured Super Admin Suite.

The platform includes a **No-Code Reusable Repeater Library** and **Frontend Page Content CMS**, empowering non-developer administrators to manage marketing copy, trust badges, FAQs, and platform metrics without touching raw JSON files or deploying code.

---

## 🌟 Key Features

### 1. Dual-Theme Super Admin Suite
- **Light Mode (Figma-Aligned)**:
  - Canvas: `#f6f8f8` (warm off-white).
  - Cards: Crisp pure white `#ffffff` with subtle borders (`#edf1f3`) and micro-shadows.
  - Typography: **Manrope** (`font-sans`) and **JetBrains Mono** (`font-mono`).
  - High-contrast text: `#111113` headings, `#334155` body, `#64748b` captions.
  - Harmonious status badges: Emerald green for Active/Published, soft Blue for Categories, Slate for Drafts.
- **Dark Mode (Obsidian Dark)**:
  - Deep obsidian dark palette (`#0b0f17`, `#0f172a`, `#1e293b`) with neon emerald/cyan accents.
- **Instant Toggle & Persistence**: Seamless `localStorage` theme state with zero flashes of unstyled content.

### 2. Frontend Page Content CMS (`/admin/content`)
- **Visual Page Copy Manager with Cross-Page Global Synchronization**:
  - Live editorial controls for `/` (Homepage), `/about`, `/services`, `/contact`, `/engineer-application`, and `/global` (Header & Footer).
  - Section-by-section breakdown with hero headlines, subheadings, CTA buttons, and badge texts.
  - Auto-synchronization for shared sections (e.g. `why_choose`, `training_cta`) across multiple pages.
  - SEO Meta Title and Meta Description preview and editing.
  - REST API endpoints: `GET /api/content/pages/{slug}` and `GET /api/content/global`.
### 3. News & Editorial Hub (`/admin/news`)
- Rich publication system for industry guides, maintenance tips, and news.
- Categories management (Safety, Company News, Servicing, Tips, Engineers).
- Hero / Featured article toggle.
- Full draft and published state workflows.

### 4. Stripe Two-Phase Payment Pipeline
- Authorized pre-payment hold on booking creation (`capture_method: manual`).
- Automatic capture upon engineer completing job inspection.
- Dynamic platform commission deduction (`platform_fee_percent`, default 15%).
- Cryptographically verified webhook listener (`/api/webhooks/stripe`).

### 5. Operations & Engineer Lifecycle
- **Certified Engineer Dossier**: Live KPIs, booking attribution URLs, bank details, and job ledger.
- **Candidate Onboarding**: Engineer application vetting, certificates review, and instant approval.
- **Inspection Lifecycle**: Multi-step checkpoints, timestamped photos, customer sign-off, and automated reporting.
- **Customer Reviews & Inquiries**: Moderation queue, rating displays, and contact inbox.

---

## 🛠️ Tech Stack

- **Framework**: Laravel 12 (PHP 8.5)
- **Database**: MySQL 9.5 / SQLite (for lightning-fast isolated test suites)
- **Styling**: Tailwind CSS + Vanilla CSS Design Tokens (Dual Mode: Figma Light & Obsidian Dark)
- **Scripting & Interactivity**: Alpine.js
- **Typography**: Manrope, Inter, JetBrains Mono
- **API Spec & Tools**: OpenAPI 3.0 / Swagger UI (`/api/documentation`), Postman Collection & Environment

---

## 📂 Project Structure

```
mcs_backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/               # Web Admin Controllers (Content, News, Bookings, etc.)
│   │   │   └── Api/                 # Public & Protected REST API Endpoints
│   │   └── Middleware/              # Role-based auth & token validation
│   ├── Models/                      # Eloquent models (Page, PageSection, Booking, etc.)
│   └── Services/                    # StripePaymentService, DispatchService, etc.
├── docs/
│   ├── api-spec.json                # Complete OpenAPI 3.0 Specification
│   ├── postman_collection.json      # Comprehensive Postman Test Suite
│   ├── postman_environment.json     # Pre-configured Local/Production Environment
│   └── schema.dbml                  # Database schema in dbdiagram.io format
├── resources/
│   └── views/
│       └── admin/                   # Blade admin views with light/dark dual mode
│           ├── layouts/app.blade.php# Master layout with design tokens & theme toggle
│           ├── content/             # Page Content CMS views
│           ├── news.blade.php       # News & editorial manager
│           └── ...                  # Overview, Bookings, Engineers, Jobs, Settings
├── routes/
│   ├── api.php                      # REST API routing
│   └── web.php                      # Admin portal routing (root & subdomains)
└── tests/
    └── Feature/                     # Automated test suites covering all workflows
```

---

## 🚀 Getting Started

### 1. Requirements
- PHP >= 8.2 (Tested on PHP 8.5)
- Composer
- SQLite or MySQL 8.0+

### 2. Installation
```bash
# Clone the repository and navigate into backend
cd mcs_backend

# Install PHP dependencies
composer install

# Configure environment
cp .env.example .env
php artisan key:generate

# Run database migrations and seeders
php artisan migrate --seed
```

### 3. Running the Server
```bash
php artisan serve --host=127.0.0.1 --port=8000
```

The application will be accessible at:
- **Admin Dashboard**: `http://127.0.0.1:8000/admin`
- **Swagger Documentation**: `http://127.0.0.1:8000/api/documentation`
- **REST API Base**: `http://127.0.0.1:8000/api`

Default Admin Credentials:
- **Email**: `superadmin@mcsnetwork.co.uk`
- **Password**: `password123`

---

## 🧪 Testing

The platform includes comprehensive test suites covering authentication, payment flows, CMS APIs, repeater library logic, and admin web view rendering.

```bash
# Run all tests
php artisan test
```

**Status**:
```
Tests:    106 passed (887 assertions)
Duration: ~3.8s
```

---

## 📑 API & Developer Tools

- **OpenAPI / Swagger Spec**: Available in `docs/api-spec.json` and interactive at `/api/documentation`.
- **Postman Collection**: Import `docs/postman_collection.json` into Postman.
- **Postman Environment**: Import `docs/postman_environment.json` for ready-to-use variables (`base_url`, `admin_token`, `engineer_token`, etc.).
- **DBML Database Diagram**: Import `docs/schema.dbml` into [dbdiagram.io](https://dbdiagram.io) to visualize entity relationships.

---

## 🎨 Design System Guide

The Admin Dashboard enforces a strict dual-theme design system:
1. **Light Mode Palette**:
   - `Canvas`: `#f6f8f8`
   - `Surfaces`: `#ffffff` (borders: `#edf1f3`, `#e2e8f0`)
   - `Primary`: `#16a34a` (Emerald-600)
   - `Text Primary`: `#111113`
   - `Text Secondary`: `#334155`
   - `Text Muted`: `#64748b`
   - `Pills`: Soft blue (`bg-blue-50 text-blue-700`), soft emerald (`bg-emerald-50 text-emerald-700`), soft slate (`bg-slate-100 text-slate-600`).
2. **Typography**: Google Font **Manrope** for primary interface elements, **JetBrains Mono** for technical IDs and keys.
3. **No Dark Blobs**: All tables, preview cards, and metadata boxes utilize dual-theme classes (`bg-slate-50 dark:bg-obsidian-900/60`, etc.) ensuring crisp contrast on white backgrounds.
