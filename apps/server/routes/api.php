<?php

use App\Http\Controllers\Api\Auth\AdminAuthController;
use App\Http\Controllers\Api\Auth\EngineerAuthController;
use App\Http\Controllers\Api\Booking\BookingAvailabilityController;
use App\Http\Controllers\Api\Booking\BookingController;
use App\Http\Controllers\Api\Engineer\EngineerDashboardController;
use App\Http\Controllers\Api\Engineer\EngineerEarningsController;
use App\Http\Controllers\Api\Engineer\EngineerInspectionController;
use App\Http\Controllers\Api\Engineer\EngineerJobController;
use App\Http\Controllers\Api\Engineer\EngineerProfileController;
use App\Http\Controllers\Api\Engineer\EngineerScheduleController;
use App\Http\Controllers\Api\Public\ArticleController;
use App\Http\Controllers\Api\Public\ContactController;
use App\Http\Controllers\Api\Public\NewsletterController;
use App\Http\Controllers\Api\Public\ReviewController;
use App\Http\Controllers\Api\Public\ServiceController;
use App\Http\Controllers\Api\Webhooks\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes for MCS Network
|--------------------------------------------------------------------------
*/

// Health Check
$healthHandler = function () {
    $isProduction = config('app.env') === 'production';
    $debugEnabled = (bool) config('app.debug');

    $payload = [
        'success' => true,
        'message' => 'MCS Network API is running',
        'app' => config('app.name'),
        'environment' => config('app.env'),
        'timestamp' => now()->toIso8601String(),
    ];

    if ($isProduction && $debugEnabled) {
        $payload['security_warning'] = 'CRITICAL: APP_DEBUG is enabled in production environment.';
    }

    return response()->json($payload);
};
Route::get('/health', $healthHandler);
Route::get('/health-check', $healthHandler);

// Swagger Specification JSON & Documentation Redirect
Route::get('/docs.json', function () {
    $path = base_path('docs/api-spec.json');
    if (!file_exists($path)) {
        abort(404, 'API specification not found.');
    }
    return response()->file($path, [
        'Content-Type' => 'application/json',
        'Access-Control-Allow-Origin' => '*',
    ]);
});
Route::get('/documentation', function () {
    return redirect('/docs');
});

// ==========================================
// Public Marketing & Content Routes
// ==========================================
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{slug}', [ServiceController::class, 'show']);

Route::get('/news', [ArticleController::class, 'index']);
Route::get('/news/categories', [ArticleController::class, 'categories']);
Route::get('/news/featured', [ArticleController::class, 'featured']);
Route::get('/news/{slug}', [ArticleController::class, 'show']);

Route::get('/postcode-lookup', [\App\Http\Controllers\Api\Public\PostcodeLookupController::class, 'lookup'])->middleware('throttle:60,1');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:public-write');
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->middleware('throttle:public-write');
Route::match(['GET', 'POST'], '/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe']);

// Dynamic Page Content (CMS) Routes for Frontend
Route::get('/content/pages', [\App\Http\Controllers\Api\Public\PageContentController::class, 'index']);
Route::get('/content/global', [\App\Http\Controllers\Api\Public\PageContentController::class, 'global']);
Route::get('/content/pages/{slug}', [\App\Http\Controllers\Api\Public\PageContentController::class, 'show']);
Route::get('/content/pages/{slug}/sections/{sectionKey}', [\App\Http\Controllers\Api\Public\PageContentController::class, 'section']);

// Reusable Repeater Library (Public)
Route::get('/repeaters', [\App\Http\Controllers\Api\Public\ContentCollectionPublicController::class, 'index']);
Route::get('/repeaters/{key}', [\App\Http\Controllers\Api\Public\ContentCollectionPublicController::class, 'show']);
Route::get('/content/collections', [\App\Http\Controllers\Api\Public\ContentCollectionPublicController::class, 'index']);
Route::get('/content/collections/{key}', [\App\Http\Controllers\Api\Public\ContentCollectionPublicController::class, 'show']);

// Direct page content slug alias (e.g. /api/content/home, /api/content/about)
Route::get('/content/{slug}', [\App\Http\Controllers\Api\Public\PageContentController::class, 'show'])->where('slug', '^(?!collections|pages|global).*$');

// Review System (Public Testimonials, Verification & Submission)
Route::get('/reviews', [ReviewController::class, 'index']);
Route::get('/reviews/verify/{token}', [ReviewController::class, 'verify']);
Route::post('/reviews/submit', [ReviewController::class, 'submit'])->middleware('throttle:public-write');

// Repair Quotes (Public Guest Customer Access - Figma C3 & C4)
Route::get('/quotes/{token}', [\App\Http\Controllers\Api\Public\PublicRepairQuoteController::class, 'show']);
Route::post('/quotes/{token}/accept', [\App\Http\Controllers\Api\Public\PublicRepairQuoteController::class, 'accept']);
Route::post('/quotes/{token}/verify-payment', [\App\Http\Controllers\Api\Public\PublicRepairQuoteController::class, 'verifyPayment']);
Route::post('/quotes/{token}/decline', [\App\Http\Controllers\Api\Public\PublicRepairQuoteController::class, 'decline']);
Route::get('/quotes/{token}/invoice', [\App\Http\Controllers\Api\Public\PublicRepairQuoteController::class, 'invoice']);

// Engineer Partnership Application, Auth Aliases & Public Profile
Route::post('/engineers/apply', [\App\Http\Controllers\Api\Public\EngineerApplicationController::class, 'apply'])->middleware('throttle:public-write');
Route::get('/engineers/{slug}/public-profile', [\App\Http\Controllers\Api\Public\EngineerPublicController::class, 'show']);
Route::get('/engineers/{slug}', [\App\Http\Controllers\Api\Public\EngineerPublicController::class, 'show']);

// Public Auth Aliases for Engineers (Protected with throttle:auth against brute-force)
Route::middleware('throttle:auth')->group(function () {
    Route::post('/engineer/login', [EngineerAuthController::class, 'login']);
    Route::post('/engineers/login', [EngineerAuthController::class, 'login']);
    Route::post('/login', [EngineerAuthController::class, 'login']);
    Route::post('/engineer/set-password', [EngineerAuthController::class, 'setPassword']);
    Route::post('/engineers/set-password', [EngineerAuthController::class, 'setPassword']);
    Route::post('/set-password', [EngineerAuthController::class, 'setPassword']);
    Route::get('/engineer/verify-token', [EngineerAuthController::class, 'verifyOnboardingToken']);
    Route::get('/engineers/verify-token', [EngineerAuthController::class, 'verifyOnboardingToken']);
    Route::get('/verify-token', [EngineerAuthController::class, 'verifyOnboardingToken']);
    Route::post('/engineer/forgot-password', [EngineerAuthController::class, 'forgotPassword']);
    Route::post('/engineers/forgot-password', [EngineerAuthController::class, 'forgotPassword']);
    Route::post('/forgot-password', [EngineerAuthController::class, 'forgotPassword']);
    Route::post('/engineer/reset-password', [EngineerAuthController::class, 'resetPassword']);
    Route::post('/engineers/reset-password', [EngineerAuthController::class, 'resetPassword']);
    Route::post('/reset-password', [EngineerAuthController::class, 'resetPassword']);
});

// ==========================================
// Booking Engine Routes
// ==========================================
Route::prefix('booking')->group(function () {
    Route::post('/check-availability', [BookingAvailabilityController::class, 'check']);
    Route::post('/confirm', [BookingController::class, 'confirm']);
    Route::post('/verify-checkout', [BookingController::class, 'verifyCheckout']);
});
Route::post('/check-availability', [BookingAvailabilityController::class, 'check']);
Route::post('/bookings/check-availability', [BookingAvailabilityController::class, 'check']);
Route::post('/bookings/verify-checkout', [BookingController::class, 'verifyCheckout']);

Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:public-write');
Route::get('/bookings/{reference}', [BookingController::class, 'show']);

// Stripe Webhook Endpoint
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle']);

// ==========================================
// Authentication Routes
// ==========================================
Route::prefix('auth')->group(function () {
    // Engineer Auth (Public)
    Route::prefix('engineer')->group(function () {
        Route::middleware('throttle:auth')->group(function () {
            Route::post('/login', [EngineerAuthController::class, 'login']);
            Route::post('/set-password', [EngineerAuthController::class, 'setPassword']);
            Route::post('/forgot-password', [EngineerAuthController::class, 'forgotPassword']);
            Route::post('/reset-password', [EngineerAuthController::class, 'resetPassword']);
        });

        // Authenticated Engineer
        Route::middleware(['auth:sanctum', 'role.engineer', 'throttle:api-general'])->group(function () {
            Route::get('/me', [EngineerAuthController::class, 'me']);
            Route::post('/logout', [EngineerAuthController::class, 'logout']);
        });
    });

    // Super Admin Auth (Public)
    Route::prefix('admin')->group(function () {
        Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:auth');

        // Authenticated Admin
        Route::middleware(['auth:sanctum', 'role.admin', 'throttle:api-general'])->group(function () {
            Route::get('/me', [AdminAuthController::class, 'me']);
            Route::post('/logout', [AdminAuthController::class, 'logout']);
        });
    });
});

// ==========================================
// Engineer Dashboard, Jobs, Earnings & Profile
// ==========================================
Route::middleware(['auth:sanctum', 'role.engineer', 'throttle:api-general'])->prefix('engineer')->group(function () {
    Route::get('/me', [EngineerAuthController::class, 'me']);
    Route::post('/logout', [EngineerAuthController::class, 'logout']);
    Route::get('/dashboard', [EngineerDashboardController::class, 'index']);

    // Jobs
    Route::get('/jobs', [EngineerJobController::class, 'index']);
    Route::get('/jobs/{id}', [EngineerJobController::class, 'show']);
    Route::post('/jobs/{id}/accept', [EngineerJobController::class, 'accept']);
    Route::post('/jobs/{id}/decline', [EngineerJobController::class, 'decline']);
    Route::post('/jobs/{id}/start', [EngineerJobController::class, 'start']);
    Route::post('/jobs/{id}/photos', [EngineerJobController::class, 'uploadPhoto'])->withoutMiddleware('throttle:api-general')->middleware('throttle:uploads');
    Route::delete('/jobs/{id}/photos/{photoId}', [EngineerJobController::class, 'deletePhoto']);
    Route::post('/jobs/{id}/issue', [EngineerJobController::class, 'reportIssue']);
    Route::post('/jobs/{id}/complete', [EngineerJobController::class, 'complete']);

    // Digital Inspection Reporting (INSPECTION_BUILD_SPEC §7.3)
    Route::get('/jobs/{id}/inspection', [EngineerInspectionController::class, 'show']);
    Route::patch('/jobs/{id}/inspection', [EngineerInspectionController::class, 'update']);
    Route::post('/jobs/{id}/inspection/checklist', [EngineerInspectionController::class, 'saveChecklist']);
    Route::post('/jobs/{id}/inspection/checklist/{itemId}/photo', [EngineerInspectionController::class, 'uploadItemPhoto']);
    Route::put('/jobs/{id}/inspection/damp/{view}', [EngineerInspectionController::class, 'saveDampView']);
    Route::post('/jobs/{id}/inspection/media', [EngineerInspectionController::class, 'uploadMedia'])->withoutMiddleware('throttle:api-general')->middleware('throttle:uploads');
    Route::post('/jobs/{id}/inspection/media/chunk', [EngineerInspectionController::class, 'uploadMediaChunk'])->withoutMiddleware('throttle:api-general')->middleware('throttle:uploads');
    Route::delete('/jobs/{id}/inspection/media/{mediaId}', [EngineerInspectionController::class, 'deleteMedia']);
    Route::post('/jobs/{id}/inspection/signature', [EngineerInspectionController::class, 'saveSignature']);
    Route::post('/jobs/{id}/inspection/submit', [EngineerInspectionController::class, 'submit']);
    Route::get('/jobs/{id}/inspection/pdf', [EngineerInspectionController::class, 'downloadPdf']);

    // Repair Quotation Flow (Figma R0, R1, R2, R3)
    Route::get('/jobs/{id}/repair-quote', [\App\Http\Controllers\Api\Engineer\EngineerRepairQuoteController::class, 'show']);
    Route::post('/jobs/{id}/repair-quote', [\App\Http\Controllers\Api\Engineer\EngineerRepairQuoteController::class, 'store']);
    Route::post('/jobs/{id}/repair-quote/calculate', [\App\Http\Controllers\Api\Engineer\EngineerRepairQuoteController::class, 'calculate']);
    Route::post('/jobs/{id}/repair-quote/receipt', [\App\Http\Controllers\Api\Engineer\EngineerRepairQuoteController::class, 'uploadReceipt']);
    Route::post('/jobs/{id}/repair/book', [\App\Http\Controllers\Api\Engineer\EngineerRepairQuoteController::class, 'bookRepair']);
    Route::post('/jobs/{id}/repair/proof', [\App\Http\Controllers\Api\Engineer\EngineerRepairQuoteController::class, 'submitProof']);

    // Schedule & Availability
    Route::get('/schedule', [EngineerScheduleController::class, 'getSchedule']);
    Route::put('/schedule', [EngineerScheduleController::class, 'updateSchedule']);
    Route::put('/schedule/date', [EngineerScheduleController::class, 'updateDateSchedule']);
    Route::delete('/schedule/date/{date}', [EngineerScheduleController::class, 'deleteDateSchedule']);
    Route::put('/availability', [EngineerScheduleController::class, 'toggleAvailability']);

    // Earnings & Payouts
    Route::get('/earnings', [EngineerEarningsController::class, 'index']);
    Route::get('/payment-methods', [EngineerEarningsController::class, 'paymentMethods']);
    Route::post('/payment-methods', [EngineerEarningsController::class, 'storePaymentMethod']);
    Route::delete('/payment-methods/{id}', [EngineerEarningsController::class, 'deletePaymentMethod']);
    Route::post('/payouts/request', [EngineerEarningsController::class, 'requestPayout']);
    Route::get('/payouts', [EngineerEarningsController::class, 'payoutHistory']);

    // Profile & Security
    Route::get('/profile', [EngineerProfileController::class, 'show']);
    Route::put('/profile', [EngineerProfileController::class, 'update']);
    Route::post('/profile/avatar', [EngineerProfileController::class, 'uploadAvatar']);
    Route::put('/change-password', [EngineerProfileController::class, 'changePassword']);
    Route::get('/booking-link', [EngineerProfileController::class, 'bookingLink']);
});

// ==========================================
// Super Admin Operations & Management
// ==========================================
Route::middleware(['auth:sanctum', 'role.admin', 'throttle:api-general'])->prefix('admin')->group(function () {
    // 8.1 Overview & KPIs
    Route::get('/overview', [\App\Http\Controllers\Api\Admin\AdminOverviewController::class, 'index']);

    // 8.2 Booking Management
    Route::get('/bookings', [\App\Http\Controllers\Api\Admin\AdminBookingController::class, 'index']);
    Route::get('/bookings/{id}', [\App\Http\Controllers\Api\Admin\AdminBookingController::class, 'show']);
    Route::match(['put', 'post'], '/bookings/{id}/assign-engineer', [\App\Http\Controllers\Api\Admin\AdminBookingController::class, 'assignEngineer']);
    Route::match(['put', 'post'], '/bookings/{id}/assign', [\App\Http\Controllers\Api\Admin\AdminBookingController::class, 'assignEngineer']);
    Route::post('/bookings/{id}/cancel', [\App\Http\Controllers\Api\Admin\AdminBookingController::class, 'cancel']);
    Route::post('/bookings/{id}/refund', [\App\Http\Controllers\Api\Admin\AdminBookingController::class, 'refund']);

    // 8.3 Engineer Roster & Status
    Route::get('/engineers', [\App\Http\Controllers\Api\Admin\AdminEngineerController::class, 'index']);
    Route::get('/engineers/{id}', [\App\Http\Controllers\Api\Admin\AdminEngineerController::class, 'show']);
    Route::put('/engineers/{id}/status', [\App\Http\Controllers\Api\Admin\AdminEngineerController::class, 'updateStatus']);

    // 8.4 Engineer Applications & Onboarding
    Route::get('/applications', [\App\Http\Controllers\Api\Admin\AdminApplicationController::class, 'index']);
    Route::get('/applications/{id}', [\App\Http\Controllers\Api\Admin\AdminApplicationController::class, 'show']);
    Route::post('/applications/{id}/approve', [\App\Http\Controllers\Api\Admin\AdminApplicationController::class, 'approve']);
    Route::post('/applications/{id}/reject', [\App\Http\Controllers\Api\Admin\AdminApplicationController::class, 'reject']);

    // 8.5 Services (Locked Catalogue - INSPECTION_BUILD_SPEC §5.12)
    Route::get('/services', [\App\Http\Controllers\Api\Admin\AdminServiceController::class, 'index']);
    Route::get('/services/{id}', [\App\Http\Controllers\Api\Admin\AdminServiceController::class, 'show']);
    Route::put('/services/{id}', [\App\Http\Controllers\Api\Admin\AdminServiceController::class, 'update']);

    // 8.6 Payout Processing
    Route::get('/payouts', [\App\Http\Controllers\Api\Admin\AdminPayoutController::class, 'index']);
    Route::get('/payouts/{id}', [\App\Http\Controllers\Api\Admin\AdminPayoutController::class, 'show']);
    Route::post('/payouts/{id}/approve', [\App\Http\Controllers\Api\Admin\AdminPayoutController::class, 'approve']);
    Route::post('/payouts/{id}/reject', [\App\Http\Controllers\Api\Admin\AdminPayoutController::class, 'reject']);

    // 8.7 News CMS & Categories
    Route::get('/categories', [\App\Http\Controllers\Api\Admin\AdminCategoryController::class, 'index']);
    Route::post('/categories', [\App\Http\Controllers\Api\Admin\AdminCategoryController::class, 'store']);
    Route::put('/categories/{id}', [\App\Http\Controllers\Api\Admin\AdminCategoryController::class, 'update']);
    Route::delete('/categories/{id}', [\App\Http\Controllers\Api\Admin\AdminCategoryController::class, 'destroy']);

    Route::get('/articles', [\App\Http\Controllers\Api\Admin\AdminArticleController::class, 'index']);
    Route::get('/articles/{id}', [\App\Http\Controllers\Api\Admin\AdminArticleController::class, 'show']);
    Route::post('/articles', [\App\Http\Controllers\Api\Admin\AdminArticleController::class, 'store']);
    Route::put('/articles/{id}', [\App\Http\Controllers\Api\Admin\AdminArticleController::class, 'update']);
    Route::delete('/articles/{id}', [\App\Http\Controllers\Api\Admin\AdminArticleController::class, 'destroy']);
    Route::post('/articles/{id}/toggle-publish', [\App\Http\Controllers\Api\Admin\AdminArticleController::class, 'togglePublish']);
    Route::post('/articles/{id}/toggle-featured', [\App\Http\Controllers\Api\Admin\AdminArticleController::class, 'toggleFeatured']);

    // 8.8 Inquiries & Newsletter Subscribers
    Route::get('/contacts', [\App\Http\Controllers\Api\Admin\AdminInquiryController::class, 'contacts']);
    Route::put('/contacts/{id}/resolve', [\App\Http\Controllers\Api\Admin\AdminInquiryController::class, 'resolveContact']);
    Route::delete('/contacts/{id}', [\App\Http\Controllers\Api\Admin\AdminInquiryController::class, 'deleteContact']);

    Route::get('/subscribers', [\App\Http\Controllers\Api\Admin\AdminInquiryController::class, 'subscribers']);
    Route::get('/subscribers/export', [\App\Http\Controllers\Api\Admin\AdminInquiryController::class, 'exportSubscribers']);
    Route::post('/subscribers/broadcast', [\App\Http\Controllers\Api\Admin\AdminInquiryController::class, 'broadcastNewsletter']);

    // 8.9 Jobs Lifecycle Management
    Route::get('/jobs', [\App\Http\Controllers\Api\Admin\AdminJobController::class, 'index']);
    Route::get('/jobs/{id}', [\App\Http\Controllers\Api\Admin\AdminJobController::class, 'show']);
    Route::put('/jobs/{id}', [\App\Http\Controllers\Api\Admin\AdminJobController::class, 'update']);
    Route::get('/jobs/{id}/inspection/pdf', [\App\Http\Controllers\Api\Admin\AdminJobController::class, 'downloadPdf']);
    Route::post('/jobs/{id}/inspection/email', [\App\Http\Controllers\Api\Admin\AdminJobController::class, 'emailReport']);

    // 8.10 Customer Reviews Moderation
    Route::get('/reviews', [\App\Http\Controllers\Api\Admin\AdminReviewController::class, 'index']);
    Route::post('/reviews/{id}/toggle-publish', [\App\Http\Controllers\Api\Admin\AdminReviewController::class, 'togglePublish']);
    Route::delete('/reviews/{id}', [\App\Http\Controllers\Api\Admin\AdminReviewController::class, 'destroy']);

    // 8.11 Platform Settings
    Route::get('/settings', [\App\Http\Controllers\Api\Admin\AdminSettingController::class, 'index']);
    Route::put('/settings', [\App\Http\Controllers\Api\Admin\AdminSettingController::class, 'update']);
    Route::post('/settings/mail/test', [\App\Http\Controllers\Api\Admin\AdminSettingController::class, 'sendTestEmail']);
    Route::post('/settings/stripe/test', [\App\Http\Controllers\Api\Admin\AdminSettingController::class, 'testStripeConnection']);

    // 8.12 Dynamic Page Content Management (CMS)
    Route::get('/content/pages', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'index']);
    Route::post('/content/pages', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'store']);
    Route::get('/content/pages/{slug}', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'show']);
    Route::put('/content/pages/{slug}', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'updatePage']);
    Route::delete('/content/pages/{slug}', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'destroy']);
    Route::put('/content/pages/{slug}/sections/{sectionKey}', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'updateSection']);
    Route::delete('/content/pages/{slug}/sections/{sectionKey}', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'deleteSection']);
    Route::post('/content/upload-media', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'uploadMedia']);
    Route::post('/content/pages/{slug}/reset-defaults', [\App\Http\Controllers\Api\Admin\AdminPageContentController::class, 'resetDefaults']);

    // 8.13 Reusable Content Collections / Repeater Library
    Route::get('/content/collections', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'index']);
    Route::get('/content/collections/{key}', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'show']);
    Route::put('/content/collections/{key}', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'update']);
    Route::post('/content/collections/{key}/items', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'storeItem']);
    Route::put('/content/collections/{key}/items/{itemId}', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'updateItem']);
    Route::delete('/content/collections/{key}/items/{itemId}', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'deleteItem']);
    Route::post('/content/collections/{key}/items/{itemId}/toggle', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'toggleItemStatus']);
    Route::post('/content/collections/{key}/reorder', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'reorderItems']);

    // Reusable Repeater Library Endpoints (Aliases)
    Route::get('/repeaters', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'index']);
    Route::get('/repeaters/{key}', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'show']);
    Route::put('/repeaters/{key}', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'update']);
    Route::post('/repeaters/{key}/items', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'storeItem']);
    Route::put('/repeaters/{key}/items/{itemId}', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'updateItem']);
    Route::delete('/repeaters/{key}/items/{itemId}', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'deleteItem']);
    Route::post('/repeaters/{key}/items/{itemId}/toggle', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'toggleItemStatus']);
    Route::post('/repeaters/{key}/reorder', [\App\Http\Controllers\Api\Admin\AdminContentCollectionController::class, 'reorderItems']);
});
