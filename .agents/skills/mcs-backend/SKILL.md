---
name: mcs-backend
description: >-
  Use this skill whenever working on, modifying, debugging, testing, or querying
  the MCS Network Laravel backend (mcs_backend), including API endpoints, CMS page content,
  database seeders, migrations, admin dashboard views, Postman collections, and Swagger/OpenAPI specs.
---

# MCS Network Backend Skill

This skill provides the architecture, development guidelines, runbooks, and frontend contract specifications for the **MCS Network Laravel Backend** (`mcs_backend`).

---

## 1. Quick Reference & Commands

> [!CAUTION]
> **Deployment & Git Governance Rule**: NEVER auto-deploy to production/live VPS or merge branches into `main` without the user's explicit command. The user has explicitly stated: *"don't again and again deploy without my permission"*. Keep all development, testing, and debugging strictly on feature branches or local workspace until instructed.

> [!IMPORTANT]
> **Connected Services Integrity & Cross-System Safeguard Protocol**:  
> Whenever modifying, adding, refactoring, or removing any feature, UI element, database column, or API endpoint:
> 1. **Trace All Connected Services Before Modifying**: Identify every dependent component across the full stack: Laravel Blade admin views, Next.js customer website, Next.js engineer portal, Sanctum API contracts, Database migrations/seeders, Mailables/notifications, and Stripe webhooks.
> 2. **Never Break Downstream Consumers**: Modifying or removing an element on one side must never cause broken links, 404s, 500 errors, or failed builds on the other. Always update both ends in tandem or preserve backwards compatibility.
> 3. **Verify Both Ends End-to-End**: Run PHPUnit test suite (`php artisan test`) in `mcs_backend` AND TypeScript compile/typecheck (`tsc --noEmit` / `bun run build`) in `shieldsy777_wptech_champ_frontend` before completing any task.
> 4. **No Dangling Endpoints or Broken Links**: Never point to raw API endpoints when user-facing interfaces or deep links exist, and never leave dead buttons or non-functional links.

Always run commands within the backend root:
```bash
cd /Users/softvence/Documents/react/shiedsy777_full_stack/mcs_backend
```

| Task | Command |
| :--- | :--- |
| **Run All Tests** | `php artisan test` (299 passing tests, 2,152 assertions, 0 failures) |
| **Run Specific Test** | `php artisan test --filter=AdminSettingsSmtpStripeTest` |
| **Run Migrations & Seed** | `php artisan migrate:fresh --seed` |
| **Seed Inspection Forms** | `php artisan db:seed --class=InspectionFormSeeder` |
| **Sync Postman & Swagger** | `php scripts/sync_specs_and_postman.php` |
| **Route List** | `php artisan route:list` |
| **Clear Cache** | `php artisan optimize:clear && php artisan optimize` |
| **Check Revalidation Logs**| `tail -f storage/logs/laravel.log \| grep -i revalidation` |

---

## 2. Codebase Architecture

```text
mcs_backend/
├── app/
│   ├── Http/Controllers/
│   │   ├── Api/Public/                         # Public API endpoints
│   │   │   ├── PageContentController.php       # /api/content/pages, /api/content/global
│   │   │   ├── ArticleController.php           # /api/news, /api/news/{slug}
│   │   │   ├── ContactController.php           # /api/contact
│   │   │   ├── EngineerApplicationController.php # /api/engineers/apply
│   │   │   ├── EngineerPublicController.php    # /api/engineers/{slug} (public booking link profile)
│   │   │   ├── NewsletterController.php        # /api/newsletter/subscribe|unsubscribe
│   │   │   ├── ReviewController.php            # /api/reviews, /api/reviews/submit
│   │   │   └── ServiceController.php           # /api/services (6 fixed services)
│   │   ├── Api/Booking/                        # Guest booking & availability
│   │   │   ├── BookingController.php           # POST /api/bookings (Stripe hosted checkout)
│   │   │   └── BookingAvailabilityController.php # POST /api/booking/check-availability
│   │   ├── Api/Engineer/                       # Authenticated engineer endpoints
│   │   │   ├── EngineerJobController.php       # Jobs lifecycle (accept/decline/start/complete)
│   │   │   ├── EngineerInspectionController.php # Full inspection form CRUD & submit
│   │   │   ├── EngineerDashboardController.php # Dashboard overview & KPIs
│   │   │   ├── EngineerEarningsController.php  # Earnings ledger & payout requests
│   │   │   ├── EngineerProfileController.php   # Profile, avatar, booking link
│   │   │   └── EngineerScheduleController.php  # 7-day schedule management
│   │   ├── Api/Auth/                           # Authentication controllers
│   │   │   ├── EngineerAuthController.php      # Engineer login/logout/password flows
│   │   │   └── AdminAuthController.php         # Admin login/logout
│   │   ├── Api/Admin/                          # Super admin REST API (15 controllers)
│   │   │   ├── AdminBookingController.php      # Bookings CRUD, assign, cancel, refund
│   │   │   ├── AdminEngineerController.php     # Engineer directory & status management
│   │   │   ├── AdminJobController.php          # Job oversight & inspection viewer
│   │   │   ├── AdminApplicationController.php  # Partner application approve/reject
│   │   │   ├── AdminServiceController.php      # 6 fixed services (no create/delete)
│   │   │   ├── AdminPayoutController.php       # Payout queue approve/reject
│   │   │   ├── AdminArticleController.php      # News CMS articles
│   │   │   ├── AdminCategoryController.php     # Article categories
│   │   │   ├── AdminPageContentController.php  # CMS page content REST API
│   │   │   ├── AdminInquiryController.php      # Contact form submissions
│   │   │   ├── AdminReviewController.php       # Review moderation
│   │   │   ├── AdminOverviewController.php     # Dashboard KPI metrics
│   │   │   ├── AdminSettingController.php      # Platform settings
│   │   │   └── AdminContentCollectionController.php # Repeater collections
│   │   └── Api/Webhooks/
│   │       └── StripeWebhookController.php     # Stripe webhook handler
│   │   └── Web/Admin/                          # Blade web admin controllers (13 controllers)
│   │       ├── AdminOverviewWebController.php
│   │       ├── AdminBookingWebController.php
│   │       ├── AdminEngineerWebController.php
│   │       ├── AdminJobWebController.php       # Jobs list + detail + inspection viewer
│   │       ├── AdminApplicationWebController.php
│   │       ├── AdminServiceWebController.php
│   │       ├── AdminPayoutWebController.php
│   │       ├── AdminPageContentWebController.php
│   │       ├── AdminNewsWebController.php
│   │       ├── AdminReviewWebController.php
│   │       ├── AdminInquiryWebController.php
│   │       ├── AdminSettingsWebController.php
│   │       └── AdminAuthWebController.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── DynamicSettingsServiceProvider.php  # Runtime config hydration for mail & stripe with .env fallback
│   ├── Models/                                 # 38 Eloquent Models
│   │   ├── User.php, Engineer.php, EngineerApplication.php, EngineerSchedule.php
│   │   ├── Booking.php, BookingItem.php, Vehicle.php
│   │   ├── Service.php
│   │   ├── Job.php, JobChecklistResponse.php, JobPhoto.php, JobSignature.php
│   │   ├── InspectionForm.php, InspectionSection.php, InspectionItem.php
│   │   ├── JobInspection.php, JobDampReading.php, JobDampIcon.php
│   │   ├── RepairQuote.php, RepairQuoteItem.php, RepairAppointment.php, RepairProof.php
│   │   ├── Payment.php, PaymentMethod.php, Earning.php, PayoutRequest.php, StripeEvent.php
│   │   ├── Review.php
│   │   ├── Page.php, PageSection.php, ContentCollection.php, ContentCollectionItem.php
│   │   ├── Article.php, ArticleCategory.php
│   │   ├── ContactMessage.php, Subscriber.php, NewsletterCampaign.php
│   │   └── SiteSetting.php                     # Encrypted credentials & platform settings
│   ├── Mail/                                   # 22 Transactional Blade Mailables
│   │   ├── BookingConfirmedMail.php, BookingCancelledMail.php
│   │   ├── EngineerJobAssignedMail.php, JobCompletedMail.php
│   │   ├── EngineerWelcomeMail.php, EngineerApplicationReceivedMail.php
│   │   ├── EngineerApplicationRejectedMail.php
│   │   ├── PayoutProcessedMail.php, PaymentFailedMail.php, PaymentRefundedMail.php
│   │   ├── RepairQuoteReadyMail.php, RepairQuoteChangedMail.php, RepairQuoteDeclinedMail.php
│   │   ├── RepairPaymentReceivedMail.php, McsOrderPartsMail.php, RepairQuotePaidMail.php
│   │   ├── RepairBookedMail.php, RepairCompleteMail.php, AdminTestEmailMail.php
│   │   └── NewsletterWelcomeMail.php, NewsletterBroadcastMail.php
│   ├── Services/                               # Domain Services
│   │   ├── StripePaymentService.php            # Stripe hold/capture/cancel/refund & connection test ping
│   │   ├── RepairQuoteService.php              # End-to-end repair quote lifecycle & sign-off
│   │   ├── EngineerMatchingService.php         # Postcode-to-engineer dispatch matching
│   │   ├── AvailabilityService.php             # Schedule & slot availability
│   │   ├── InspectionFormResolver.php          # Vehicle-type → form resolution & initialisation
│   │   ├── InspectionPdfService.php            # PDF generation for completed inspections
│   │   ├── JobCompletionService.php            # Orchestrates completion: capture, earnings, review token
│   │   ├── PageContentResolver.php             # CMS section transformation & camelCase aliasing
│   │   ├── FrontendRevalidationService.php     # On-demand Next.js ISR cache purge via internal FRONTEND_URL & secret
│   │   └── CacheService.php                    # Application-level cache helpers
│   └── Console/Commands/                       # CLI Commands & Automated Schedulers
├── database/
│   ├── migrations/                             # 45 MySQL Database Migrations
│   └── seeders/
│       ├── DatabaseSeeder.php                  # Master seeder
│       ├── PageContentSeeder.php               # CMS page content matching frontend constants
│       ├── ServiceSeeder.php                   # 6 fixed system services
│       ├── InspectionFormSeeder.php            # Motorhome (43 items) & Caravan (57 items) forms
│       ├── UserAndEngineerSeeder.php           # Admin + test engineer accounts
│       ├── SampleBookingSeeder.php             # Demo booking/job/payment data
│       ├── ArticleSeeder.php                   # News articles & categories
│       ├── ContentCollectionSeeder.php         # Repeater collections
│       └── SiteSettingSeeder.php               # Platform configuration defaults
├── public/
│   └── images/                                 # Seeded assets & news-placeholder.svg
├── resources/views/admin/                      # 23 Blade admin views
│   ├── layouts/app.blade.php                   # Admin shell with sidebar & dark mode
│   ├── overview.blade.php                      # KPI dashboard
│   ├── bookings.blade.php, booking-detail.blade.php
│   ├── engineers.blade.php, engineer-detail.blade.php
│   ├── jobs.blade.php, job-detail.blade.php, jobs/inspection.blade.php
│   ├── applications.blade.php, application-detail.blade.php
│   ├── services.blade.php
│   ├── payouts.blade.php
│   ├── content/index.blade.php, content/edit.blade.php
│   ├── news.blade.php, news-create.blade.php, news-edit.blade.php # News CMS with fallback image handling
│   ├── reviews.blade.php
│   ├── inquiries.blade.php
│   ├── subscribers.blade.php
│   ├── settings.blade.php
│   └── auth/login.blade.php
├── docs/
│   ├── api-spec.json                           # OpenAPI 3.0 specification
│   ├── postman_collection.json                 # Postman collection
│   └── postman_environment.json                # Local & production environment variables
├── tests/Feature/                              # 265 PHPUnit tests (1,870 assertions)
└── scripts/
    └── sync_specs_and_postman.php              # Automated sync script for Swagger & Postman
```

---

## 3. Frontend Contract Alignment Rules

> [!IMPORTANT]
> The frontend application is located at `shieldsy777_wptech_champ_frontend/` (Next.js 16).
> Align backend responses to match the TypeScript interfaces defined in `shieldsy777_wptech_champ_frontend/src/interface/*.ts`.

The public API endpoints must return payloads that 100% satisfy the TypeScript interfaces defined in `shieldsy777_wptech_champ_frontend/src/interface/*.ts`:

### A. Universal Section Aliases
All sections in `/api/content/pages/{slug}` must include these camelCase aliases alongside their snake_case columns:
- `highlightText` (from `highlight_text`)
- `tag` & `tagline` (from `subtitle`)
- `buttonText` (from `button_text`)
- `buttonHref` (from `button_url`)
- `secondaryButtonText` (from `secondary_button_text`)
- `secondaryButtonHref` (from `secondary_button_url`)
- `backgroundImage` (from `background_image`)
- `mobileBackgroundImage` (from `mobile_background_image`)
- `imageSrc` (from `background_image`)

### B. Section-Specific Contracts

| Section Key | Target Interface | Required Output Keys | Notes |
| :--- | :--- | :--- | :--- |
| `hero` (Home) | `HeroContent` | `primaryCta: { label, href }`, `secondaryCta: { label, href }`, `highlightText`, `tagline`, `backgroundImage`, `mobileBackgroundImage` | Full-bleed dual-viewport hero |
| `features_strip` | `FeatureStripItem[]` | `features: [{ id, title, description, iconSrc, iconAlt }]` | 4 trust cards below hero |
| `services` (Home) | `HomepageServiceCardData[]` | `services: [{ id, title, description, imageSrc, href, ctaText }]`, `tag` | Home preview cards |
| `why_choose` | `WhyChooseContent` | `benefits: string[]`, `tag`, `buttonText`, `buttonHref`, `imageSrc` | Shared section synchronized across pages |
| `training_cta` | `EngineerCtaContent` | `highlight`, `buttonText`, `buttonHref`, `imageSrc` | Shared section synchronized across pages |
| `story` (About) | `StoryContent` | `paragraphs: string[]`, `imageSrc`, `imageAlt` | Story narrative & team photo |
| `stats` (About) | `StatItem[]` | `stats: [{ id, value, label }]` | 4 metric counter cards |
| `values` (About) | `BrandValueItem[]` | `values: [{ id, title, description }]` | 3 core company values |
| `hero` (Services) | `ServicesHeaderContent` | `tag`, `title`, `description` | Services Hub banner (dynamic catalog is loaded via `/api/services`) |
| `contact_details`| `ContactPanelItem[]` | `panelItems: [{ id, label, value, href, iconSrc, iconName }]` | `iconName`: `'phone'`\|`'mail'`\|`'map-pin'`\|`'clock'` |
| `checklist` (App)| `EngineerPanelConfig` | `checklist: string[]` | Left-side application checklist bullets |
| `application_form`| `EngineerApplicationFormConfig`| `fields: EngineerFormField[]`, `submitButtonText` | Right-side dynamic application fields |
| `hero` (Training)| `TrainingHeroContent` | `tag`, `title`, `description`, `buttonText`, `buttonHref`, `imageSrc` | Training hero & van photo |
| `benefits` (Training)| `TrainingBenefitItem[]` | `benefits: [{ id, title, description, iconSrc, iconAlt }]`, `title` | 3 training benefit highlights |
| `steps` (Training) | `TrainingStepItem[]` | `steps: [{ stepNumber: int, title, description }]`, `title` | 3 numbered progression steps |
| `bottom_cta` (Training)| `TrainingBottomCtaContent` | `title`, `buttonText`, `buttonHref` | Bottom green CTA banner |

### C. Legal & Dynamic Pages Contract
When serving dynamic pages or `/terms-and-services`, `/privacy-policy`:
- Payload `page` must implement `LegalDocument`:
  - `title`: Page name
  - `tag`: `'LEGAL'`
  - `subtitle`: Page meta description
  - `lastUpdated`: Formatted date string (e.g., `'October 03, 2026'`)
  - `bodyHtml`: Document content string (HTML or markdown)

### D. Global Footer Contract (`/api/content/global`)
Returns:
- `header: { logo_url, alt_text }`
- `footer: { footer_logo, short_description, description, copyright_text, copyright, services, servicesLinks, quickLinks, contact, contactInfo, dynamic_pages, legalLinks }`
- Each item in `services` must contain both `href` and `url`.
- `contactInfo` must contain `{ title, phone, email, coverage, address }`:
  - `phone`: `'0330 127 6009'` (or `'0330127 6009'`)
  - `email`: `'support@mcsnetwork.co.uk'`
  - `coverage`: `'Nationwide UK Mobile Network'`
  - `address`: `'Rogart Street Campus, 4 Rogart Street, Glasgow, G40 2AA'`

---

## 4. Admin Dashboard Guidelines

1. **Streamlined Section Editors (`edit.blade.php`)**:
   - The admin editor does **NOT** dump generic 10-field blocks onto every section. Each section only renders the specific fields consumed by the frontend.
   - The redundant **"Enable Section"** toggle has been removed (all CMS sections are always active).
   - Dedicated Alpine.js managers exist for:
     - `why_choose` (Checklist manager)
     - `features_strip` (4-card trust manager)
     - `story` (ImageAlt & paragraphs)
     - `stats` (Metric counters: `value`, `label`)
     - `values` (Brand principles)
     - `contact_details` (Contact panel rows)
     - `checklist` (Bullet list manager)
     - `application_form` (Dynamic applicant form fields)
     - `benefits` & `steps` (Training page onboarding highlights & numbered steps)
     - `global` (Footer contact details & services link list)
2. **Services Hub & Service Catalog Routing**:
   - The legacy Repeater Library has been removed.
   - On the CMS Pages Index (`/admin/content`), the **Services Hub** card routes directly to `/admin/services` to manage the live service catalog.
   - In `/admin/services`, the service catalog is primary. Unused inputs (`is_featured`, `button_text`) have been removed from Create/Edit modals. `button_text` defaults automatically to `'Book Now'` in the controller. The `is_active` toggle utilizes `<input type="hidden" name="is_active" value="0">` alongside the checkbox and `$request->boolean('is_active')` in `AdminServiceWebController` so unchecking immediately deactivates the service (`is_active = false`). Inactive services are filtered out of public `/api/services`, `/services` grid, and homepage carousel. The "Featured" badge on service catalog cards has also been removed.
   - ⚠️ **The catalogue is being locked to 6 fixed services** (`is_system = true`): Motorhome
     Habitation Check, Caravan Servicing, Gas Safety Checks, Electrical Checks, Water & Damp
     Checks, Repairs. `AdminServiceController::store()` and `destroy()` are removed, and `update()`
     on a system row accepts **copy, price, duration, image and `is_active` only** — name and slug
     changes are rejected with 422. Do **not** re-add service creation or deletion in the API, the
     routes or the Blade UI. See
     [INSPECTION_BUILD_SPEC.md](../../../INSPECTION_BUILD_SPEC.md) §5.12 and phase 1.
3. **Controller Field Preservation (`AdminPageContentWebController`)**:
   - `update()` uses `array_key_exists` rather than blindly overwriting omitted keys, so fields not present in tailored section forms are never wiped to `null`.
   - Preserves automatic cross-page sibling synchronization for shared sections (`why_choose` and `training_cta` across `home`, `about`, `services`).
4. **Media Uploads**:
   - Handled via `uploadSectionImage(event, targetInputId)` which posts to `route('admin.content.upload')`.
   - Always provide a text input with an adjacent upload button.
5. **14 Admin Dashboard Options Removal Audit**:
   - **Overview Dashboard (`overview.blade.php`)**: Removed hardcoded fake trend percentages (`+18.2%`, `+12.4%`) on KPI cards. Removed the fake 7-day trend ApexCharts chart and CDN library; restructured Urgent Operator Queue into a clean 3-column responsive layout.
   - **Header Layout (`app.blade.php`)**: Removed duplicate header theme toggle (sidebar footer toggle is the sole switcher). Removed fake "UK Server Node • Online" status badge.
   - **Settings (`settings.blade.php`)**: Removed developer-facing Sub-Subdomain Ingress Status card. Removed redundant Settlement Currency field (defaults securely to GBP in controller).
   - **Services Catalog (`services.blade.php`)**: Removed CTA Button Text field and orphaned `is_featured` hidden inputs from Create & Edit modals; removed "Featured" badge from service cards.
   - **News CMS (`news-create.blade.php`, `news-edit.blade.php`)**: Removed Author Name field (defaults to `'MCS Network Team'` in controller) and removed external Featured Image URL field (file upload only).
   - **Subscribers (`subscribers.blade.php`)**: Removed redundant static "Channel" table column.
   - **Reviews Moderation (`reviews.blade.php`)**: Updated misleading "Requires review or flagged" label on hidden reviews count to "Hidden from public view".
   - **Page Content CMS (`edit.blade.php`, `index.blade.php`)**: Removed redundant "Publish this page on public API (`is_active`)" checkboxes (all pages are securely published active by default).
6. **Light Mode Card & Elevation Design System (`app.blade.php`)**:
   - In light mode (`html:not(.dark)`), all cards use `.glass-panel` with pure white background (`background-color: #ffffff !important`), crisp border (`border: 1px solid #e2e8f0 !important`), and subtle elevation shadow (`box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.08), 0 1px 2px -1px rgba(15, 23, 42, 0.05) !important`) against the `#f6f8f8` page canvas.
   - Interactive hover elevates the shadow (`box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.09) !important`) and illuminates the border with emerald highlight (`border-color: #10b981 !important`).
   - Nested panels and sub-items inside cards (`.glass-panel .glass-panel`, `.bg-white/[0.02]`, checklist task rows) render on soft slate (`#f8fafc !important`) with `#e2e8f0` borders and `#f1f5f9` hover states.
    - Secondary borders (`.border-white/5`, `.border-white/10`) are mapped to `#e2e8f0` and `#cbd5e1` to prevent washed-out boundaries. Modals and inputs feature `#cbd5e1` borders and elevation shadows.
7. **Jobs Management & Inspection Viewer (`jobs.blade.php`, `job-detail.blade.php`, `jobs/inspection.blade.php`)**:
   - Jobs list view with status filtering (new, accepted, in_progress, completed, declined).
   - Job detail view showing assigned engineer, booking info, vehicle details, and checklist/inspection progress.
   - Read-only inspection viewer (`/admin/jobs/{id}/inspection`) renders the completed inspection form with all checklist responses, damp readings, signatures, and proof photos.
8. **Engineer Detail View (`engineer-detail.blade.php`)**:
   - Full engineer profile with qualifications, service areas, schedule, earnings history, and completed jobs list.
   - Status toggle (active/suspended) with confirmation.
9. **Booking Dispatch vs Reassignment Workflow (`bookings.blade.php`, `booking-detail.blade.php`)**:
   - The primary green **"Dispatch"** action must only appear when a booking has no assigned engineer (`!$b->job || !$b->job->engineer_id`).
   - When an engineer is already assigned, avoid displaying prominent dispatch buttons in the list view. Show "Details" as primary, with a subtle outline "Reassign" button.
   - In the booking detail view (`booking-detail.blade.php`), collapse the reassignment form behind a toggle ("Reassign to Different Engineer") rather than rendering it as a primary unassigned dispatch block.
   - When assigning or dispatching, send the assignment notification email (`EngineerAssignedJobMail`), which immediately reflects in the engineer's dashboard and active job list.
   - **Organic Guest Checkouts**: Standard bookings from the public wizard are **not** auto-assigned; `BookingController@verifyCheckout` creates an unassigned `Job` record (`engineer_id: null, status: 'new'`) for the Super Admin dispatch queue. Auto-assignment is exclusively restricted to engineer flyer QR or dedicated referral bookings (`[REF:eng={id}:flyer={0|1}]`).
   - **Fully-Qualified Model Reference**: Always reference `\App\Models\Job` explicitly as `\App\Models\Job::where` and `\App\Models\Job::create` in `BookingController` to prevent PHP namespace resolution errors (`Class "App\Http\Controllers\Api\Booking\Job" not found`).
10. **Testing & QA Bypass Controls and Booking Date Restraints (`settings.blade.php`, `AdminSettingsWebController`)**:
    - **Digital Inspection Submit Gate Bypass (`bypass_inspection_validation`)**: Configured in Admin > Settings. When enabled, engineers can immediately submit inspection reports and complete jobs without filling all mandatory items, photos, or damp readings. It also bypasses the scheduled start date restriction (`Carbon::isAfter`) for rapid staging testing.
    - **Booking Notice & Advance Window**: Configurable minimum notice days (default 2, range 0–60) and maximum advance days (default 30, range 7–365) in `site_settings`. Enforced in `CreateBookingRequest` and `AvailabilityService` to prevent scheduling in the past or beyond 1 calendar year.
11. **Modernized UI Terminology (Elimination of "Dossier")**:
    - The archaic term "Dossier" has been completely removed across all Blade views, REST controllers, table headers, and modal actions. Replaced with clear, standard operational terms: "Application Review", "Job Details", "Inspection Report", "Job Ref", and "View Profile".
12. **Standardized Transactional Email System & CID Logo Embedding**:
    - All 16 transactional Blade email templates inherit from a unified master template (`emails/layout.blade.php`) matching the approved Figma design:
      - 4px green brand accent bar (`#1c7d2e`)
      - Brand logo embedded via `$message->embed(public_path('logo.png'))` with graceful fallback to `asset('logo.png')` (eliminates broken `[x] MCS Network` icon across Gmail and Apple Mail)
      - Clean white central content card with rounded corners and light border
      - Prominent call-to-action buttons styled in brand green (`#1c7d2e`, crisp white text)
      - Dark navy footer (`#0B1F3A`) with company registration details, phone number (`0330 127 6009`), support email, and legal links.
13. **Decoupled SMTP & Stripe Settings Management (`settings.blade.php`, `AdminSettingsWebController`)**:
    - **No `.env` Dependency**: All SMTP mail relay parameters and Stripe payment credentials can be configured and managed directly via the Super Admin Dashboard.
    - **Encrypted Secrets**: Sensitive keys (`mail_password`, `stripe_test_secret_key`, `stripe_test_webhook_secret`, `stripe_live_secret_key`, `stripe_live_webhook_secret`) are encrypted in `site_settings` with `Crypt::encryptString`.
    - **Masked Display**: Keys are rendered with safe masked tails (e.g. `••••••••2026`, `sk_test_••••••••3a4f`) and show/hide eye toggles.
    - **Blank Submission Safe**: If an admin leaves a secret field empty during save, the existing encrypted secret is preserved.
    - **Dynamic Hydration**: `DynamicSettingsServiceProvider` automatically mutates `config('mail.*')` and `config('services.stripe.*')` at boot time with seamless fallback to `.env` if DB values are empty.
    - **Diagnostic Consoles**:
      - *Send Test Email*: Synchronous test mailer with delivery status and diagnostics (`AdminTestEmailMail`).
      - *Test Stripe Connection*: Live ping tool querying `\Stripe\Balance::retrieve()` to confirm active mode, livemode status, and supported currencies.
    - **Tabbed Interface**: Clean Alpine.js tabs for General & Economics, Mail & SMTP Gateway, Stripe Payment Gateway, and Admin Security, with expandable sidebar sub-navigation.
14. **Repair Job Management & Senior Admin Sign-Off (`job-detail.blade.php`)**:
    - When a job originates from or includes a repair quote, the Admin Job Details view renders the comprehensive **Repair Job Management Card**:
      - Displays quote breakdown (parts, labour hours, sell price, VAT, and total).
      - Displays booked appointment date and time slot.
      - Displays proof-of-work video demonstration and photo evidence.
      - Dedicated **"Senior Admin Repair Sign-Off"** form (`POST /admin/jobs/{id}/repair-signoff`): releases the calculated engineer earnings pot to their available wallet balance, updates the job status to `completed`, and dispatches `RepairCompleteMail` to the customer with an invitation token.

---

## 5. Engineer Job Lifecycle, Inspection Forms & Reviews

> ⚠️ **This area is being replaced.** The per-service dynamic checklist is superseded by two
> **fixed inspection forms** (motorhome / caravan) selected by vehicle type.
> **[INSPECTION_BUILD_SPEC.md](../../../INSPECTION_BUILD_SPEC.md) is the authoritative spec** —
> read it before touching anything in §5.A, the `services` catalogue, or `EngineerJobController`.
> Section A below documents **both** states. Delete the "current" column once phase 7 lands.

### A. Inspection Form Lifecycle & Enforcement

#### Target architecture (build to this)

1. **Two fixed forms, seeded, never admin-editable**: `inspection_forms` (`motorhome`, `caravan`)
   → `inspection_sections` → `inspection_items`.
   - `motorhome`: **Habitation Service & Damp Report** (43 items in 7 sections).
   - `caravan`: **Caravan Service & Damp Report** (57 items in 7 sections).
2. **Form is resolved from the vehicle, never the service** (`InspectionFormResolver`):
   `caravan → caravan form`; `motorhome|campervan → motorhome form`; the `Repairs` service has no
   form. Gas Safety, Electrical and Water & Damp deliberately reuse these same two forms.
3. **One `job_inspections` row per job** holds the whole report — header fields, finalisation JSON
   blocks, damp comments and meter conditions. Checklist answers stay in
   `job_checklist_responses`, now linked by `inspection_item_id`.
4. **Response enum**: `pf_nar` items accept `pending|pass|fail|na|rectified` (**R = Rectified**);
   the single `yes_no` item per form ("No test due to frost", Water system) accepts
   `pending|yes_no`. `advisory` is **legacy, read-only** — never offer it in a UI or a new write.
5. **Job Start Scheduled Date Gate (`EngineerJobController::start`)**:
   - Engineers can only start jobs on or after the scheduled booking date:
     ```php
     $scheduledDate = $job->booking?->preferred_date;
     if ($scheduledDate && Carbon::parse($scheduledDate)->startOfDay()->isAfter(Carbon::today()->startOfDay())) {
         return $this->errorResponse("This job is scheduled for {$scheduledDate} and cannot be started until that date.", 422);
     }
     ```
   - Attempting to start a future appointment returns HTTP 422. Starting on today's scheduled date returns HTTP 200 (`in_progress`).
6. **`POST /api/engineer/jobs/{id}/inspection/submit` replaces the completion gate.** It runs the
   10-rule validation in the spec (§9) and returns 422 with a *grouped* problem list. On success it
   delegates to the existing `complete()` logic — **Stripe capture, `Earning`, review token and the
   completion email are unchanged.**
7. `ensureChecklistInitialized()` and its 6-item hardcoded fallback are **deleted**, replaced by
   `InspectionFormResolver::ensureInspectionExists()`.
8. **`InspectionPdfService`** generates downloadable PDF inspection certificates from completed reports:
   - **Sheet 3 Visual Damp Diagrams**: Renders high-resolution vehicle profile SVGs (`motorhome-profile.svg` and `caravan-profile.svg`) with normalized damp reading coordinates plotted directly on the vehicle diagram. Each reading badge features color-coded severity (<15% green, 15–20% amber, >20% red) and reading values.
   - **Signatures Clean-Up**: Removed duplicate engineer signature on Sheet 4; engineer signature now renders exclusively once in the dedicated Certified Engineer Sign-Off block.
9. **`JobCompletionService`** orchestrates the completion workflow: Stripe capture, earnings ledger credit, review token generation, and completion email dispatch.
10. **Inspection PDF Download & Customer Email Sharing**:
    - Universal PDF downloads available on `/admin/jobs` (direct table row action), `/admin/jobs/{id}`, `/admin/jobs/{id}/inspection`, and via engineer authenticated endpoint `GET /api/engineer/jobs/{id}/inspection/pdf`.
    - Super Admin can email/share the completed report directly to the customer or any custom email via `POST /admin/jobs/{id}/inspection/email` (and `POST /api/admin/jobs/{id}/inspection/email`). Dispatches `InspectionReportSharedMail` with the PDF attached, optional custom admin notes, and single-use review link. Audited via `last_emailed_at` and `last_emailed_to` on `job_inspections`.

#### Implementation Status

Inspection forms and workflow are **100% built and verified** (see `tests/Feature/Engineer/InspectionPhase{2..7}Test.php`, `AdminJobEmailReportTest.php`, and `EngineerJobsTest.php`).
All 286 feature tests pass (2,026 assertions, 0 failures), covering the full inspection lifecycle: form resolution, checklist CRUD, damp survey, media uploads, signature capture, the 10-rule submission gate, scheduled date guards, PDF generation, and customer email sharing.

#### Current behaviour (until phase 3 ships)

1. `EngineerJobController::ensureChecklistInitialized(Job $job)` seeds `job_checklist_responses`
   with status `'pending'` from `$job->booking->items->service->checklists`, falling back to 6
   hardcoded generic checkpoints.
2. `SaveChecklistRequest` allows `['pass', 'fail', 'advisory', 'na', 'pending']`.
3. `complete()` rejects with 422 if any item is `'pending'`:
   ```json
   {
     "success": false,
     "message": "Please complete all checklist items before completing this job.",
     "pending_count": 3
   }
   ```

#### Guardrails

- **Never** re-introduce per-service checklist templates or an admin checklist editor.
- **Never** reword, re-order or de-duplicate a seeded checklist line. These are transcriptions of a
  legal inspection document. `Charge voltage` appearing twice on the caravan form is **intentional**,
  and the caravan disclaimer saying "motorhome" is **as the client wrote it**.
- **Never** compute a damp band client-side. The server derives it from the value.
- Damp reading coordinates are stored **normalised 0..1** against the SVG viewBox, never pixels.

### B. Customer Review Integration
1. **Resource Serialization (`JobDetailResource.php`)**:
   - Eager-loads `$job->review` in `EngineerJobController@index` and `show`.
   - Returns real customer review details or `null`:
     ```json
     "review": {
       "id": 12,
       "rating": 5,
       "comment": "Super clean job!",
       "reviewer_name": "Jane Doe",
       "date": "04 Oct 2026",
       "is_published": true
     }
     ```
2. **Review Submission Validation (`ReviewController.php`)**:
   - `POST /api/reviews` requires a valid booking invitation token (`token`).

### C. Engineer Performance & KPIs
- Real aggregates (rating average, completion count, payout balance) are calculated dynamically.
- Avoid static placeholders (e.g. hardcoded 5.0 rating or filled dummy history) on new or empty engineer profiles.

---

## 6. Postman & Environment Sync

Run automated sync to regenerate OpenAPI specs and Postman environments:
```bash
php scripts/sync_specs_and_postman.php
```
Synchronizes:
- `docs/api-spec.json`: OpenAPI 3.0 specification
- `docs/postman_collection.json`: Complete endpoint collection (166 API routes)
- `docs/postman_environment.json`: Local development environment variables
- `../MCS_Network_Local.postman_environment.json`: Workspace root local environment (`http://127.0.0.1:8000/api`)
- `../MCS_Network_Production.postman_environment.json`: Workspace root production environment (`https://api.mcsnetwork.co.uk/api`)

---

## 7. Automated Verification Checklist

Before finishing any backend task:
- [ ] Run `php artisan test` and verify **299+ tests pass with 0 failures** (2,152+ assertions).
- [ ] Ensure `AdminSettingsSmtpStripeTest`, `RepairQuoteLifecycleTest`, `BookingLifecycleEndToEndTest`, `EngineerJobsTest`, `PaymentHardeningTest`, and `PaymentEarningsAlignmentTest` pass.
- [ ] Ensure `PageContentManagementTest` and `InspectionPhase{2..7}Test` pass completely.
- [ ] Run `php scripts/sync_specs_and_postman.php` if routes or payloads changed.
- [ ] Verify that no automated push, deployment, or merge to `main` occurs without explicit user command.

---

## 8. Stripe Payment Architecture & Go-Live Runbook

### A. Architectural Workflow (Hold & Capture)
1. **Booking Draft & Pre-Auth Hold**:
   - Customer completes booking Step 6 (`/booking`).
   - `POST /api/bookings` creates a pending booking and `PaymentIntent` with `capture_method = 'manual'`.
   - Idempotency key `mcs_booking_{reference}_{id}` prevents double charging.
   - Stripe Payment Element collects and authorizes card.
   - `POST /api/booking/confirm` verifies authorization (`status === 'requires_capture'`) directly with Stripe before marking booking `confirmed` and payment `authorized`.
2. **Job Completion & Capture**:
   - Certified mobile engineer performs service and completes inspection checklist.
   - `POST /api/engineer/jobs/{id}/complete` accepts optional `final_amount` ($\le$ authorized hold).
   - `StripePaymentService::capturePayment()` captures the specified amount.
   - Engineer earnings (`gross_amount`, `platform_fee`, `net_amount`) are calculated strictly from the **captured amount**, not initial quoted estimates.
3. **Cancellation & Hold Release**:
   - When an appointment is cancelled prior to completion, `cancelHold()` immediately voids the uncaptured PaymentIntent without transaction fees.
   - `BookingCancelledMail` alerts customer that no funds were debited.
4. **Refunds**:
   - Captured jobs can be refunded (full or partial) via Admin Dashboard or `POST /api/admin/bookings/{id}/refund`.
   - Completed booking status is preserved while `payment_status` updates to `refunded`.
5. **Scheduler & Expiration**:
   - `php artisan bookings:expire-pending --minutes=30` cancels abandoned draft bookings and warns on holds approaching Stripe's 7-day card expiration window (> 6 days old).

### B. Future Live Testing & Go-Live Reminder (Skipped for now, execute prior to public launch)
> [!NOTE]
> Live testing is intentionally deferred while in active development with test credentials (`pk_test_...`, `sk_test_...`). Refer to this checklist when preparing for production deployment:
- [ ] **Live Stripe Credentials**: Swap test keys for live keys (`pk_live_...`, `sk_live_...`) in production `.env`.
- [ ] **Webhook Endpoint**: Register `https://api.mcsnetwork.co.uk/api/webhooks/stripe` in Stripe Dashboard.
- [ ] **Subscribed Webhook Events**:
  - `payment_intent.amount_capturable_updated`
  - `payment_intent.succeeded`
  - `payment_intent.payment_failed`
  - `payment_intent.canceled`
  - `charge.refunded`
  - `charge.dispute.created`
- [ ] **Webhook Secret**: Populate `STRIPE_WEBHOOK_SECRET=whsec_...` in production `.env` to enforce strict cryptographic HMAC-SHA256 signature verification.
- [ ] **Bank & Payout Details**: Configure statement descriptor (`MCS NETWORK`) and company bank details in the Stripe Dashboard.
- [ ] **Live Card Smoke Test**: Run a real £1.00 transaction on production to verify pre-auth hold, capture upon job completion, and automatic release on cancellation.

---

## 9. On-Demand Next.js ISR Revalidation Pipeline

`FrontendRevalidationService` purges the Next.js Data Cache and revalidates static routes whenever changes are made via the Blade Admin or Admin REST API.

### A. Server Configuration Requirements

In `.env`:
```ini
# Internal Next.js instance URL (must use localhost:3000 on VPS to bypass public reverse proxy)
FRONTEND_URL=http://localhost:3000

# Shared cryptographic secret token
REVALIDATE_SECRET=mcs-network-revalidate-secret
```

### B. Security & Protocol
- **Endpoint**: `POST {FRONTEND_URL}/api/revalidate?secret={secret}&tag={tag}` or `...&path={path}`
- **Dual Secret Delivery**: Transmits `secret` in both URL query params and HTTP header `x-revalidate-secret: {secret}`.
- **Internal Loopback**: On production VPS, `FRONTEND_URL` points directly to `http://localhost:3000` (the Next.js PM2 process), avoiding SSL hairpins, Varnish edge proxies, and public CloudPanel timeouts.

### C. Available Revalidation Methods

| Method | Triggers | Cache Tags & Routes Purged |
| :--- | :--- | :--- |
| `revalidateServices()` | Updating service copy, duration, price, or active status in `/admin/services` | `cms-page:home`, `cms-page:services`, `services:booking`, `/services`, `/booking`, `/` |
| `revalidateNews($slug)`| Publishing, editing, or deleting news articles or categories | `news-articles`, `news-featured`, `news-categories`, `/news`, `/news/{slug}`, `/` |
| `revalidatePage($slug)`| Saving CMS section content in `/admin/content/{slug}` | `cms-page:{slug}`, respective route path, and cascades to global if shared |
| `revalidateReviews()` | Approving, hiding, or submitting customer reviews | `reviews:public`, `/reviews`, `/` |
| `revalidateGlobal()`  | Editing header/footer links, contact details, or logo | `cms-global`, `/` |
| `revalidateAll()`     | Major platform setting updates | Flushes all tags and major routes simultaneously |

### D. Observability & Troubleshooting
- When revalidation fails (non-200 HTTP response), a warning is logged to `storage/logs/laravel.log`:
  ```text
  Frontend revalidation failed for tag 'services:booking' {"status": 401, "body": "...", "frontend_url": "http://localhost:3000"}
  ```
- To test manually from the VPS terminal:
  ```bash
  curl -i -X POST "http://localhost:3000/api/revalidate?secret=mcs-network-revalidate-secret&tag=services:booking"
  # Expected: HTTP/1.1 200 OK -> {"revalidated":true,"tag":"services:booking",...}
  ```

---

## 10. End-to-End Repair Quotation & Execution Lifecycle

When an inspection checklist item fails, the engineer can trigger the full **Repair Quotation & Execution Flow** (`RepairQuoteService`):

```mermaid
sequenceDiagram
    autonumber
    actor Eng as Mobile Engineer
    participant API as Laravel REST API
    actor Cust as Customer
    participant Stripe as Stripe Checkout
    actor Admin as Super Admin

    Eng->>API: 1. POST /api/engineer/jobs/{id}/quotes (Parts + Labour)
    API->>Cust: 2. Send RepairQuoteReadyMail (/quote/{token})
    Cust->>API: 3. POST /api/quotes/{token}/accept
    API->>Stripe: 4. Create Quote Checkout Session
    Cust->>Stripe: 5. Pays Quote (100% upfront captured)
    API->>Admin: 6. Send McsOrderPartsMail (Admin orders parts)
    API->>Eng: 7. Status -> 'quote_accepted' / 'awaiting_parts'
    Eng->>API: 8. POST /api/engineer/jobs/{id}/repair/book (Schedule Date & Slot)
    API->>Cust: 9. Send RepairBookedMail (Booking confirmed)
    Eng->>API: 10. POST /api/engineer/jobs/{id}/repair/proof (Video + Photos)
    API-->>API: 11. Status -> 'awaiting_mcs_signoff'
    Admin->>API: 12. POST /admin/jobs/{id}/repair-signoff (Approve Evidence)
    API-->>Eng: 13. Release Engineer Pot to Wallet Balance
    API->>Cust: 14. Send RepairCompleteMail (Invoice + Review Token)
```

### Key Models & Database Schema:
- `repair_quotes`: `id`, `job_id`, `version`, `status` (`draft`, `sent`, `accepted`, `declined`, `paid`, `cancelled`), `total_amount`, `vat_amount`, `engineer_earnings`, `invitation_token`, `payment_intent_id`, `paid_at`.
- `repair_quote_items`: `id`, `repair_quote_id`, `type` (`part`, `labour`), `description`, `cost_price`, `sell_price`, `hours`, `hourly_rate`, `total_price`.
- `repair_appointments`: `id`, `job_id`, `scheduled_date`, `time_slot` (`morning`, `afternoon`), `status`, `notes`.
- `repair_proofs`: `id`, `job_id`, `video_url`, `photo_urls` (JSON), `admin_notes`, `signed_off_at`, `signed_off_by`.

### Economics & Split Rules:
- **Labour**: Charged to customer at hourly rate (e.g. £80/hr). Engineer receives **85%** of gross labour; platform retains **15%**.
- **Parts**: MCS orders parts at trade cost price (`cost_price`) and sells to customer at markup (`sell_price`). Engineer receives a **10%** commission margin on parts cost.
- **Wallet Release**: Funds are held in escrow and ONLY credited to the engineer's available ledger once a Super Admin conducts video audit verification and submits the repair sign-off form.

---

## 11. Decoupled SMTP & Stripe Configuration Runbook

All SMTP server parameters and Stripe Payment Gateway credentials have been decoupled from `.env` and can be managed directly via the Super Admin Dashboard:

### A. Model & Security Architecture (`SiteSetting`)
- Sensitive secrets are encrypted at rest using Laravel's cryptographic engine:
  ```php
  SiteSetting::setEncrypted('mail_password', $plainPassword, 'mail');
  SiteSetting::getEncrypted('mail_password'); // Decrypted
  SiteSetting::getMasked('mail_password');   // Safe masked UI display (e.g. ••••••••2026)
  ```
- **Preservation on Blank Save**: If an administrator leaves a password or secret field blank when saving settings, the existing stored encrypted secret is retained.

### B. Dynamic Runtime Configuration Hydration
- `DynamicSettingsServiceProvider` boots automatically and configures:
  - `config('mail.default')`, `config('mail.mailers.smtp.*')`, `config('mail.from.*')`.
  - `config('services.stripe.mode')`, `config('services.stripe.key')`, `config('services.stripe.secret')`, `config('services.stripe.webhook_secret')`, and `\Stripe\Stripe::setApiKey()`.
- **Zero-Downtime `.env` Fallback**: If any setting in the database is null or blank, the application automatically falls back to `.env` values, ensuring existing environments never break.
- **Dual Stripe Keypairs**: Manages both `pk_test_...` / `sk_test_...` and `pk_live_...` / `sk_live_...` simultaneously. Toggling `stripe_mode` immediately switches active credentials across all checkout and capture operations.

### C. Live Diagnostic Consoles
1. **Send Test Email (`POST /admin/settings/mail/test`)**:
   - Dispatches a synchronous test mail (`AdminTestEmailMail`) via the configured SMTP relay.
   - Reports live success/failure diagnostics directly in the UI without crashing PHP or breaking background workers.
2. **Test Stripe Connection (`POST /admin/settings/stripe/test`)**:
   - Calls `StripePaymentService::testConnection()` to query `\Stripe\Balance::retrieve()`.
   - Confirms API key validity, account readiness, active environment mode, and supported balance currencies.


