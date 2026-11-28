# `@mcs-network-monoripo/e2e` — Production Fullstack E2E Test Suite

Rock-solid Playwright end-to-end test suite exercising **every real feature** across Next.js (`apps/web`), Laravel 12 (`apps/server`), and MySQL (`global-msql`) with zero mocks, runtime console/pageerror/5xx assertions, Page Object Models, and cross-portal persistence checks.

## Test Coverage (10 Suites)

| Suite | Coverage |
| --- | --- |
| `01-public-marketing-and-cms.spec.ts` | Homepage, Services, About, News + 301 redirect, Reviews, Training, Privacy, Terms, 404, SEO JSON-LD, broken image & mobile overflow checks |
| `02-contact-newsletter-application.spec.ts` | Live Contact inquiry → Admin inbox, Newsletter subscribe/unsubscribe, Engineer application UK postcode validation + real submission → Admin reject cleanup |
| `03-guest-booking-wizard.spec.ts` | 6-step Guest Booking Wizard, live UK postcode coverage check, Caravan/Motorhome compatibility guard, QR engineer attribution (`/book/tom-mitchell`), real `POST /api/bookings` persistence |
| `04-engineer-auth-and-portal.spec.ts` | Invalid login error handling, Forgot Password, live Engineer Dashboard KPIs, My Jobs tabs, Schedule, Earnings, Profile, QR Booking Link, Availability toggle |
| `05-engineer-job-inspection-lifecycle.spec.ts` | Live job detail, Digital Inspection Wizard (Checklist / Damp Survey / Sign-off gate), inspection metadata & damp survey persistence, real PDF report binary download |
| `06-repair-quote-end-to-end.spec.ts` | Public `/repair-request`, live quote calculation & versioned submission, guest `/quote/{token}` itemized view without login, decline workflow |
| `07-verified-customer-reviews.spec.ts` | Public `/reviews` showcase, `/review` rating form, Admin publish/unpublish moderation reflected live on `/api/reviews` |
| `08-super-admin-portal.spec.ts` | Invalid admin login rejection, Dual-Theme persistence (Obsidian Dark ↔ Figma Light), all 15 Super Admin Blade modules, CSV subscriber export, Swagger UI & OpenAPI 3.0 JSON |
| `09-fullstack-api-contracts-and-security.spec.ts` | Health checks, all public REST endpoints, strict Sanctum RBAC isolation (`401`/`403`), `422`/`404` JSON contracts, Stripe webhook signature rejection, Next.js `/api/revalidate` secret guard |
| `10-cross-portal-production-journey.spec.ts` | Admin publishes live News article → visible on Next.js `/news/{slug}`; Customer booking → Admin assigns Engineer → Engineer logs in, accepts & starts job |

## Commands (from Monorepo Root)

```bash
bun run test:e2e            # Run full E2E suite (API contracts + Desktop Chrome + Mobile Chrome)
bun run test:e2e:desktop    # Desktop Chrome browser tests only
bun run test:e2e:mobile     # Mobile Chrome (Pixel 7) tests only
bun run test:e2e:api        # Fullstack API & Security contract tests only
bun run test:e2e:headed     # Run visibly in browser window
bun run test:e2e:ui         # Interactive Playwright UI runner
bun run test:e2e:report     # Open HTML test report
```
