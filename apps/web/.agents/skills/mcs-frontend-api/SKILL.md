---
name: mcs-frontend-api
description: >-
  Use this skill whenever implementing, refactoring, connecting, or debugging API
  integrations between the MCS Network Next.js frontend (shieldsy777_wptech_champ_frontend)
  and the Laravel 12 backend (mcs_backend). Covers legacy comparison, API client design,
  Sanctum authentication, service repository patterns, form error mapping, ISR caching,
  and fallback degradation.
---

# MCS Network — Frontend API Integration Skill

This skill documents the API architecture, best practices, implementation patterns, and migration guide for connecting the **MCS Network Next.js 16 frontend** (`shieldsy777_wptech_champ_frontend`) with the **Laravel 12 REST backend** (`mcs_backend`).

It includes a comprehensive analysis of the previous reference implementation (`urskadrofelnik-codnix-fo7305a8853c7_frontend-dev`), detailing why certain patterns were suboptimal and how they are upgraded to production-grade Next.js 16 App Router standards.

---

## 1. Quick Reference & Environment

> [!CAUTION]
> **Deployment & Git Governance Rule**: NEVER auto-deploy to production/live VPS or merge branches into `main` without the user's explicit command. The user has explicitly stated: *"don't again and again deploy without my permission"*. Keep all development, testing, and debugging strictly on feature branches or local workspace until instructed.

> [!IMPORTANT]
> **Connected Services Integrity & Cross-System Safeguard Protocol**:  
> Whenever modifying, adding, refactoring, or removing any feature, UI element, form state, or API integration:
> 1. **Trace All Connected Services Before Modifying**: Identify every dependent component across the full stack: Next.js customer website, Next.js engineer portal, Laravel Blade admin views, Sanctum API contracts, Database migrations/seeders, Mailables/notifications, and Stripe webhooks.
> 2. **Never Break Downstream Consumers**: Modifying or removing an element on one side must never cause broken links, 404s, 500 errors, or failed builds on the other. Always update both ends in tandem or preserve backwards compatibility.
> 3. **Verify Both Ends End-to-End**: Run PHPUnit test suite (`php artisan test`) in `mcs_backend` AND TypeScript compile/typecheck (`tsc --noEmit` / `bun run build`) in `shieldsy777_wptech_champ_frontend` before completing any task.
> 4. **No Dangling Endpoints or Broken Links**: Never point to raw API endpoints when user-facing interfaces or deep links exist, and never leave dead buttons or non-functional links.

### Environment Variables
Configure in `shieldsy777_wptech_champ_frontend/.env.local` (local) or server `.env` (production):
```bash
# Public API Base URL (used in browser client and Server Components)
NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api

# Internal Server API URL (used for server-side fetches on the same host)
API_INTERNAL_URL=http://127.0.0.1:8000/api

# Revalidation secret token for on-demand cache purges from Laravel
REVALIDATE_SECRET=mcs-network-revalidate-secret

# Support Contact Defaults
# Phone: 0330 127 6009
# Address: Rogart Street Campus, 4 Rogart Street, Glasgow, G40 2AA
```

### Key Directories
```text
shieldsy777_wptech_champ_frontend/src/
├── lib/
│   └── api/
│       ├── client.ts             # Universal typed fetch client (RSC + Client)
│       ├── errors.ts             # ApiError class & 422 Laravel validation parser
│       ├── types.ts              # ApiResponse<T>, PaginatedResponse<T>, ApiOptions
│       ├── utils.ts              # normalizeImageUrl asset utility
│       ├── index.ts              # Re-exports
│       └── services/             # Dedicated domain service repositories
│           ├── global.service.ts          # Global CMS (/api/content/global)
│           ├── homepage.service.ts        # Homepage CMS (/api/content/pages/home)
│           ├── about.service.ts           # About Us CMS (/api/content/pages/about)
│           ├── services.service.ts        # Services Hub CMS + live catalog (/api/services, 6 fixed)
│           ├── training.service.ts        # Engineer Training CMS (/api/content/pages/engineer-training)
│           ├── contact.service.ts         # Contact page CMS + POST /api/contact
│           ├── engineer.service.ts        # Engineer application CMS + POST /api/engineers/apply
│           ├── engineer-auth.service.ts   # Engineer login/logout/password flows
│           ├── engineer-dashboard.service.ts # Dashboard KPIs, jobs, schedule, earnings, profile
│           ├── inspection.service.ts      # Inspection form CRUD, damp, signatures, submit
│           ├── booking.service.ts         # Guest booking flow + Stripe hosted checkout
│           ├── legal.service.ts           # Terms, privacy, dynamic CMS pages
│           ├── news.service.ts            # News articles, categories, newsletter subscribe
│           ├── reviews.service.ts         # Public reviews wall + review submission via token
│           ├── repair-quote.service.ts    # Repair quote view, accept/decline, invoice, and proof evidence
│           └── index.ts                   # Aggregated contentService facade
├── interface/                    # Strict TypeScript Interfaces (18 files)
│   ├── homepage.ts, about.ts, services.ts, training.ts, contact.ts
│   ├── booking.ts, dashboard.ts, engineer.ts, inspection.ts, repair-quote.ts
│   ├── legal.ts, news.ts, review.ts, navigation.ts, footer.ts, global.ts
│   ├── error.ts
│   └── index.ts
├── constants/                    # Typed fallback data (16 files)
│   ├── homepage.ts, about.ts, services.ts, training.ts, contact.ts
│   ├── booking.ts, dashboard.ts, engineer.ts, inspection.ts, repair-quote.ts
│   ├── legal.ts, news.ts, review.ts, navigation.ts, footer.ts
│   └── error.ts
└── context/
    └── engineer-auth-context.tsx # EngineerAuthContext provider
```

---

## 2. Legacy Audit vs. New Architecture

A detailed comparison between the previous reference codebase (`urskadrofelnik-codnix-fo7305a8853c7_frontend-dev`) and the new MCS Network standard:

| Concern | Legacy Implementation (`urskadrofelnik`) | New MCS Network Architecture | Why It Must Be Improved |
| :--- | :--- | :--- | :--- |
| **Fetch Wrapper** | Monolithic `"use server"` `lib/apiFetch.ts`. Hardcoded base URL and cookie names. | Modular `src/lib/api/client.ts` with configurable base URLs, timeouts, and headers. | Marking fetch with `"use server"` forces every call through Next.js Server Action RPC, adding overhead and blocking client-side calls. |
| **Action Placement** | `action.ts` files scattered across individual route folders (`app/(root)/component/action.ts`, `app/shop/_component/action.ts`, etc.). | Centralized Domain Services in `src/lib/api/services/*`. Dedicated Server Actions in `src/actions/*` only for mutations. | Eliminates endpoint duplication, prevents path circularity, and provides a single source of truth for API contracts. |
| **Caching & ISR** | Hardcoded `cache: "no-store"` on every request. No ISR or revalidation tags. | Granular caching: `next: { revalidate: 300, tags: ['cms-page:home'] }` for public CMS content; `cache: 'no-store'` for private/auth. On-demand revalidation via `FrontendRevalidationService` purges tagged caches instantly on admin writes. | `no-store` ruins performance and causes massive database load on high-traffic public pages. Next.js Data Cache should be utilized. |
| **Retry Policies** | Blindly retried all failed requests (`maxAttempts = 2`), including POST mutations. | Strict idempotent retries: Only retry safe HTTP `GET` requests on 5xx/network drops. **Never** retry `POST`, `PUT`, or payment mutations. | Retrying POST requests risks duplicate bookings, duplicate charges, or double form submissions. |
| **Error Handling** | Inconsistent: some actions swallowed errors (`catch { return null; }`), others threw raw Errors with hardcoded Slovenian messages. | Standardized `ApiError` class with status codes, error codes, and structured Laravel 422 field error mappings. | Swallowed errors cause unexpected `TypeError: cannot destructure property` crashes in UI components. |
| **Form Validation** | Manual error checks; no bridge between backend validation and frontend form state. | `applyServerErrors(error, setError)` utility connecting Laravel 422 errors directly to `react-hook-form`. | Users get instant, field-level feedback directly under the relevant inputs. |
| **Authentication** | Hardcoded session cookie `lymetales-session` manually extracted and set via regex. | Full Laravel Sanctum Bearer token support via secure HTTP-only cookies (`mcs_token`). | Real production authentication requires proper token guards, expiration, and header injection. |
| **Fallback Strategy** | Blank pages or crash screens if backend API fails (`"This section data could not be loaded"`). | Graceful degradation: Seamlessly falls back to local constants in `src/constants/*` if backend is unreachable. | Marketing and service landing pages must never crash for users, even during backend deployments or maintenance. |

---

## 3. Core API Client Implementation (`src/lib/api/client.ts`)

The universal fetch client supports both Server Components (RSC) and Client Components with type safety, timeout handling, and custom revalidation tags:

```typescript
// src/lib/api/client.ts
import { ApiError } from "./errors";
import type { ApiResponse, RequestOptions } from "./types";

const DEFAULT_TIMEOUT = 30000; // 30 seconds (accommodates transactional email dispatches on checkout verification)

export async function apiClient<T>(
  endpoint: string,
  options: RequestOptions = {}
): Promise<ApiResponse<T>> {
  const {
    method = "GET",
    body,
    headers = {},
    token,
    revalidate,
    tags,
    cache,
    timeout = DEFAULT_TIMEOUT,
    signal: externalSignal,
  } = options;

  const baseUrl =
    typeof window === "undefined"
      ? process.env.API_INTERNAL_URL || process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api"
    : process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api";

  const cleanEndpoint = endpoint.startsWith("/") ? endpoint.slice(1) : endpoint;
  const url = `${baseUrl.replace(/\/+$/, "")}/${cleanEndpoint}`;

  const isFormData = typeof FormData !== "undefined" && body instanceof FormData;

  const requestHeaders: Record<string, string> = {
    Accept: "application/json",
    ...(!isFormData && { "Content-Type": "application/json" }),
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...(headers as Record<string, string>),
  };

  const controller = new AbortController();
  const timeoutId = setTimeout(() => controller.abort(), timeout);
  const signal = externalSignal || controller.signal;

  const fetchOptions: RequestInit & { next?: { revalidate?: number | false; tags?: string[] } } = {
    method,
    headers: requestHeaders,
    body: body ? (isFormData ? body : JSON.stringify(body)) : undefined,
    signal,
    cache: cache ?? (revalidate !== undefined || tags ? undefined : "no-store"),
    ...(revalidate !== undefined || tags
      ? { next: { ...(revalidate !== undefined && { revalidate }), ...(tags && { tags }) } }
      : {}),
  };

  try {
    const response = await fetch(url, fetchOptions);
    clearTimeout(timeoutId);

    const contentType = response.headers.get("content-type");
    const isJson = contentType?.includes("application/json");
    const rawData = isJson ? await response.json() : await response.text();

    if (!response.ok) {
      throw ApiError.fromResponse(response.status, rawData);
    }

    return rawData as ApiResponse<T>;
  } catch (err) {
    clearTimeout(timeoutId);
    if (err instanceof ApiError) throw err;

    if (err instanceof Error && err.name === "AbortError") {
      throw new ApiError(`Request timeout after ${timeout}ms: ${url}`, 408);
    }

    throw new ApiError(
      `Network failure requesting ${url}: ${err instanceof Error ? err.message : String(err)}`,
      0,
      undefined,
      err
    );
  }
}
```

---

## 4. Standardized Error Handling & Laravel 422 Mapping (`src/lib/api/errors.ts`)

Laravel returns standardized error formats:
- **Validation Error (422)**: `{ message: "...", errors: { field_name: ["Error message 1", "Error message 2"] } }`
- **Authentication Error (401)**: `{ message: "Unauthenticated." }`
- **Forbidden Error (403)**: `{ message: "This action is unauthorized." }`
- **Server Error (500)**: `{ message: "Server error", exception?: "..." }`

```typescript
// src/lib/api/errors.ts
import type { UseFormSetError, FieldValues, Path } from "react-hook-form";

export interface LaravelValidationErrorPayload {
  message?: string;
  errors?: Record<string, string[]>;
}

export class ApiError extends Error {
  public status: number;
  public errors?: Record<string, string[]>;
  public data?: unknown;

  constructor(
    message: string,
    status: number,
    errors?: Record<string, string[]>,
    data?: unknown
  ) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.errors = errors;
    this.data = data;
  }

  static fromResponse(status: number, data: unknown): ApiError {
    let message = `Request failed with status ${status}`;
    let errors: Record<string, string[]> | undefined = undefined;

    if (typeof data === "object" && data !== null) {
      const payload = data as LaravelValidationErrorPayload;
      if (payload.message) message = payload.message;
      if (payload.errors) errors = payload.errors;
    } else if (typeof data === "string" && data.length) {
      message = data.startsWith("<!DOCTYPE") || data.startsWith("<html")
        ? `Server error (${status})`
        : data;
    }

    return new ApiError(message, status, errors, data);
  }

  get isValidationError(): boolean {
    return this.status === 422 && Boolean(this.errors);
  }
}

/**
 * Maps Laravel 422 validation errors directly into react-hook-form fields.
 */
export function applyServerErrors<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>
): boolean {
  if (error instanceof ApiError && error.isValidationError && error.errors) {
    for (const [field, messages] of Object.entries(error.errors)) {
      if (messages && messages.length > 0) {
        setError(field as Path<T>, {
          type: "server",
          message: messages[0],
        });
      }
    }
    return true;
  }
  return false;
}
```

---

## 5. Domain Service Repositories (`src/lib/api/services/`)

The frontend organizes API consumers into **dedicated domain services** rather than a single monolithic file. Each service provides:
1. Strict TypeScript interfaces matching the Laravel backend response contract.
2. Development-aware ISR caching (`isDev ? 0 : 300`, with `no-store` in dev so admin changes reflect immediately upon refresh). On-demand revalidation via `FrontendRevalidationService` purges tagged caches instantly on admin writes.
3. Image normalization via `normalizeImageUrl()`.
4. Graceful constant fallback (using `src/constants/*`) so public pages never crash if the backend is temporarily unavailable.

### A. Current Frontend Integration Status

| Page / Route | Service File | Backend Endpoint | Status |
| :--- | :--- | :--- | :---: |
| **Home** (`/`) | `homepage.service.ts` | `GET /api/content/pages/home` | Connected |
| **About Us** (`/about-us`) | `about.service.ts` | `GET /api/content/pages/about` | Connected |
| **Services** (`/services`) | `services.service.ts` | `GET /api/content/pages/services` + `GET /api/services` | Connected |
| **Engineer Training** (`/engineer-training`) | `training.service.ts` | `GET /api/content/pages/engineer-training` | Connected |
| **Global Layout** (Navbar/Footer) | `global.service.ts` | `GET /api/content/global` | Connected |
| **Contact Us** (`/contact`) | `contact.service.ts` | `GET /api/content/pages/contact` + `POST /api/contact` | Connected |
| **Engineer Application** (`/engineer-application`) | `engineer.service.ts` | `GET /api/content/pages/engineer-application` + `POST /api/engineers/apply` | Connected |
| **Application Confirmation** (`/engineer-application/confirmation`) | — | Static confirmation page | Connected |
| **Terms & Services** (`/terms-and-services`) | `legal.service.ts` | `GET /api/content/pages/terms-and-services` | Connected |
| **Privacy Policy** (`/privacy-policy`) | `legal.service.ts` | `GET /api/content/pages/privacy-policy` | Connected |
| **News & Guides** (`/news`, `/news/[slug]`) | `news.service.ts` | `GET /api/news` + `GET /api/news/{slug}` + `POST /api/newsletter/subscribe` | Connected |
| **Dynamic CMS Pages** (`/[slug]`) | `legal.service.ts` | `GET /api/content/pages/{slug}` | Connected |
| **Public Customer Reviews** (`/reviews`) | `reviews.service.ts` | `GET /api/reviews` | Connected |
| **Review Submission** (`/review/[token]`) | `reviews.service.ts` | `GET /api/reviews/verify/{token}` + `POST /api/reviews/submit` | Connected |
| **Review Confirmation** (`/review/confirmation`) | — | Static confirmation page | Connected |
| **Booking Flow** (`/booking`) | `booking.service.ts` | `POST /api/bookings` + `POST /api/booking/verify-checkout` + `GET /api/bookings/{reference}` | Connected (Guest Flow) |
| **Direct Engineer Booking** (`/book/[engineer]`) | `booking.service.ts` | `GET /api/engineers/{slug}` + booking flow | Connected |
| **Book Landing** (`/book`) | `booking.service.ts` | Redirects to `/booking` | Connected |
| **Repair Request** (`/repair-request`) | `booking.service.ts` | Repair-specific booking variant | Connected |
| **Customer Quote Review** (`/quote/[token]`) | `repair-quote.service.ts` | `GET /api/quotes/{token}` + `POST .../accept` + `POST .../decline` | Connected |
| **Customer Quote Invoice** (`/quote/[token]/invoice`) | `repair-quote.service.ts` | `GET /api/quotes/{token}/invoice` (HTML invoice for paid repair) | Connected |
| **Engineer Login** (`/engineer-login`) | `engineer-auth.service.ts` | `POST /api/engineer/login` | Connected |
| **Set Password** (`/set-password`) | `engineer-auth.service.ts` | `GET /api/engineer/verify-token` + `POST /api/engineer/set-password` | Connected |
| **Forgot Password** (`/forgot-password`) | `engineer-auth.service.ts` | `POST /api/engineer/forgot-password` + `POST /api/engineer/reset-password` | Connected |
| **Engineer Dashboard** (`/dashboard`) | `engineer-dashboard.service.ts` | `GET /api/engineer/dashboard` | Connected |
| **Engineer Jobs & Details** (`/dashboard/jobs`, `/dashboard/jobs/[id]`) | `engineer-dashboard.service.ts` | `GET /api/engineer/jobs` + `GET /api/engineer/jobs/{id}` + job lifecycle endpoints | Connected |
| **Engineer Inspection** (`/dashboard/jobs/[id]/inspection`) | `inspection.service.ts` | `GET\|PATCH /api/engineer/jobs/{id}/inspection` + `POST .../checklist` + `PUT .../damp/{view}` + `POST .../media` + `POST .../signature` + `POST .../submit` + `GET .../pdf` | Connected |
| **Repair Quote** (`/dashboard/jobs/[id]/repair-quote`) | `repair-quote.service.ts` | Repair quote creation, items breakdown & video/photo proof submission | Connected |
| **Engineer Repair Booking** (`/dashboard/jobs/[id]/book-repair`) | `repair-quote.service.ts` | `POST /api/engineer/jobs/{id}/repair/book` (Date & time window booking) | Connected |
| **Engineer Schedule** (`/dashboard/schedule`) | `engineer-dashboard.service.ts` | `GET /api/engineer/schedule` + `PUT /api/engineer/schedule` | Connected |
| **Engineer Earnings** (`/dashboard/earnings`) | `engineer-dashboard.service.ts` | `GET /api/engineer/earnings` + payment methods + payout requests | Connected |
| **Engineer Profile** (`/dashboard/profile`) | `engineer-dashboard.service.ts` | `GET /api/engineer/profile` | Connected |
| **Profile Edit** (`/dashboard/profile/edit`) | `engineer-dashboard.service.ts` | `PUT /api/engineer/profile` + `POST /api/engineer/profile/avatar` | Connected |
| **Profile Settings** (`/dashboard/profile/settings`) | `engineer-dashboard.service.ts` | Password change, notification preferences | Connected |
| **Booking Link** (`/dashboard/profile/booking-link`, `/dashboard/booking-link`) | `engineer-dashboard.service.ts` | `GET /api/engineer/booking-link` | Connected |
| **Dashboard Settings** (`/dashboard/settings`) | `engineer-dashboard.service.ts` | Account settings | Connected |

### B. Canonical Service Implementation Example (`training.service.ts`)

```typescript
// src/lib/api/services/training.service.ts
import { apiClient } from "../client";
import { normalizeImageUrl } from "../utils";
import type {
  TrainingHeroContent,
  TrainingBenefitItem,
  TrainingStepItem,
  TrainingBottomCtaContent,
  EngineerTrainingPageData,
  TrainingPageResponse,
} from "@/interface/training";
import {
  TRAINING_HERO,
  TRAINING_BENEFITS,
  TRAINING_STEPS,
  TRAINING_BOTTOM_CTA,
} from "@/constants/training";

const isDev = process.env.NODE_ENV === "development";

export const trainingService = {
  /**
   * Fetches engineer training page content bundle with fallback to local constants.
   */
  async getTrainingPage(): Promise<EngineerTrainingPageData> {
    try {
      const res = await apiClient<TrainingPageResponse>(
        "/content/pages/engineer-training",
        {
          revalidate: isDev ? 0 : 300,
          cache: isDev ? "no-store" : undefined,
          tags: ["cms-page:engineer-training"],
        }
      );

      const page = res.data;
      const sections = page?.sections;
      const rawHero = sections?.hero;
      const rawBenefits = sections?.benefits;
      const rawSteps = sections?.steps;
      const rawBottomCta = sections?.bottom_cta;

      // 1. Hero Section
      const hero: TrainingHeroContent = {
        tag: rawHero?.tag || rawHero?.subtitle || TRAINING_HERO.tag,
        title: rawHero?.title || TRAINING_HERO.title,
        description: rawHero?.description || TRAINING_HERO.description,
        buttonText: rawHero?.button_text || TRAINING_HERO.buttonText,
        buttonHref: rawHero?.button_url || TRAINING_HERO.buttonHref,
        imageSrc: normalizeImageUrl(rawHero?.background_image, TRAINING_HERO.imageSrc),
      };

      // 2. Benefits Highlights Section
      const benefitsTitle = rawBenefits?.title || "Why Join MCS Network?";
      const benefits: readonly TrainingBenefitItem[] =
        Array.isArray(rawBenefits?.items) && rawBenefits.items.length > 0
          ? rawBenefits.items.map((item, idx) => ({
              id: item.id || `benefit-${idx + 1}`,
              title: item.title || "",
              description: item.description || "",
              iconSrc: normalizeImageUrl(
                item.iconSrc,
                TRAINING_BENEFITS[idx]?.iconSrc || "/assets/training/calendar.svg"
              ),
              iconAlt: item.iconAlt || item.title || "Benefit Icon",
            }))
          : TRAINING_BENEFITS;

      // 3. Numbered Progression Steps Section
      const stepsTitle = rawSteps?.title || "How to Get Started";
      const steps: readonly TrainingStepItem[] =
        Array.isArray(rawSteps?.items) && rawSteps.items.length > 0
          ? rawSteps.items.map((item, idx) => ({
              stepNumber: Number(item.stepNumber ?? idx + 1),
              title: item.title || "",
              description: item.description || "",
            }))
          : TRAINING_STEPS;

      // 4. Bottom CTA Banner
      const bottomCta: TrainingBottomCtaContent = {
        title: rawBottomCta?.title || TRAINING_BOTTOM_CTA.title,
        buttonText: rawBottomCta?.button_text || TRAINING_BOTTOM_CTA.buttonText,
        buttonHref: rawBottomCta?.button_url || TRAINING_BOTTOM_CTA.buttonHref,
      };

      return {
        meta: {
          title: page?.meta_title,
          description: page?.meta_description,
        },
        hero,
        benefitsTitle,
        benefits,
        stepsTitle,
        steps,
        bottomCta,
      };
    } catch (err) {
      console.warn(
        "[trainingService] Failed to load /content/pages/engineer-training from backend, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );

      return {
        meta: {
          title: "Engineer Training | MCS Network - Become a Certified Engineer UK",
          description:
            "Train to become a certified motorhome and caravan engineer with MCS Network. Flexible schedule, full training provided, ongoing support, and guaranteed local bookings.",
        },
        hero: TRAINING_HERO,
        benefitsTitle: "Why Join MCS Network?",
        benefits: TRAINING_BENEFITS,
        stepsTitle: "How to Get Started",
        steps: TRAINING_STEPS,
        bottomCta: TRAINING_BOTTOM_CTA,
      };
    }
  },
};
```

### C. Aggregated Service Facade (`src/lib/api/services/index.ts`)

The facade re-exports all domain services and provides a unified `contentService` accessor for CMS page data:

```typescript
// src/lib/api/services/index.ts
export * from "./global.service";
export * from "./homepage.service";
export * from "./about.service";
export * from "./services.service";
export * from "./training.service";
export * from "./contact.service";
export * from "./engineer.service";
export * from "./engineer-auth.service";
export * from "./engineer-dashboard.service";
export * from "./inspection.service";
export * from "./booking.service";
export * from "./legal.service";
export * from "./news.service";
export * from "./reviews.service";

export const contentService = {
  getGlobal: globalService.getGlobal.bind(globalService),
  getHomePage: homepageService.getHomePage.bind(homepageService),
  getAboutPage: aboutService.getAboutPage.bind(aboutService),
  getServicesPage: servicesService.getServicesPage.bind(servicesService),
  getTrainingPage: trainingService.getTrainingPage.bind(trainingService),
};
```

### D. Booking Draft & Stripe Hosted Checkout Service (`booking.service.ts`)

> [!IMPORTANT]
> **Guest Checkout Architecture (No Customer Accounts)**:
> Customers **never** create accounts, log in, or manage persistent profiles. All customer bookings proceed as guest checkouts. Customers receive email updates (booking confirmation with reference number, cancellation, dispatch, invoice), and submit reviews via cryptographically signed single-use invitation tokens (`/review/[token]`).

```typescript
// src/lib/api/services/booking.service.ts
import { apiClient } from "../client";
import type {
  BookingFormData,
  BookingCreationResult,
  ConfirmedBookingDetail,
  BookingServiceOption,
  CoverageCheckResult,
} from "@/interface/booking";

export const bookingService = {
  /**
   * Fetches active services for the booking wizard catalog.
   */
  async getBookingServices(): Promise<BookingServiceOption[]> {
    const res = await apiClient<any[]>("/services", { revalidate: 3600 });
    return res.data || [];
  },

  /**
   * Validates customer UK postcode coverage and eligible engineer dates/slots.
   */
  async checkAvailability(postcode: string): Promise<CoverageCheckResult> {
    const res = await apiClient<CoverageCheckResult>("/booking/check-availability", {
      method: "POST",
      body: { postcode },
    });
    return res.data;
  },

  /**
   * Submits booking draft (customer, vehicle, date/slot, services) to POST /api/bookings.
   * Backend creates Stripe Hosted Checkout session with manual capture pre-auth.
   */
  async createBooking(formData: BookingFormData): Promise<{
    success: boolean;
    data?: BookingCreationResult;
    message?: string;
    errors?: Record<string, string[]>;
  }> {
    const res = await apiClient<BookingCreationResult>("/bookings", {
      method: "POST",
      body: formData,
    });
    return { success: true, data: res.data, message: res.message };
  },

  /**
   * Verifies Stripe Checkout session upon customer return from hosted payment page.
   * Calls POST /api/booking/verify-checkout (?complete=1&ref={ref}&session_id={id}).
   */
  async verifyCheckoutSession(
    sessionId?: string,
    bookingReference?: string
  ): Promise<{
    success: boolean;
    data?: ConfirmedBookingDetail;
    message?: string;
  }> {
    const res = await apiClient<ConfirmedBookingDetail>("/booking/verify-checkout", {
      method: "POST",
      body: { session_id: sessionId, booking_reference: bookingReference },
    });
    return { success: true, data: res.data, message: res.message };
  },

  /**
   * Fetches full customer booking details by reference code via GET /api/bookings/{reference}.
   */
  async getBooking(reference: string): Promise<ConfirmedBookingDetail | null> {
    const res = await apiClient<ConfirmedBookingDetail>(
      `/bookings/${encodeURIComponent(reference)}`,
      { cache: "no-store" }
    );
    return res.data || null;
  },
};
```

### E. Engineer Job Details, Inspection Forms & Reviews

The inspection form is built as a 7-step wizard at `/dashboard/jobs/[id]/inspection` with components
under `src/components/dashboard/inspection/`. The `job-detail-card.tsx` keeps a job summary plus a
**"Start inspection"** action link.

#### Inspection Wizard Architecture

1. **Route**: `src/app/dashboard/jobs/[id]/inspection/page.tsx` with components in
   `src/components/dashboard/inspection/`.
2. **Seven steps:** Details · Checklist · Finalisation · Damp notes · Damp survey · Job proof ·
   Sign-off. Sheet order is the **paper order** and must not be changed.
3. **Response types**: `pass | fail | na | rectified | pending` for `pf_nar` lines,
   `yes | no | pending` for the single `yes_no` line ("No test due to frost"). **R = Rectified.**
   `advisory` is legacy, read-only, and must never be offered in the UI.
4. **Autosave is mandatory.** Debounced `PATCH` (~800ms) plus a `localStorage` mirror keyed by job id,
   wrapped in try/catch, with a visible saved/saving/offline indicator and a queue that flushes on
   reconnect. Engineers work on iPads with patchy signal and the caravan form is 57 lines.
5. **Completion via `POST /api/engineer/jobs/{id}/inspection/submit`**, which returns 422 with
   a **grouped** problem list (`{ groups: [{ label, count, step, section }] }`) rendered as a
   "N things to finish" banner with jump-to-it buttons.
6. **Damp entry loop:** tap the drawing → pin → keypad → value → Next **keeps the keypad open**.
   Coordinates are normalised 0..1; the band is computed server-side and never in the client.
7. **Repair Quote**: `/dashboard/jobs/[id]/repair-quote` with components in
   `src/components/dashboard/repair-quote/`.

#### Current behaviour (until phase 3 ships)

1. Checklists come from the backend API (`item.checklists`), seeded from the service's template
   checkpoints. **Never** fall back to static client-side placeholder lists.
2. Items start `'pending'` and transition to `'pass'` (or `'fail'|'advisory'|'na'`) on interaction,
   persisting immediately via `engineerDashboardService.saveChecklist()`.
3. The job cannot be completed until no item is `'pending'`; the "Mark as Complete" button is
   disabled meanwhile. The backend rejects an incomplete submission with HTTP 422:
   ```json
   {
     "success": false,
     "message": "Please complete all checklist items before completing this job.",
     "pending_count": 3
   }
   ```

3. **Live Customer Reviews vs Awaiting Notice**:
   - The job review is eager-loaded from `item.review` in `JobDetailResource`.
   - **Never** show hardcoded placeholder quotes (e.g. `"Tom was brilliant..."`).
   - If the customer has submitted a review, display genuine rating stars, quote, reviewer name, and date.
   - If the review is pending, display a clean **"Awaiting Customer Review"** notification state.

4. **Public Review Submission Flow**:
   - Public review submission (`POST /api/reviews`) requires a valid booking review invitation token (`token`).
   - If the token is missing or invalid, the backend rejects with validation error `The token field is required.`. Always pass the token through the review submission URL or form payload.

### M. Symmetrical Services Layout & Inspection UI Normalization

1. **Services Dynamic Centering When Reduced (Homepage & Services Hub)**:
   - **Landing Page Carousel (`src/components/homepage/services-carousel.tsx`)**:
     - When fewer services are active or returned from CMS, the flex track dynamically centers cards instead of leaving right-side whitespace:
       - **Desktop (`lg:`)**: `services.length > 0 && services.length < 5` applies `lg:justify-center` (symmetrically centers 1 to 4 cards).
       - **Tablet (`md:`)**: `services.length > 0 && services.length < 3` applies `md:justify-center`.
       - **Mobile**: `services.length === 1` applies `justify-center`.
     - Tablet arrows (`<CarouselPrevious />` / `<CarouselNext />`) only render when items overflow (`services.length > 3`).
     - Mobile pagination dots only render when slides overflow (`services.length > 1`).
   - **Services Hub (`/services`, `src/components/services/services-grid.tsx`)**:
     - **Row 1**: Up to 3 cards. Single remainder card centers with `lg:col-span-1 lg:col-start-2 md:max-w-md md:mx-auto`. 2 cards center with `md:grid-cols-2 max-w-[1140px] mx-auto`.
     - **Row 2**: Cards 4 to 6. When exactly 1 card remains in Row 2 (e.g. 4 services total like "Repairs"), `lg:col-span-1 lg:col-start-2 w-full` positions it squarely in Column 2 (middle) directly below Gas Safety Checks. 2 cards center with `md:grid-cols-2 max-w-[1140px] mx-auto`.
     - **Overflow Rows (7+)**: Follow the same symmetrical remainder rule.

2. **Certified Inspection Wizard Stepper Normalization & Hydration**:
   - Step labels strictly reflect the 7 official inspection sheets:
     `1. Vehicle Details` ➔ `2. Inspection Checklist` ➔ `3. Finalisation & Servicing` ➔ `4. Damp Survey Notes` ➔ `5. Visual Damp Survey` ➔ `6. Photo Evidence` ➔ `7. Sign-Off & Submission`.
   - In `ObservationRows` (`src/components/dashboard/inspection/observation-rows.tsx`), observation entries are defensively initialized and normalized (`r.text ?? ""`) to prevent `TypeError: Cannot read properties of null (reading 'trim')`.
   - In `EngineerSidebar` (`src/components/dashboard/engineer-sidebar.tsx`), initials and name badges utilize `suppressHydrationWarning` to eliminate server/client SSR hydration mismatch errors (`NA` vs `CE`).

3. **High-Contrast Brand Color Compliance**:
   - Replaced non-brand purple buttons with brand emerald (`bg-emerald-600 hover:bg-emerald-500`).
   - All green buttons guaranteed high-contrast white text (`text-white`), eliminating illegible dark text on dark green backgrounds.


---

## 6. Authentication & Sanctum Token Management

MCS Network authenticates engineers using Laravel Sanctum Personal Access Tokens (`role:engineer`). (Note: Customers do not authenticate; guest flow only).

### Current Frontend Implementation (`src/lib/auth/cookies.ts` + `EngineerAuthProvider`)
In the current client-side architecture:
- Token cookie name: `engineer_token`
- Token stored via `setEngineerToken(token)` upon login (`POST /api/engineer/login`) or first-time setup (`POST /api/engineer/set-password`).
- Read by client components and services via `getEngineerToken()`.
- Hydrated into `EngineerAuthContext` (`src/context/engineer-auth-context.tsx`) on app load.
- Injected into requests as `Authorization: Bearer ${token}`.

### Target Server-Side HttpOnly Pattern (`src/lib/api/auth.ts`)
For enhanced XSS protection, the planned target architecture routes auth through Server Actions / Next.js Route Handlers with secure HTTP-only cookies:

```typescript
// src/lib/api/auth.ts
import { cookies } from "next/headers";

const TOKEN_COOKIE_NAME = "engineer_token";

export async function getAuthToken(): Promise<string | undefined> {
  const cookieStore = await cookies();
  return cookieStore.get(TOKEN_COOKIE_NAME)?.value;
}

export async function setAuthToken(token: string, maxAge = 60 * 60 * 24 * 7): Promise<void> {
  const cookieStore = await cookies();
  cookieStore.set(TOKEN_COOKIE_NAME, token, {
    httpOnly: true,
    secure: process.env.NODE_ENV === "production",
    sameSite: "lax",
    path: "/",
    maxAge,
  });
}

export async function removeAuthToken(): Promise<void> {
  const cookieStore = await cookies();
  cookieStore.delete(TOKEN_COOKIE_NAME);
}
```

---

## 7. Form Integration Pattern with React Hook Form + Zod

Here is how a client form submits data, handles loading states, displays toast notifications, and binds backend 422 errors automatically:

```tsx
"use client";

import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import * as z from "zod";
import { toast } from "sonner";
import { applyServerErrors, ApiError } from "@/lib/api/errors";
import { contactService } from "@/lib/api/services/contact.service";

const contactSchema = z.object({
  name: z.string().min(2, "Name is required"),
  email: z.string().email("Invalid email address"),
  phone: z.string().min(6, "Valid phone number is required"),
  message: z.string().min(10, "Message must be at least 10 characters"),
});

type ContactFormData = z.infer<typeof contactSchema>;

export function ContactForm() {
  const [submitting, setSubmitting] = useState(false);

  const {
    register,
    handleSubmit,
    setError,
    reset,
    formState: { errors },
  } = useForm<ContactFormData>({
    resolver: zodResolver(contactSchema),
  });

  const onSubmit = async (data: ContactFormData) => {
    setSubmitting(true);
    try {
      const res = await contactService.submitInquiry(data);
      toast.success(res.message || "Your inquiry has been submitted successfully!");
      reset();
    } catch (err) {
      if (!applyServerErrors(err, setError)) {
        toast.error(err instanceof ApiError ? err.message : "Failed to submit form. Please try again.");
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
      <div>
        <input {...register("name")} placeholder="Your name" className="input" />
        {errors.name && <p className="text-sm text-red-500">{errors.name.message}</p>}
      </div>

      <div>
        <input {...register("email")} type="email" placeholder="Your email" className="input" />
        {errors.email && <p className="text-sm text-red-500">{errors.email.message}</p>}
      </div>

      <div>
        <textarea {...register("message")} placeholder="How can we help?" className="textarea" />
        {errors.message && <p className="text-sm text-red-500">{errors.message.message}</p>}
      </div>

      <button type="submit" disabled={submitting} className="btn-primary">
        {submitting ? "Sending..." : "Submit Inquiry"}
      </button>
    </form>
  );
}
```

---

## 8. On-Demand Cache Revalidation (Route Handler)

The Next.js 16 App Router handles on-demand ISR cache purges at `src/app/api/revalidate/route.ts`, triggered by Laravel's `FrontendRevalidationService`:

```typescript
// src/app/api/revalidate/route.ts
import { NextRequest, NextResponse } from "next/server";
import { revalidatePath, revalidateTag } from "next/cache";

export async function POST(request: NextRequest) {
  const { searchParams } = new URL(request.url);

  // Accept secret via query parameter, custom header, or Authorization header
  const rawProvidedSecret =
    searchParams.get("secret") ||
    request.headers.get("x-revalidate-secret") ||
    request.headers.get("authorization")?.replace(/^Bearer\s+/i, "");

  const providedSecret = rawProvidedSecret?.trim().replace(/^["']|["']$/g, "");
  const envSecret = process.env.REVALIDATE_SECRET?.trim().replace(/^["']|["']$/g, "");
  const defaultSecret = "mcs-network-revalidate-secret";

  const isAuthorized =
    Boolean(providedSecret) &&
    (providedSecret === defaultSecret ||
      (Boolean(envSecret) && providedSecret === envSecret));

  if (!isAuthorized) {
    return NextResponse.json({ message: "Invalid secret" }, { status: 401 });
  }

  // Support reading tag/path from JSON body or URL parameters
  let body: Record<string, unknown> = {};
  try {
    body = (await request.json()) as Record<string, unknown>;
  } catch {
    // Body is not JSON or empty; searchParams take precedence
  }

  const tag = (searchParams.get("tag") || body?.tag) as string | undefined;
  const path = (searchParams.get("path") || body?.path) as string | undefined;

  try {
    if (tag) {
      // Next.js 16 requires CacheLifeConfig { expire: 0 } for immediate tag expiration
      revalidateTag(tag, { expire: 0 });

      // Automatically cascade-purge related route paths for high-frequency tags
      if (tag === "services:booking" || tag === "cms-page:services") {
        revalidatePath("/services", "page");
        revalidatePath("/booking", "page");
        revalidatePath("/", "page");
      } else if (tag.startsWith("news-")) {
        revalidatePath("/news", "page");
        revalidatePath("/", "page");
      } else if (tag.startsWith("reviews:")) {
        revalidatePath("/reviews", "page");
        revalidatePath("/", "page");
      }

      return NextResponse.json({ revalidated: true, tag, now: Date.now() });
    }

    if (path) {
      revalidatePath(path, "page");
      return NextResponse.json({ revalidated: true, path, now: Date.now() });
    }

    // Default: flush all standard platform tags & routes
    revalidateTag("news-articles", { expire: 0 });
    revalidateTag("news-featured", { expire: 0 });
    revalidateTag("news-categories", { expire: 0 });
    revalidateTag("services:booking", { expire: 0 });
    revalidateTag("cms-page:services", { expire: 0 });
    revalidateTag("reviews:public", { expire: 0 });

    revalidatePath("/news", "page");
    revalidatePath("/news/[slug]", "page");
    revalidatePath("/services", "page");
    revalidatePath("/booking", "page");
    revalidatePath("/reviews", "page");
    revalidatePath("/", "page");

    return NextResponse.json({
      revalidated: true,
      message: "All caches and pages revalidated successfully.",
      now: Date.now(),
    });
  } catch (err) {
    console.error("[revalidate] Error:", err);
    return NextResponse.json(
      {
        revalidated: false,
        message: err instanceof Error ? err.message : "Revalidation error",
      },
      { status: 500 }
    );
  }
}

export async function GET(request: NextRequest) {
  return POST(request);
}
```

### Key Revalidation Rules
1. **Internal Loopback URL**: On production VPS, Laravel's `.env` must set `FRONTEND_URL=http://localhost:3000` so purge requests hit the local Next.js node instance directly without passing through public Nginx or edge caches.
2. **Next.js 16 `{ expire: 0 }` Requirement**: `revalidateTag(tag, { expire: 0 })` must include the second argument in Next.js 16 to trigger instant tag invalidation. Calling `revalidateTag` without arguments causes TypeScript compilation errors and deprecation warnings.
3. **Route Path Cascades**: Purging cache tags (e.g. `services:booking`) invalidates `fetch` cache entries, but rendered static pages (`/services`, `/booking`, `/`) must also have their page path purged via `revalidatePath(path, 'page')`.

---

## 9. Media & Upload Handling (Next.js 16 + Laravel Storage)

When admins upload images from the Laravel admin panel (`/admin/content/pages/*`), files are saved to `mcs_backend/storage/app/public/content/` and referenced via URLs like `http://localhost:8000/storage/content/filename.jpg`.

### A. Next.js 16 Image Configuration (`next.config.ts`)
Next.js 16 introduces strict SSRF protection in `next/image` (`fetchExternalImage`). Any upstream URL resolving to a private IP (`127.0.0.1`, `localhost`) throws `ImageError(400, '"url" parameter is not allowed')` unless `dangerouslyAllowLocalIP: true` is configured.

```typescript
// next.config.ts
import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  images: {
    // REQUIRED for Next.js 16 to fetch upstream images from local/private IPs
    dangerouslyAllowLocalIP: true,
    remotePatterns: [
      {
        protocol: "http",
        hostname: "localhost",
        port: "8000",
        pathname: "/**",
      },
      {
        protocol: "http",
        hostname: "127.0.0.1",
        port: "8000",
        pathname: "/**",
      },
      {
        protocol: "http",
        hostname: "localhost",
        pathname: "/**",
      },
      {
        protocol: "http",
        hostname: "127.0.0.1",
        pathname: "/**",
      },
      {
        protocol: "https",
        hostname: "**",
      },
      {
        protocol: "http",
        hostname: "**",
      },
    ],
  },
  // Reverse proxy /storage requests directly to Laravel backend
  async rewrites() {
    return [
      {
        source: "/storage/:path*",
        destination: `${process.env.API_INTERNAL_URL?.replace(/\/api\/?$/, "") || "http://127.0.0.1:8000"}/storage/:path*`,
      },
    ];
  },
};

export default nextConfig;
```

> [!IMPORTANT]
> When modifying `next.config.ts`, restart the Next.js dev server (`bun run dev` or `next dev --webpack`). Next.js parses `next.config.ts` into memory at process boot and will not apply image optimization or rewrite rule changes without a restart.

---

### B. Asset Normalization Utility (`normalizeImageUrl`)
Backend CMS seeders and upload handlers return full absolute URLs (e.g. `http://localhost:8000/storage/content/foo.jpg` or `http://localhost:8000/images/foo.png`). To avoid cross-origin issues and allow Next.js rewrites to serve images cleanly:

```typescript
// src/lib/api/services/content.service.ts

/**
 * Normalizes asset URLs from backend:
 * - Converts http://localhost:8000/images/... -> /images/... (served from frontend public/images)
 * - Converts http://localhost:8000/storage/... -> /storage/... (proxied to backend storage via rewrite)
 * - Converts http://localhost:8000/assets/... -> /assets/...
 */
export function normalizeImageUrl(url?: string): string {
  if (!url) return "";
  const trimmed = url.trim();
  return trimmed
    .replace(/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?\/images\//i, "/images/")
    .replace(/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?\/storage\//i, "/storage/")
    .replace(/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?\/assets\//i, "/assets/");
}
```

---

### C. Laravel Storage Symlink Requirement
Laravel uploads files to `storage/app/public/content/`. For the web server to serve these files at `/storage/...`:
```bash
cd mcs_backend
php artisan storage:link
# Verifies: public/storage -> storage/app/public
```

---

### D. Dual-Viewport Background Image Schema
The CMS schema supports separate images for desktop and mobile:
- `background_image`: Full-bleed desktop hero visual (rendered via `<Image fill className="object-cover object-right" priority />`).
- `mobile_background_image`: Dedicated mobile vehicle visual (rendered on `< lg` screens).
- Fallback pattern in presentation components:
  ```typescript
  const mobileImageSrc = content.mobileBackgroundImage || content.backgroundImage;
  ```

---

## 10. Troubleshooting Guide

| Issue | Root Cause | Solution |
| :--- | :--- | :--- |
| `400 Bad Request: "url" parameter is not allowed` | Next.js 16 SSRF check blocks private IPs (`127.0.0.1`, `localhost`) in `fetchExternalImage`. | Add `images.dangerouslyAllowLocalIP: true` in `next.config.ts` and restart the Next dev server. |
| Port 8000 images fail Next Image validation | `remotePatterns` omitted `port: "8000"`. (Next.js defaults `port` to empty string if unspecified). | Add explicit `port: "8000"` to both `localhost` and `127.0.0.1` remote patterns. |
| Uploaded image returns 404 from backend | `php artisan storage:link` missing or pointed to incorrect directory. | Run `php artisan storage:link` inside `mcs_backend`. |
| Admin updates not reflecting (401 Invalid Secret) | Secret mismatch or formatting issue between Laravel and Next.js `/api/revalidate`. | Ensure `REVALIDATE_SECRET=mcs-network-revalidate-secret` in both `.env` files. In `/api/revalidate/route.ts`, secret is normalized and accepts either configured env secret or default token. |
| Revalidation fails with 502 Bad Gateway on VPS | Laravel's `FRONTEND_URL` was pointing to public domain (`https://mcsnetwork.co.uk`) instead of local Node port. | In Laravel `.env`, set `FRONTEND_URL=http://localhost:3000` so purge requests communicate directly via localhost loopback without hair-pinning through public Nginx. |
| Inspection form displays wrong title | Title was resolved by service instead of vehicle type. | Caravan inspections must display `"Caravan Service & Damp Report"` (57 items); Motorhome inspections display `"Habitation Service & Damp Report"` (43 items), resolved strictly by `vehicle.vehicle_type`. |
| Engineer cannot start job (HTTP 422) | Job appointment date is in the future (`preferred_date > today`). | Verify booking `preferred_date`. The backend restricts engineers from starting jobs before the scheduled date (`preferred_date <= today`). |
| Turbopack PostCSS worker panics on Mac | Known Turbopack IPC worker crash with `@tailwindcss/postcss`. | Use `next dev --webpack` as the `dev` script in `package.json`. |

---

## 11. Implementation Checklist

When integrating any endpoint into the Next.js frontend:
- [ ] **Governance Guardrail**: NEVER auto-deploy or merge branches into `main` without explicit command from the user.
- [ ] Define the TypeScript interface in `src/interface/*.ts` matching backend JSON response.
- [ ] Add the service method inside `src/lib/api/services/<domain>.service.ts`.
- [ ] Pass all returned image/media URLs through `normalizeImageUrl()`.
- [ ] Verify `next.config.ts` includes `dangerouslyAllowLocalIP: true` and the `/storage/:path*` rewrite.
- [ ] If fetching in a Server Component (RSC), provide cache tag `next: { tags: [...] }` and a safe fallback to `src/constants/*`.
- [ ] If submitting a form (mutation), use Zod validation and connect `applyServerErrors(err, setError)`.
- [ ] Verify that HTTP 401, 403, 422, and 500 error scenarios do not result in blank page crashes.
- [ ] Ensure on-demand revalidation route `/api/revalidate` is compatible with Next.js 16 (`revalidateTag(tag, { expire: 0 })`).
- [ ] Never blindly retry POST/PUT/DELETE requests.
- [ ] Never place monolithic `"use server"` on universal fetch wrappers.

---

## 12. Stripe Hosted Checkout Integration Architecture

MCS Network uses **Stripe Hosted Checkout** with **manual capture pre-authorization** (`capture_method: 'manual'`) for online bookings:

### Architecture Principles:
1. **Zero Client SDK Footprint:**
   - The frontend does not load `@stripe/stripe-js` or `@stripe/react-stripe-js`.
   - `NEXT_PUBLIC_STRIPE_PUBLISHABLE_KEY` is not required on the client side.
   - All session creation, pricing, tax, line items, and security rules live on the Laravel backend.
2. **Booking Flow & Redirection:**
   - At Step 6 of the booking wizard, user reviews their service details and clicks **"Authorize Booking with Stripe"**.
   - Frontend calls `POST /api/bookings` with `BookingFormData`.
   - Backend creates `\Stripe\Checkout\Session` with line items and `payment_intent_data.capture_method = 'manual'`.
   - Backend returns:
     ```json
     {
       "success": true,
       "data": {
         "booking": { "id": 12, "reference": "MCS-20261006-A1B2", "total_amount": 149.00 },
         "payment": {
           "payment_url": "https://checkout.stripe.com/c/pay/cs_test_...",
           "session_id": "cs_test_..."
         }
       }
     }
     ```
   - Frontend immediately redirects: `window.location.href = res.data.payment.payment_url`.
3. **Customer Return & Verification:**
   - **Success Return:** Stripe redirects to `/booking?complete=1&ref={ref}&session_id={CHECKOUT_SESSION_ID}`.
     - `BookingWizard` calls `bookingService.verifyCheckoutSession(sessionId, ref)`.
     - Backend verifies the session with Stripe, marks the `Payment` ledger and `Booking` as `authorized` and `confirmed`, and sends `BookingConfirmedMail`.
     - Frontend renders `<BookingConfirmationModal />` with reference code and recap.
   - **Cancel Return:** Stripe redirects to `/booking?cancelled=1&ref={ref}`.
     - `BookingWizard` preserves entered data, sets `currentStep(6)`, and informs the user via toast.
4. **Pre-Authorization Card Hold Lifecycle:**
   - Booking: £X pre-authorized and held on customer's card (0 immediate transfer).
   - Job Completed: Certified engineer marks job completed -> backend captures authorized funds (`POST /api/engineer/jobs/{id}/complete`).
   - Booking Cancelled: Customer/Admin cancels booking -> backend releases uncaptured pre-auth hold (`POST /api/booking/cancel` or admin cancel).
   - Expiration & Scheduler: Scheduled task `bookings:expire-pending --minutes=30` auto-cancels abandoned pending drafts every 15 minutes, and logs warnings for holds older than 6 days approaching Stripe's 7-day authorization window.
5. **Testing & Live Reminder:**
   - In test mode, Stripe test card numbers (e.g. `4242 4242 4242 4242`) can be entered on the hosted Checkout page.
   - Real card testing should be done when live keys are provisioned before production launch.



