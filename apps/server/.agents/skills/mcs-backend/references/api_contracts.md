# MCS Network Backend — API Contracts Reference

This document maps all public and admin content API endpoints, their methods, query parameters, and output contracts.

---

## 1. Public Content Endpoints

### `GET /api/content/pages`
- **Controller**: `App\Http\Controllers\Api\Public\PageContentController@index`
- **Description**: Returns all active published pages.
- **Response Structure**:
```json
{
  "success": true,
  "message": "Pages retrieved successfully.",
  "data": [
    {
      "id": 1,
      "slug": "home",
      "name": "Landing Page (Homepage)",
      "is_dynamic": false,
      "show_in_footer": false,
      "meta_title": "...",
      "meta_description": "...",
      "updated_at": "..."
    }
  ]
}
```

### `GET /api/content/pages/{slug}`
- **Controller**: `App\Http\Controllers\Api\Public\PageContentController@show`
- **Description**: Returns a complete page bundle including its active sections mapped by `section_key`.
- **Response Structure**:
```json
{
  "success": true,
  "message": "Content for page 'home' retrieved successfully.",
  "data": {
    "page": {
      "id": 1,
      "slug": "home",
      "name": "Landing Page (Homepage)",
      "title": "Landing Page (Homepage)",
      "tag": "LEGAL",
      "subtitle": "...",
      "content": "...",
      "bodyHtml": "...",
      "lastUpdated": "October 03, 2026",
      "is_dynamic": false,
      "show_in_footer": false,
      "meta_title": "...",
      "meta_description": "...",
      "updated_at": "..."
    },
    "sections": {
      "hero": { ... },
      "features_strip": { ... },
      "services": { ... },
      "why_choose": { ... },
      "training_cta": { ... }
    }
  }
}
```

### `GET /api/content/pages/{slug}/sections/{sectionKey}`
- **Controller**: `App\Http\Controllers\Api\Public\PageContentController@section`
- **Description**: Returns a single active section from a page with all transformed camelCase and interface properties.

### `GET /api/content/global`
- **Controller**: `App\Http\Controllers\Api\Public\PageContentController@global`
- **Description**: Returns the global layout payload for header and footer.
- **Response Structure**:
```json
{
  "success": true,
  "message": "Global layout configuration retrieved successfully.",
  "data": {
    "header": {
      "logo_url": "/assets/logo.svg",
      "alt_text": "MCS Network"
    },
    "footer": {
      "footer_logo": "/assets/logo-white.svg",
      "short_description": "...",
      "description": "...",
      "copyright_text": "© 2026 MCS Network. All rights reserved.",
      "copyright": "© 2026 MCS Network. All rights reserved.",
      "services": [
        { "label": "Habitation Checks & Caravan Servicing", "href": "/services#habitation", "url": "/services#habitation" }
      ],
      "servicesLinks": {
        "title": "Services",
        "links": [ ... ]
      },
      "quickLinks": {
        "title": "Quick Links",
        "links": [
          { "label": "Home", "href": "/", "url": "/" },
          { "label": "About Us", "href": "/about-us", "url": "/about-us" },
          { "label": "Services", "href": "/services", "url": "/services" },
          { "label": "Engineer Training", "href": "/engineer-training", "url": "/engineer-training" },
          { "label": "News", "href": "/news", "url": "/news" },
          { "label": "Contact", "href": "/contact", "url": "/contact" }
        ]
      },
      "contact": {
        "title": "Contact Us",
        "phone": "0333 123 4567",
        "email": "info@mcsnetwork.co.uk",
        "coverage": "Nationwide UK Service"
      },
      "contactInfo": {
        "title": "Contact Us",
        "phone": "0333 123 4567",
        "email": "info@mcsnetwork.co.uk",
        "coverage": "Nationwide UK Service"
      },
      "dynamic_pages": [
        { "id": 1, "title": "Terms & Services", "label": "Terms & Services", "slug": "terms-and-services", "href": "/terms-and-services", "url": "/terms-and-services" }
      ],
      "legalLinks": [ ... ]
    }
  }
}
```

---

## 2. Admin Web Routes

| Method | URI | Controller Action |
| :--- | :--- | :--- |
| `GET` | `/admin/content` | `AdminPageContentWebController@index` |
| `POST`| `/admin/content` | `AdminPageContentWebController@store` |
| `GET` | `/admin/content/{slug}` | `AdminPageContentWebController@edit` |
| `PUT` | `/admin/content/{slug}` | `AdminPageContentWebController@update` |
| `DELETE` | `/admin/content/{slug}` | `AdminPageContentWebController@destroy` |
| `POST`| `/admin/content/upload` | `AdminPageContentWebController@uploadMedia` |

---

## 3. Engineer Dashboard & Job Endpoints

Require Sanctum Bearer token for authenticated engineer (`role:engineer`).

### Dashboard & Profile

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/engineer/dashboard` | `EngineerDashboardController@index` | Overview metrics, earnings, completion stats, action required items |
| `GET` | `/api/engineer/me` | `EngineerAuthController@me` | Hydrates engineer profile into React context |
| `GET` | `/api/engineer/profile` | `EngineerProfileController@show` | Full profile with bio, qualifications, service radius |
| `PUT` | `/api/engineer/profile` | `EngineerProfileController@update` | Update profile fields |
| `POST` | `/api/engineer/profile/avatar` | `EngineerProfileController@uploadAvatar` | Upload profile photo |
| `PUT` | `/api/engineer/availability` | `EngineerProfileController@toggleAvailability` | Toggle live availability for emergency callouts |
| `GET` | `/api/engineer/booking-link` | `EngineerProfileController@bookingLink` | Custom booking URL + QR code data |
| `GET` | `/api/engineer/schedule` | `EngineerScheduleController@show` | 7-day working schedule |
| `PUT` | `/api/engineer/schedule` | `EngineerScheduleController@update` | Update schedule (per-day is_working, start_time, end_time) |
| `POST` | `/api/engineer/change-password` | `EngineerAuthController@changePassword` | Change current password |

### Jobs Lifecycle

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/engineer/jobs` | `EngineerJobController@index` | Lists assigned jobs (active, upcoming, completed) |
| `GET` | `/api/engineer/jobs/{id}` | `EngineerJobController@show` | Full job details, customer info, checklist items, and customer review |
| `POST` | `/api/engineer/jobs/{id}/accept` | `EngineerJobController@accept` | Accept dispatched job offer |
| `POST` | `/api/engineer/jobs/{id}/decline` | `EngineerJobController@decline` | Decline dispatched job with optional reason |
| `POST` | `/api/engineer/jobs/{id}/start` | `EngineerJobController@start` | Start job (sets status `in_progress`) |
| `POST` | `/api/engineer/jobs/{id}/checklist` | `EngineerJobController@saveChecklist` | **Deprecated** — shim kept for one release |
| `POST` | `/api/engineer/jobs/{id}/complete` | `EngineerJobController@complete` | Marks job complete; being replaced by `.../inspection/submit` |
| `POST` | `/api/engineer/jobs/{id}/photos` | `EngineerJobController@uploadPhoto` | Upload proof-of-work photo |
| `DELETE` | `/api/engineer/jobs/{id}/photos/{photoId}` | `EngineerJobController@deletePhoto` | Remove uploaded photo |

### Inspection Form Endpoints (Built — phases 2–7 tested)

Replaces the dynamic per-service checklist. Authoritative spec:
[INSPECTION_BUILD_SPEC.md](../../../../INSPECTION_BUILD_SPEC.md) §7.3–§7.4 for exact payloads.

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/engineer/jobs/{id}/inspection` | `EngineerInspectionController@show` | Form template (sections, items, bands, views, icons, disclaimers) + saved answers |
| `PATCH` | `/api/engineer/jobs/{id}/inspection` | `EngineerInspectionController@update` | Partial autosave of header, finalisation and damp fields. Returns `{ saved_at }` |
| `POST` | `/api/engineer/jobs/{id}/inspection/checklist` | `EngineerInspectionController@saveChecklist` | Bulk upsert by `inspection_item_id`. `pf_nar`: `pass\|fail\|na\|rectified`; `yes_no`: `yes\|no` |
| `POST` | `/api/engineer/jobs/{id}/inspection/checklist/{itemId}/photo` | `EngineerInspectionController@uploadItemPhoto` | Photo attached to a failed line |
| `PUT` | `/api/engineer/jobs/{id}/inspection/damp/{view}` | `EngineerInspectionController@saveDampView` | Replaces readings + icons for one view. **Band computed server-side**; coordinates normalised 0..1 |
| `POST` | `/api/engineer/jobs/{id}/inspection/media` | `EngineerInspectionController@uploadMedia` | Proof video or photo (`media_type`) |
| `DELETE` | `/api/engineer/jobs/{id}/inspection/media/{mediaId}` | `EngineerInspectionController@deleteMedia` | Removes a proof item |
| `POST` | `/api/engineer/jobs/{id}/inspection/signature` | `EngineerInspectionController@saveSignature` | `engineer` or `customer` signature PNG. `mcs` role reserved, unused |
| `POST` | `/api/engineer/jobs/{id}/inspection/submit` | `EngineerInspectionController@submit` | Runs the 10-rule gate. 422 returns grouped problems; 200 delegates to the existing `complete()` logic (Stripe capture, earnings, review token all unchanged) |

### Earnings & Payouts

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/engineer/earnings` | `EngineerEarningsController@index` | Balance cards (available, pending, paid) + transaction ledger |
| `GET` | `/api/engineer/payment-methods` | `EngineerEarningsController@paymentMethods` | Saved UK bank accounts |
| `POST` | `/api/engineer/payment-methods` | `EngineerEarningsController@storePaymentMethod` | Add bank account (sort code + account number) |
| `DELETE` | `/api/engineer/payment-methods/{id}` | `EngineerEarningsController@deletePaymentMethod` | Remove saved bank account |
| `GET` | `/api/engineer/payouts` | `EngineerEarningsController@payouts` | Payout request history |
| `POST` | `/api/engineer/payouts/request` | `EngineerEarningsController@requestPayout` | Submit withdrawal against available balance |

---

## 4. Admin REST API Endpoints

Require Sanctum Bearer token with `role:admin`.

### Admin Overview & Settings

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/admin/overview` | `AdminOverviewController@index` | Platform KPIs: revenue, bookings, jobs, payouts |
| `GET` | `/api/admin/settings` | `AdminSettingController@index` | Platform settings (commission %, min payout, contact) |
| `PUT` | `/api/admin/settings` | `AdminSettingController@update` | Update platform settings |

### Admin Bookings

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/admin/bookings` | `AdminBookingController@index` | Paginated bookings with status filter |
| `GET` | `/api/admin/bookings/{id}` | `AdminBookingController@show` | Full booking detail with job, payment, vehicle |
| `POST` | `/api/admin/bookings/{id}/assign-engineer` | `AdminBookingController@assignEngineer` | Dispatch/assign engineer to booking |
| `POST` | `/api/admin/bookings/{id}/cancel` | `AdminBookingController@cancel` | Cancel booking + void Stripe hold |
| `POST` | `/api/admin/bookings/{id}/refund` | `AdminBookingController@refund` | Full/partial refund of captured payment |

### Admin Engineers & Jobs

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/admin/engineers` | `AdminEngineerController@index` | Engineer directory with ratings & stats |
| `GET` | `/api/admin/engineers/{id}` | `AdminEngineerController@show` | Full engineer profile & history |
| `PUT` | `/api/admin/engineers/{id}` | `AdminEngineerController@update` | Update engineer status (activate/suspend) |
| `GET` | `/api/admin/jobs` | `AdminJobController@index` | All jobs with status filter |
| `GET` | `/api/admin/jobs/{id}` | `AdminJobController@show` | Job detail with inspection data |
| `GET` | `/api/admin/jobs/{id}/inspection` | `AdminJobController@inspection` | Read-only inspection report viewer |

### Admin Applications & Payouts

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/admin/applications` | `AdminApplicationController@index` | Pending partner applications |
| `GET` | `/api/admin/applications/{id}` | `AdminApplicationController@show` | Application detail with certificates |
| `POST` | `/api/admin/applications/{id}/approve` | `AdminApplicationController@approve` | 1-click approve → creates User + Engineer + sends welcome email |
| `POST` | `/api/admin/applications/{id}/reject` | `AdminApplicationController@reject` | Reject with reason |
| `GET` | `/api/admin/payouts` | `AdminPayoutController@index` | Payout request queue |
| `GET` | `/api/admin/payouts/{id}` | `AdminPayoutController@show` | Payout detail with bank info |
| `POST` | `/api/admin/payouts/{id}/approve` | `AdminPayoutController@approve` | Mark transfer sent |
| `POST` | `/api/admin/payouts/{id}/reject` | `AdminPayoutController@reject` | Reject + refund to available balance |

### Admin Services (6 fixed, no create/delete)

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/admin/services` | `AdminServiceController@index` | List all 6 system services |
| `GET` | `/api/admin/services/{id}` | `AdminServiceController@show` | Service detail |
| `PUT` | `/api/admin/services/{id}` | `AdminServiceController@update` | Update copy, price, duration, image, is_active only |

### Admin Content, News & Reviews

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/admin/content/pages` | `AdminPageContentController@index` | List CMS pages |
| `GET` | `/api/admin/content/pages/{slug}` | `AdminPageContentController@show` | Page with sections |
| `PUT` | `/api/admin/content/pages/{slug}` | `AdminPageContentController@update` | Update page content & sections |
| `GET` | `/api/admin/articles` | `AdminArticleController@index` | News articles list |
| `POST` | `/api/admin/articles` | `AdminArticleController@store` | Create article |
| `PUT` | `/api/admin/articles/{id}` | `AdminArticleController@update` | Update article |
| `DELETE` | `/api/admin/articles/{id}` | `AdminArticleController@destroy` | Delete article |
| `GET` | `/api/admin/reviews` | `AdminReviewController@index` | All reviews with moderation status |
| `PUT` | `/api/admin/reviews/{id}` | `AdminReviewController@update` | Toggle review visibility |
| `GET` | `/api/admin/contacts` | `AdminInquiryController@index` | Contact form submissions |
| `PUT` | `/api/admin/contacts/{id}` | `AdminInquiryController@update` | Mark inquiry resolved |
| `GET` | `/api/admin/subscribers` | `AdminInquiryController@subscribers` | Newsletter subscriber list |

---

## 5. Public Review Endpoints

| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/reviews` | `Public\ReviewController@index` | Returns published customer reviews for public display |
| `POST` | `/api/reviews` | `Public\ReviewController@store` | Submits customer review. Requires valid booking `token`, `rating`, and `comment` |


