<?php

use App\Http\Controllers\Web\Admin\AdminApplicationWebController;
use App\Http\Controllers\Web\Admin\AdminAuthWebController;
use App\Http\Controllers\Web\Admin\AdminBookingWebController;
use App\Http\Controllers\Web\Admin\AdminEngineerWebController;
use App\Http\Controllers\Web\Admin\AdminInquiryWebController;
use App\Http\Controllers\Web\Admin\AdminJobWebController;
use App\Http\Controllers\Web\Admin\AdminNewsWebController;
use App\Http\Controllers\Web\Admin\AdminOverviewWebController;
use App\Http\Controllers\Web\Admin\AdminPageContentWebController;
use App\Http\Controllers\Web\Admin\AdminPayoutWebController;
use App\Http\Controllers\Web\Admin\AdminReviewWebController;
use App\Http\Controllers\Web\Admin\AdminServiceWebController;
use App\Http\Controllers\Web\Admin\AdminSettingsWebController;
use App\Http\Controllers\Web\Admin\AdminUserWebController;
use Illuminate\Support\Facades\Route;

// Redirect root to Admin Dashboard / Login
Route::get('/', function () {
    return redirect()->route('admin.login');
});

// Standard Laravel auth redirect target
Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

// =========================================================================
// Swagger / OpenAPI Interactive Documentation Routes
// =========================================================================
Route::get('/docs', function () {
    return view('swagger.index');
})->name('swagger.docs');

Route::get('/api/documentation', function () {
    return view('swagger.index');
});

// Development Email Previews
Route::get('/dev/emails/booking-confirmed', function () {
    $booking = \App\Models\Booking::with(['items.service', 'vehicle', 'job.engineer.user'])->first()
        ?? new \App\Models\Booking([
            'reference' => 'MCS-TEST123',
            'customer_name' => 'Sarah Johnson',
            'customer_email' => 'sarah@email.com',
            'customer_phone' => '07123 456789',
            'customer_address' => '12 Willow Grove',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 2AB',
            'preferred_date' => now()->addDays(5),
            'preferred_time_slot' => '8:00 AM – 12:00 PM',
            'total_amount' => 221.00,
        ]);
    return view('emails.booking-confirmed', compact('booking'));
});

Route::get('/dev/emails/job-completed', function () {
    $job = \App\Models\Job::with(['booking.items.service', 'engineer.user'])->first()
        ?? new \App\Models\Job([
            'booking_id' => 1,
        ]);
    $reviewUrl = 'http://localhost:3000/review/mock-token';
    return view('emails.job-completed', compact('job', 'reviewUrl'));
});

Route::get('/dev/emails/engineer-welcome', function () {
    $user = \App\Models\User::where('role', 'engineer')->first()
        ?? new \App\Models\User([
            'name' => 'Tom Mitchell',
            'email' => 'tom.mitchell@mcsnetwork.co.uk',
        ]);
    $setupUrl = 'http://localhost:3000/set-password?token=mock-engineer-invite-token';
    return view('emails.engineer-welcome', compact('user', 'setupUrl'));
});

Route::get('/docs/api-spec.json', function () {
    $path = base_path('docs/api-spec.json');
    if (!file_exists($path)) {
        abort(404, 'API specification not found.');
    }
    return response()->file($path, [
        'Content-Type' => 'application/json',
        'Access-Control-Allow-Origin' => '*',
    ]);
})->name('swagger.spec');

// =========================================================================
// 1. Canonical Super Admin Blade Routes (Prefix: /admin)
// =========================================================================
Route::prefix('admin')->group(function () {
    // Guest Auth
    Route::get('/login', [AdminAuthWebController::class, 'loginForm'])->name('admin.login');
    Route::post('/login', [AdminAuthWebController::class, 'login'])->name('admin.login.submit')->middleware('throttle:auth');
    Route::post('/logout', [AdminAuthWebController::class, 'logout'])->name('admin.logout');

    // Authenticated Super Admin Area
    Route::middleware(['auth:web', 'role.admin'])->group(function () {
        Route::get('/', [AdminOverviewWebController::class, 'overview'])->name('admin.overview');
        Route::get('/overview', [AdminOverviewWebController::class, 'overview']);

        // Bookings
        Route::get('/bookings', [AdminBookingWebController::class, 'bookings'])->name('admin.bookings');
        Route::get('/bookings/{id}', [AdminBookingWebController::class, 'showBooking'])->name('admin.bookings.show');
        Route::post('/bookings/{id}/assign', [AdminBookingWebController::class, 'assignEngineer'])->name('admin.bookings.assign');
        Route::post('/bookings/{id}/cancel', [AdminBookingWebController::class, 'cancelBooking'])->name('admin.bookings.cancel');
        Route::post('/bookings/{id}/refund', [AdminBookingWebController::class, 'refundBooking'])->name('admin.bookings.refund');

        // Engineers Roster
        Route::get('/engineers', [AdminEngineerWebController::class, 'engineers'])->name('admin.engineers');
        Route::get('/engineers/{id}', [AdminEngineerWebController::class, 'showEngineer'])->name('admin.engineers.show');
        Route::post('/engineers/{id}/status', [AdminEngineerWebController::class, 'updateEngineerStatus'])->name('admin.engineers.status');
        Route::post('/engineers/{id}/location', [AdminEngineerWebController::class, 'updateEngineerLocation'])->name('admin.engineers.location');

        // Applications Onboarding
        Route::get('/applications', [AdminApplicationWebController::class, 'applications'])->name('admin.applications');
        Route::get('/applications/{id}', [AdminApplicationWebController::class, 'showApplication'])->name('admin.applications.show');
        Route::post('/applications/{id}/approve', [AdminApplicationWebController::class, 'approveApplication'])->name('admin.applications.approve');
        Route::post('/applications/{id}/reject', [AdminApplicationWebController::class, 'rejectApplication'])->name('admin.applications.reject');

        // Services Management (Locked Catalogue - INSPECTION_BUILD_SPEC §5.12)
        Route::get('/services', [AdminServiceWebController::class, 'services'])->name('admin.services');
        Route::put('/services/{id}', [AdminServiceWebController::class, 'updateService'])->name('admin.services.update');

        // Jobs Lifecycle Management & Inspection Dossier
        Route::get('/jobs', [AdminJobWebController::class, 'jobs'])->name('admin.jobs');
        Route::get('/jobs/{id}', [AdminJobWebController::class, 'showJob'])->name('admin.jobs.show');
        Route::get('/jobs/{id}/inspection', [AdminJobWebController::class, 'showInspection'])->name('admin.jobs.inspection');
        Route::get('/jobs/{id}/inspection/pdf', [AdminJobWebController::class, 'downloadInspectionPdf'])->name('admin.jobs.inspection.pdf');
        Route::post('/jobs/{id}/inspection/email', [AdminJobWebController::class, 'emailInspectionReport'])->name('admin.jobs.inspection.email');
        Route::post('/jobs/{id}/verify', [AdminJobWebController::class, 'verifyJob'])->name('admin.jobs.verify');
        Route::post('/jobs/{id}/reject', [AdminJobWebController::class, 'rejectJob'])->name('admin.jobs.reject');
        Route::post('/jobs/{id}/repair-signoff', [AdminJobWebController::class, 'signOffRepair'])->name('admin.jobs.repair.signoff');

        // Customer Reviews Moderation
        Route::get('/reviews', [AdminReviewWebController::class, 'reviews'])->name('admin.reviews');
        Route::post('/reviews/{id}/toggle-publish', [AdminReviewWebController::class, 'toggleReviewPublish'])->name('admin.reviews.toggle');
        Route::delete('/reviews/{id}', [AdminReviewWebController::class, 'deleteReview'])->name('admin.reviews.delete');

        // Payout Approvals
        Route::get('/payouts', [AdminPayoutWebController::class, 'payouts'])->name('admin.payouts');
        Route::post('/payouts/{id}/approve', [AdminPayoutWebController::class, 'approvePayout'])->name('admin.payouts.approve');
        Route::post('/payouts/{id}/reject', [AdminPayoutWebController::class, 'rejectPayout'])->name('admin.payouts.reject');

        // News CMS
        Route::get('/news', [AdminNewsWebController::class, 'news'])->name('admin.news');
        Route::get('/news/create', [AdminNewsWebController::class, 'createNews'])->name('admin.news.create');
        Route::post('/news', [AdminNewsWebController::class, 'storeNews'])->name('admin.news.store');
        Route::get('/news/{id}/edit', [AdminNewsWebController::class, 'editNews'])->name('admin.news.edit');
        Route::put('/news/{id}', [AdminNewsWebController::class, 'updateNews'])->name('admin.news.update');
        Route::post('/news/{id}/toggle-featured', [AdminNewsWebController::class, 'toggleFeaturedArticle'])->name('admin.news.toggle-featured');
        Route::post('/news/{id}/toggle-publish', [AdminNewsWebController::class, 'togglePublishArticle'])->name('admin.news.toggle');
        Route::delete('/news/{id}', [AdminNewsWebController::class, 'deleteArticle'])->name('admin.news.delete');

        // Inquiries & Subscribers
        Route::get('/inquiries', [AdminInquiryWebController::class, 'inquiries'])->name('admin.inquiries');
        Route::post('/inquiries/{id}/resolve', [AdminInquiryWebController::class, 'resolveInquiry'])->name('admin.inquiries.resolve');
        Route::delete('/inquiries/{id}', [AdminInquiryWebController::class, 'deleteInquiry'])->name('admin.inquiries.delete');

        Route::get('/subscribers', [AdminInquiryWebController::class, 'subscribers'])->name('admin.subscribers');
        Route::get('/subscribers/export', [AdminInquiryWebController::class, 'exportSubscribers'])->name('admin.subscribers.export');
        Route::post('/subscribers/broadcast', [AdminInquiryWebController::class, 'broadcastNewsletter'])->name('admin.subscribers.broadcast');
        Route::post('/subscribers/test-email', [AdminInquiryWebController::class, 'sendTestNewsletter'])->name('admin.subscribers.test');

        // System Settings & Password
        Route::get('/settings', [AdminSettingsWebController::class, 'settings'])->name('admin.settings');
        Route::post('/settings', [AdminSettingsWebController::class, 'updateSettings'])->name('admin.settings.update');
        Route::post('/settings/mail', [AdminSettingsWebController::class, 'updateMailSettings'])->name('admin.settings.mail.update');
        Route::post('/settings/mail/test', [AdminSettingsWebController::class, 'sendTestEmail'])->name('admin.settings.mail.test');
        Route::post('/settings/stripe', [AdminSettingsWebController::class, 'updateStripeSettings'])->name('admin.settings.stripe.update');
        Route::post('/settings/stripe/test', [AdminSettingsWebController::class, 'testStripeConnection'])->name('admin.settings.stripe.test');
        Route::post('/settings/password', [AdminAuthWebController::class, 'changePassword'])->name('admin.settings.password');

        // Admin Users Management
        Route::get('/users', [AdminUserWebController::class, 'index'])->name('admin.users.index');
        Route::post('/users', [AdminUserWebController::class, 'store'])->name('admin.users.store');
        Route::post('/users/{id}/toggle', [AdminUserWebController::class, 'toggleActive'])->name('admin.users.toggle');
        Route::delete('/users/{id}', [AdminUserWebController::class, 'destroy'])->name('admin.users.destroy');

        // Page Content Management (CMS)
        Route::get('/content', [AdminPageContentWebController::class, 'index'])->name('admin.content.index');
        Route::post('/content/pages', [AdminPageContentWebController::class, 'store'])->name('admin.content.store');
        Route::get('/content/{slug}', [AdminPageContentWebController::class, 'edit'])->name('admin.content.edit');
        Route::put('/content/{slug}', [AdminPageContentWebController::class, 'update'])->name('admin.content.update');
        Route::delete('/content/{slug}', [AdminPageContentWebController::class, 'destroy'])->name('admin.content.destroy');
        Route::delete('/content/pages/{slug}', [AdminPageContentWebController::class, 'destroy'])->name('admin.content.pages.destroy');
        Route::post('/content/upload-media', [AdminPageContentWebController::class, 'uploadMedia'])->name('admin.content.upload');

    });
});

// =========================================================================
// 2. Subdomain & Sub-subdomain Routing Support
//    (super.admin.mcsnetwork.co.uk, admin.mcsnetwork.co.uk, admin.localhost, etc.)
// =========================================================================
$subdomainRoutes = function () {
    Route::get('/login', [AdminAuthWebController::class, 'loginForm']);
    Route::post('/login', [AdminAuthWebController::class, 'login']);
    Route::post('/logout', [AdminAuthWebController::class, 'logout']);

    Route::middleware(['auth:web', 'role.admin'])->group(function () {
        Route::get('/', [AdminOverviewWebController::class, 'overview']);
        Route::get('/overview', [AdminOverviewWebController::class, 'overview']);
        Route::get('/bookings', [AdminBookingWebController::class, 'bookings']);
        Route::get('/bookings/{id}', [AdminBookingWebController::class, 'showBooking']);
        Route::post('/bookings/{id}/assign', [AdminBookingWebController::class, 'assignEngineer']);
        Route::post('/bookings/{id}/cancel', [AdminBookingWebController::class, 'cancelBooking']);
        Route::get('/engineers', [AdminEngineerWebController::class, 'engineers']);
        Route::get('/engineers/{id}', [AdminEngineerWebController::class, 'showEngineer']);
        Route::post('/engineers/{id}/status', [AdminEngineerWebController::class, 'updateEngineerStatus']);
        Route::get('/applications', [AdminApplicationWebController::class, 'applications']);
        Route::get('/applications/{id}', [AdminApplicationWebController::class, 'showApplication']);
        Route::post('/applications/{id}/approve', [AdminApplicationWebController::class, 'approveApplication']);
        Route::post('/applications/{id}/reject', [AdminApplicationWebController::class, 'rejectApplication']);
        Route::get('/services', [AdminServiceWebController::class, 'services']);
        Route::put('/services/{id}', [AdminServiceWebController::class, 'updateService']);
        Route::get('/jobs', [AdminJobWebController::class, 'jobs']);
        Route::get('/jobs/{id}', [AdminJobWebController::class, 'showJob']);
        Route::get('/jobs/{id}/inspection', [AdminJobWebController::class, 'showInspection']);
        Route::get('/jobs/{id}/inspection/pdf', [AdminJobWebController::class, 'downloadInspectionPdf']);
        Route::post('/jobs/{id}/inspection/email', [AdminJobWebController::class, 'emailInspectionReport']);
        Route::get('/reviews', [AdminReviewWebController::class, 'reviews']);
        Route::post('/reviews/{id}/toggle-publish', [AdminReviewWebController::class, 'toggleReviewPublish']);
        Route::delete('/reviews/{id}', [AdminReviewWebController::class, 'deleteReview']);
        Route::get('/payouts', [AdminPayoutWebController::class, 'payouts']);
        Route::post('/payouts/{id}/approve', [AdminPayoutWebController::class, 'approvePayout']);
        Route::post('/payouts/{id}/reject', [AdminPayoutWebController::class, 'rejectPayout']);
        Route::get('/news', [AdminNewsWebController::class, 'news']);
        Route::get('/news/create', [AdminNewsWebController::class, 'createNews']);
        Route::post('/news', [AdminNewsWebController::class, 'storeNews']);
        Route::get('/news/{id}/edit', [AdminNewsWebController::class, 'editNews']);
        Route::put('/news/{id}', [AdminNewsWebController::class, 'updateNews']);
        Route::post('/news/{id}/toggle-featured', [AdminNewsWebController::class, 'toggleFeaturedArticle']);
        Route::post('/news/{id}/toggle-publish', [AdminNewsWebController::class, 'togglePublishArticle']);
        Route::delete('/news/{id}', [AdminNewsWebController::class, 'deleteArticle']);
        Route::get('/inquiries', [AdminInquiryWebController::class, 'inquiries']);
        Route::post('/inquiries/{id}/resolve', [AdminInquiryWebController::class, 'resolveInquiry']);
        Route::delete('/inquiries/{id}', [AdminInquiryWebController::class, 'deleteInquiry']);
        Route::get('/subscribers', [AdminInquiryWebController::class, 'subscribers']);
        Route::get('/subscribers/export', [AdminInquiryWebController::class, 'exportSubscribers']);
        Route::post('/subscribers/broadcast', [AdminInquiryWebController::class, 'broadcastNewsletter']);
        Route::post('/subscribers/test-email', [AdminInquiryWebController::class, 'sendTestNewsletter']);
        Route::get('/settings', [AdminSettingsWebController::class, 'settings']);
        Route::post('/settings', [AdminSettingsWebController::class, 'updateSettings']);
        Route::post('/settings/mail', [AdminSettingsWebController::class, 'updateMailSettings']);
        Route::post('/settings/mail/test', [AdminSettingsWebController::class, 'sendTestEmail']);
        Route::post('/settings/stripe', [AdminSettingsWebController::class, 'updateStripeSettings']);
        Route::post('/settings/stripe/test', [AdminSettingsWebController::class, 'testStripeConnection']);
        Route::post('/settings/password', [AdminAuthWebController::class, 'changePassword']);

        Route::get('/users', [AdminUserWebController::class, 'index']);
        Route::post('/users', [AdminUserWebController::class, 'store']);
        Route::post('/users/{id}/toggle', [AdminUserWebController::class, 'toggleActive']);
        Route::delete('/users/{id}', [AdminUserWebController::class, 'destroy']);

        Route::get('/content', [AdminPageContentWebController::class, 'index']);
        Route::post('/content/pages', [AdminPageContentWebController::class, 'store']);
        Route::get('/content/{slug}', [AdminPageContentWebController::class, 'edit']);
        Route::put('/content/{slug}', [AdminPageContentWebController::class, 'update']);
        Route::delete('/content/{slug}', [AdminPageContentWebController::class, 'destroy']);
        Route::delete('/content/pages/{slug}', [AdminPageContentWebController::class, 'destroy']);
        Route::post('/content/upload-media', [AdminPageContentWebController::class, 'uploadMedia']);

    });
};

$subdomains = [
    'super.admin.mcsnetwork.co.uk',
    'admin.mcsnetwork.co.uk',
    'admin.localhost',
    'superadmin.localhost',
];

foreach ($subdomains as $domain) {
    Route::domain($domain)->group($subdomainRoutes);
}
