<?php

namespace Tests\Feature\Admin;

use App\Mail\EngineerWelcomeMail;
use App\Mail\PayoutProcessedMail;
use App\Models\Booking;
use App\Models\Earning;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\Job;
use App\Models\PayoutRequest;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminBladeWebTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::where('role', 'super_admin')->first();
    }

    public function test_admin_can_login_via_web_form(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'admin@mcsnetwork.co.uk',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('admin.overview'));
        $this->assertAuthenticatedAs($this->adminUser, 'web');
    }

    public function test_admin_login_rejects_wrong_password(): void
    {
        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => 'admin@mcsnetwork.co.uk',
            'password' => 'WrongPassword!',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHas('error', 'Invalid administrator credentials.');
        $this->assertGuest('web');
    }

    public function test_admin_can_render_overview_blade_dashboard(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')->get('/admin');

        $response->assertStatus(200);
        $response->assertViewIs('admin.overview');
    }

    public function test_admin_can_render_bookings_list_and_detail_views(): void
    {
        $booking = Booking::first();

        $listResponse = $this->actingAs($this->adminUser, 'web')->get('/admin/bookings');
        $listResponse->assertStatus(200);
        $listResponse->assertViewIs('admin.bookings');

        $detailResponse = $this->actingAs($this->adminUser, 'web')->get("/admin/bookings/{$booking->id}");
        $detailResponse->assertStatus(200);
        $detailResponse->assertViewIs('admin.booking-detail');
    }

    public function test_admin_can_render_engineers_roster_and_detail_views(): void
    {
        $engineer = Engineer::first();

        $listResponse = $this->actingAs($this->adminUser, 'web')->get('/admin/engineers');
        $listResponse->assertStatus(200);
        $listResponse->assertViewIs('admin.engineers');

        $detailResponse = $this->actingAs($this->adminUser, 'web')->get("/admin/engineers/{$engineer->id}");
        $detailResponse->assertStatus(200);
        $detailResponse->assertViewIs('admin.engineer-detail');
    }

    public function test_admin_can_render_applications_and_application_detail_views(): void
    {
        $application = EngineerApplication::first() ?? EngineerApplication::create([
            'name' => 'Test Applicant',
            'email' => 'applicant@example.com',
            'phone' => '07123456789',
            'postcode' => 'SW1A 1AA',
            'experience_years' => 4,
            'qualifications' => ['Gas Safe'],
            'cover_note' => 'I would love to join.',
            'status' => 'pending',
        ]);

        $listResponse = $this->actingAs($this->adminUser, 'web')->get('/admin/applications');
        $listResponse->assertStatus(200);
        $listResponse->assertViewIs('admin.applications');

        $detailResponse = $this->actingAs($this->adminUser, 'web')->get("/admin/applications/{$application->id}");
        $detailResponse->assertStatus(200);
        $detailResponse->assertViewIs('admin.application-detail');
    }

    public function test_admin_can_render_jobs_lifecycle_and_job_detail_views(): void
    {
        $job = Job::first();

        $listResponse = $this->actingAs($this->adminUser, 'web')->get('/admin/jobs');
        $listResponse->assertStatus(200);
        $listResponse->assertViewIs('admin.jobs');

        $detailResponse = $this->actingAs($this->adminUser, 'web')->get("/admin/jobs/{$job->id}");
        $detailResponse->assertStatus(200);
        $detailResponse->assertViewIs('admin.job-detail');
    }

    public function test_admin_can_render_reviews_moderation_view(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')->get('/admin/reviews');

        $response->assertStatus(200);
        $response->assertViewIs('admin.reviews');
    }

    public function test_admin_can_render_services_view(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')->get('/admin/services');

        $response->assertStatus(200);
        $response->assertViewIs('admin.services');
        $response->assertSee('name="button_text"', false);
        $response->assertSee('id="edit_button_text"', false);
    }

    public function test_admin_can_update_service_button_text_via_web_form(): void
    {
        $service = \App\Models\Service::firstOrFail();

        $response = $this->actingAs($this->adminUser, 'web')
            ->put("/admin/services/{$service->id}", [
                'subtitle' => $service->subtitle,
                'button_text' => 'Book Now',
                'price_from' => $service->price_from ?? 199.00,
                'duration_minutes' => $service->duration_minutes ?? 90,
                'is_active' => '1',
            ]);

        $response->assertSessionHasNoErrors();
        $service->refresh();
        $this->assertSame('Book Now', $service->button_text);

        $publicServicesResponse = $this->getJson('/api/services');
        $publicServicesResponse->assertStatus(200);
        $matched = collect($publicServicesResponse->json('data'))->firstWhere('id', $service->id);
        $this->assertSame('Book Now', $matched['button_text'] ?? null);
        $this->assertSame('Book Now', $matched['buttonText'] ?? null);
    }

    public function test_admin_can_deactivate_and_activate_service_via_web_form(): void
    {
        $service = \App\Models\Service::firstOrFail();
        $this->assertTrue((bool) $service->is_active);

        // 1. Submit update with is_active omitted completely (raw unchecked checkbox in browser)
        $response = $this->actingAs($this->adminUser, 'web')
            ->put("/admin/services/{$service->id}", [
                'subtitle' => 'Updated Subtitle',
                'short_description' => 'Updated short description',
                'description' => 'Updated full description',
                'price_from' => 199.00,
                'duration_minutes' => 90,
            ]);

        $response->assertSessionHasNoErrors();
        $service->refresh();
        $this->assertFalse((bool) $service->is_active, 'Service should be deactivated when is_active is omitted by unchecked checkbox');

        // Verify public API excludes deactivated service
        $publicServicesResponse = $this->getJson('/api/services');
        $publicServicesResponse->assertStatus(200);
        $serviceIds = collect($publicServicesResponse->json('data'))->pluck('id')->all();
        $this->assertNotContains($service->id, $serviceIds, 'Deactivated service should not appear in public /api/services');

        // 2. Submit update with is_active = 0 explicitly (via hidden input)
        $this->actingAs($this->adminUser, 'web')
            ->put("/admin/services/{$service->id}", [
                'price_from' => 199.00,
                'duration_minutes' => 90,
                'is_active' => '0',
            ]);
        $service->refresh();
        $this->assertFalse((bool) $service->is_active);

        // 2. Submit update with is_active = 1 (re-activate)
        $reactivateResponse = $this->actingAs($this->adminUser, 'web')
            ->put("/admin/services/{$service->id}", [
                'subtitle' => 'Re-activated Subtitle',
                'price_from' => 199.00,
                'duration_minutes' => 90,
                'is_active' => '1',
            ]);

        $reactivateResponse->assertSessionHasNoErrors();
        $service->refresh();
        $this->assertTrue((bool) $service->is_active, 'Service should be active when checked');

        // Verify public API now includes active service
        $activePublicResponse = $this->getJson('/api/services');
        $activeServiceIds = collect($activePublicResponse->json('data'))->pluck('id')->all();
        $this->assertContains($service->id, $activeServiceIds, 'Active service should appear in public /api/services');
    }

    public function test_admin_can_render_payouts_view(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')->get('/admin/payouts');

        $response->assertStatus(200);
        $response->assertViewIs('admin.payouts');
    }

    public function test_admin_can_render_inquiries_and_subscribers_views(): void
    {
        $inquiriesResponse = $this->actingAs($this->adminUser, 'web')->get('/admin/inquiries');
        $inquiriesResponse->assertStatus(200);
        $inquiriesResponse->assertViewIs('admin.inquiries');

        $subscribersResponse = $this->actingAs($this->adminUser, 'web')->get('/admin/subscribers');
        $subscribersResponse->assertStatus(200);
        $subscribersResponse->assertViewIs('admin.subscribers');
    }

    public function test_admin_can_render_settings_and_update_settings(): void
    {
        $settingsResponse = $this->actingAs($this->adminUser, 'web')->get('/admin/settings');
        $settingsResponse->assertStatus(200);
        $settingsResponse->assertViewIs('admin.settings');

        $updateResponse = $this->actingAs($this->adminUser, 'web')->post('/admin/settings', [
            'platform_fee_percent' => '18',
            'support_email' => 'operations@mcsnetwork.co.uk',
        ]);

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('site_settings', [
            'key' => 'platform_fee_percent',
            'value' => '18',
        ]);
    }

    public function test_admin_can_approve_application_via_blade(): void
    {
        Mail::fake();

        $application = EngineerApplication::create([
            'name' => 'Gareth Evans',
            'email' => 'gareth.evans@example.com',
            'phone' => '07111222333',
            'postcode' => 'CF10 1AA',
            'experience_years' => 6,
            'qualifications' => ['ACOPS Gas', '18th Edition Electrical'],
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/applications/{$application->id}/approve");

        $response->assertRedirect();
        $this->assertEquals('approved', $application->fresh()->status);

        $user = User::where('email', 'gareth.evans@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('engineer', $user->role);
        $this->assertNotNull($user->onboarding_token);

        $engineer = Engineer::where('user_id', $user->id)->first();
        $this->assertNotNull($engineer);
        $this->assertEquals(5, $engineer->schedules()->count());

        Mail::assertQueued(EngineerWelcomeMail::class, function ($mail) use ($user) {
            return $mail->user->email === $user->email;
        });
    }

    public function test_admin_can_reject_application_via_blade(): void
    {
        $application = EngineerApplication::create([
            'name' => 'Rejected Candidate',
            'email' => 'rejected@example.com',
            'phone' => '07999111222',
            'postcode' => 'B1 1AA',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/applications/{$application->id}/reject", [
                'notes' => 'Does not meet minimum 2 years field experience requirement.',
            ]);

        $response->assertRedirect();
        $freshApp = $application->fresh();
        $this->assertEquals('rejected', $freshApp->status);
        $this->assertStringContainsString('minimum 2 years', $freshApp->admin_notes);
    }

    public function test_admin_can_approve_payout_and_deduct_earnings_via_blade(): void
    {
        Mail::fake();

        $engineer = Engineer::first();
        $job = Job::first();

        // Ensure clean earnings slate for this engineer in test
        Earning::where('engineer_id', $engineer->id)->delete();

        $earning = Earning::create([
            'engineer_id' => $engineer->id,
            'job_id' => $job->id,
            'gross_amount' => 250.00,
            'platform_fee' => 40.00,
            'net_amount' => 210.00,
            'status' => 'available',
        ]);

        $payout = PayoutRequest::create([
            'engineer_id' => $engineer->id,
            'reference_number' => 'PAY-BLADE-' . Str::random(5),
            'amount' => 210.00,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/payouts/{$payout->id}/approve", [
                'transfer_reference' => 'BACS-TEST-888',
            ]);

        $response->assertRedirect();
        $this->assertEquals('approved', $payout->fresh()->status);
        $this->assertEquals('paid', $earning->fresh()->status);
        $this->assertNotNull($earning->fresh()->paid_at);

        Mail::assertQueued(PayoutProcessedMail::class);
    }

    public function test_admin_can_reject_payout_via_blade(): void
    {
        $engineer = Engineer::first();

        $payout = PayoutRequest::create([
            'engineer_id' => $engineer->id,
            'reference_number' => 'PAY-BLADE-REJ-' . Str::random(5),
            'amount' => 100.00,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/payouts/{$payout->id}/reject", [
                'rejection_reason' => 'Invalid bank sort code format.',
            ]);

        $response->assertRedirect();
        $this->assertEquals('rejected', $payout->fresh()->status);
    }

    public function test_admin_can_toggle_review_published_via_blade(): void
    {
        $engineer = Engineer::first();
        $job = Job::first();

        $review = Review::create([
            'job_id' => $job->id,
            'engineer_id' => $engineer->id,
            'token' => Str::random(60),
            'overall_rating' => 5,
            'comment' => 'Excellent service and great communication.',
            'is_published' => false,
        ]);

        // Toggle to publish
        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/reviews/{$review->id}/toggle-publish");

        $response->assertRedirect();
        $this->assertTrue($review->fresh()->is_published);
        $this->assertNotNull($review->fresh()->published_at);

        // Toggle back to hide
        $response2 = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/reviews/{$review->id}/toggle-publish");

        $response2->assertRedirect();
        $this->assertFalse($review->fresh()->is_published);
    }

    public function test_admin_can_delete_review_via_blade(): void
    {
        $engineer = Engineer::first();
        $job = Job::first();

        $review = Review::create([
            'job_id' => $job->id,
            'engineer_id' => $engineer->id,
            'token' => Str::random(60),
            'overall_rating' => 1,
            'comment' => 'Spam comment to delete.',
            'is_published' => false,
        ]);

        $response = $this->actingAs($this->adminUser, 'web')
            ->delete("/admin/reviews/{$review->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }
}
