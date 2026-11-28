<?php

namespace Tests\Feature\Admin;

use App\Mail\EngineerWelcomeMail;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Earning;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\Job;
use App\Models\PaymentMethod;
use App\Models\PayoutRequest;
use App\Models\Review;
use App\Models\Service;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->adminUser = User::where('role', 'super_admin')->first();
        $this->adminToken = $this->adminUser->createToken('test-admin-token', ['role:admin'])->plainTextToken;
    }

    protected function adminHeaders(): array
    {
        return [
            'Authorization' => "Bearer {$this->adminToken}",
            'Accept' => 'application/json',
        ];
    }

    public function test_admin_can_access_platform_overview_kpis(): void
    {
        $response = $this->getJson('/api/admin/overview', $this->adminHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    'kpis' => [
                        'total_gross_revenue',
                        'platform_commission',
                        'total_bookings',
                        'active_bookings',
                        'completed_bookings',
                        'active_engineers',
                        'pending_payouts_count',
                        'pending_payouts_amount',
                    ],
                    'recent_bookings',
                ],
            ]);
    }

    public function test_admin_can_list_and_filter_bookings(): void
    {
        $response = $this->getJson('/api/admin/bookings?status=pending', $this->adminHeaders());

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data',
                'meta',
                'links',
            ]);
    }

    public function test_admin_can_reassign_engineer_to_booking(): void
    {
        $booking = Booking::first();
        $engineer = Engineer::latest('id')->first();

        $response = $this->putJson("/api/admin/bookings/{$booking->id}/assign-engineer", [
            'engineer_id' => $engineer->id,
        ], $this->adminHeaders());

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('service_jobs', [
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
        ]);
    }

    public function test_admin_can_cancel_booking(): void
    {
        $booking = Booking::first();

        $response = $this->postJson("/api/admin/bookings/{$booking->id}/cancel", [], $this->adminHeaders());

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'refunded',
            'status' => 'cancelled',
        ]);
    }

    public function test_admin_can_manage_engineer_status(): void
    {
        $engineer = Engineer::first();

        // Suspend engineer
        $response = $this->putJson("/api/admin/engineers/{$engineer->id}/status", [
            'is_active' => false,
        ], $this->adminHeaders());

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', [
            'id' => $engineer->user_id,
            'is_active' => false,
        ]);

        // Activate engineer
        $response = $this->putJson("/api/admin/engineers/{$engineer->id}/status", [
            'is_active' => true,
        ], $this->adminHeaders());

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $engineer->user_id,
            'is_active' => true,
        ]);
    }

    public function test_engineer_application_pipeline_and_approval(): void
    {
        Mail::fake();

        // 1. Candidate submits application
        $applyResponse = $this->postJson('/api/engineers/apply', [
            'name' => 'Alex Miller',
            'email' => 'alex.miller@example.com',
            'phone' => '07999888777',
            'postcode' => 'YO1 7HH',
            'experience_years' => 7,
            'qualifications' => ['Gas Safe', 'ACOPS Caravan'],
            'cover_note' => 'Passionate about mobile habitation and safety inspections.',
        ]);

        $applyResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        $application = EngineerApplication::where('email', 'alex.miller@example.com')->first();
        $this->assertNotNull($application);
        $this->assertEquals('pending', $application->status);

        // 2. Admin views applications list
        $listResponse = $this->getJson('/api/admin/applications?status=pending', $this->adminHeaders());
        $listResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        // 3. Admin approves application
        $approveResponse = $this->postJson("/api/admin/applications/{$application->id}/approve", [
            'admin_notes' => 'Certifications verified. Approved for North Yorkshire coverage.',
            'service_radius_miles' => 40,
        ], $this->adminHeaders());

        $approveResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        // Verify engineer account created
        $newUser = User::where('email', 'alex.miller@example.com')->first();
        $this->assertNotNull($newUser);
        $this->assertEquals('engineer', $newUser->role);
        $this->assertNotNull($newUser->onboarding_token);

        $newEngineer = Engineer::where('user_id', $newUser->id)->first();
        $this->assertNotNull($newEngineer);
        $this->assertEquals(40, $newEngineer->service_radius_miles);

        // Verify welcome mail was queued
        Mail::assertQueued(EngineerWelcomeMail::class, function ($mail) use ($newUser) {
            return $mail->user->email === $newUser->email;
        });
    }

    public function test_admin_service_catalogue_is_locked_and_managed(): void
    {
        $service = Service::where('is_system', true)->first();
        $serviceId = $service->id;

        // 1. Creating new service is disabled (404/405)
        $createResponse = $this->postJson('/api/admin/services', [
            'name' => 'Custom Random Service',
            'description' => 'Should be rejected',
            'price_from' => 99.00,
        ], $this->adminHeaders());
        $this->assertContains($createResponse->status(), [404, 405]);

        // 2. Deleting service is disabled (404/405)
        $delResponse = $this->deleteJson("/api/admin/services/{$serviceId}", [], $this->adminHeaders());
        $this->assertContains($delResponse->status(), [404, 405]);

        // 3. Renaming system service is rejected with 422
        $renameResponse = $this->putJson("/api/admin/services/{$serviceId}", [
            'name' => 'Attempted New Name',
        ], $this->adminHeaders());
        $renameResponse->assertStatus(422);

        // 4. Updating price and description on system service succeeds
        $updateResponse = $this->putJson("/api/admin/services/{$serviceId}", [
            'price_from' => 275.00,
            'description' => 'Updated professional inspection description.',
            'duration_minutes' => 180,
        ], $this->adminHeaders());
        $updateResponse->assertStatus(200);

        $this->assertEquals(275.00, (float)$service->fresh()->price_from);
    }

    public function test_admin_can_approve_payout_request(): void
    {
        $engineer = Engineer::first();

        // Create available earning
        $job = Job::first();
        Earning::create([
            'engineer_id' => $engineer->id,
            'job_id' => $job->id,
            'gross_amount' => 200.00,
            'platform_fee' => 30.00,
            'net_amount' => 170.00,
            'status' => 'available',
        ]);

        $payout = PayoutRequest::create([
            'engineer_id' => $engineer->id,
            'reference_number' => 'PAY-TEST-999',
            'amount' => 150.00,
            'status' => 'pending',
        ]);

        $response = $this->postJson("/api/admin/payouts/{$payout->id}/approve", [
            'admin_notes' => 'Sent via Barclays BACS faster payments.',
        ], $this->adminHeaders());

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals('processed', $payout->fresh()->status);
    }

    public function test_admin_content_and_inquiries_management(): void
    {
        // 1. Categories and Articles
        $catResponse = $this->postJson('/api/admin/categories', [
            'name' => 'Winterizing Tips',
        ], $this->adminHeaders());
        $catResponse->assertStatus(201);
        $catId = $catResponse->json('data.id');

        $artResponse = $this->postJson('/api/admin/articles', [
            'title' => 'Top 5 Steps for Caravan Winter Prep',
            'category_id' => $catId,
            'content' => 'Prevent freezing pipes and water heater damage...',
            'is_published' => true,
        ], $this->adminHeaders());
        $artResponse->assertStatus(201);
        $artId = $artResponse->json('data.id');

        // Toggle publish
        $toggleResponse = $this->postJson("/api/admin/articles/{$artId}/toggle-publish", [], $this->adminHeaders());
        $toggleResponse->assertStatus(200);
        $this->assertFalse($toggleResponse->json('data.is_published'));

        // 2. Contacts resolution
        $message = ContactMessage::create([
            'name' => 'David Brown',
            'email' => 'david@example.com',
            'message' => 'Do you service horseboxes with living quarters?',
            'is_resolved' => false,
        ]);

        $resolveResponse = $this->putJson("/api/admin/contacts/{$message->id}/resolve", [
            'is_resolved' => true,
        ], $this->adminHeaders());
        $resolveResponse->assertStatus(200);
        $this->assertTrue($message->fresh()->is_resolved);

        // 3. Subscribers CSV export
        Subscriber::create([
            'email' => 'caravaner99@example.com',
            'is_active' => true,
        ]);

        $exportResponse = $this->get('/api/admin/subscribers/export', $this->adminHeaders());
        $exportResponse->assertStatus(200)
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_can_manage_reviews_moderation_via_api(): void
    {
        $engineer = Engineer::first();
        $job = Job::first();

        $review = Review::create([
            'job_id' => $job->id,
            'engineer_id' => $engineer->id,
            'token' => Str::random(60),
            'overall_rating' => 5,
            'comment' => 'Brilliant job on the caravan damp inspection.',
            'is_published' => false,
        ]);

        // 1. List reviews via API
        $listResponse = $this->getJson('/api/admin/reviews', $this->adminHeaders());
        $listResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        // 2. Toggle publish to true
        $toggleResponse = $this->postJson("/api/admin/reviews/{$review->id}/toggle-publish", [], $this->adminHeaders());
        $toggleResponse->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertTrue($review->fresh()->is_published);
        $this->assertNotNull($review->fresh()->published_at);

        // 3. Toggle back to false
        $toggleResponse2 = $this->postJson("/api/admin/reviews/{$review->id}/toggle-publish", [], $this->adminHeaders());
        $toggleResponse2->assertStatus(200);
        $this->assertFalse($review->fresh()->is_published);

        // 4. Delete review
        $deleteResponse = $this->deleteJson("/api/admin/reviews/{$review->id}", [], $this->adminHeaders());
        $deleteResponse->assertStatus(200);
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }
}
