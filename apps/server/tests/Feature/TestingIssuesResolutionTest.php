<?php

namespace Tests\Feature;

use App\Mail\EngineerApplicationReceivedMail;
use App\Mail\EngineerApplicationRejectedMail;
use App\Mail\NewsletterBroadcastMail;
use App\Mail\NewsletterWelcomeMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\Job;
use App\Models\NewsletterCampaign;
use App\Models\Service;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TestingIssuesResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function adminHeaders(): array
    {
        $admin = User::where('role', 'super_admin')->first();
        if (!$admin) {
            $admin = User::factory()->create(['role' => 'super_admin']);
        }
        $token = $admin->createToken('test-admin-token', ['role:admin'])->plainTextToken;

        return [
            'Authorization' => "Bearer {$token}",
            'Accept' => 'application/json',
        ];
    }

    /**
     * Issue 5: Engineer application should NOT auto-default to 1 year experience when omitted or trainee.
     * Issue 6: Applicant receives EngineerApplicationReceivedMail upon applying.
     * Issue 7: Valid UK postcode is accepted.
     */
    public function test_engineer_application_nullable_experience_and_receipt_mail(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/engineers/apply', [
            'fullName' => 'Robin Hood',
            'email' => 'robin@sherwood.co.uk',
            'phone' => '07111222333',
            'location' => 'NG1 1AA',
            'message' => 'Trainee technician keen to learn caravan maintenance.',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $app = EngineerApplication::where('email', 'robin@sherwood.co.uk')->first();
        $this->assertNotNull($app);
        $this->assertNull($app->experience_years, 'Experience must be null when not provided, NOT defaulted to 1 year');
        $this->assertEquals('NG1 1AA', $app->postcode);

        Mail::assertQueued(EngineerApplicationReceivedMail::class, function ($mail) use ($app) {
            return $mail->application->id === $app->id && $mail->hasTo('robin@sherwood.co.uk');
        });
    }

    /**
     * Issue 6: Rejection sends EngineerApplicationRejectedMail to applicant with reason.
     */
    public function test_engineer_application_rejection_sends_notification_mail(): void
    {
        Mail::fake();

        $app = EngineerApplication::create([
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'phone' => '07888999000',
            'postcode' => 'LS1 1BA',
            'status' => 'pending',
        ]);

        $response = $this->postJson("/api/admin/applications/{$app->id}/reject", [
            'admin_notes' => 'Currently out of operational service radius.',
        ], $this->adminHeaders());

        $response->assertStatus(200);

        $app->refresh();
        $this->assertEquals('rejected', $app->status);

        Mail::assertQueued(EngineerApplicationRejectedMail::class, function ($mail) use ($app) {
            return $mail->application->id === $app->id &&
                   $mail->hasTo('john.doe@example.com') &&
                   $mail->reason === 'Currently out of operational service radius.';
        });
    }

    /**
     * Issue 7: Postcode validation rejects strings longer than 10 characters or invalid formats.
     */
    public function test_postcode_validation_rejects_strings_longer_than_10_characters(): void
    {
        $response = $this->postJson('/api/engineers/apply', [
            'fullName' => 'Bad Postcode User',
            'email' => 'bad.postcode@example.com',
            'phone' => '07111222444',
            'location' => 'Et omnis corrupti d', // 19 chars text that caused SQL truncate
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['postcode']);
    }

    /**
     * Issue 7: Admin approval of an engineer application handles postcodes safely.
     */
    public function test_admin_approval_creates_engineer_safely(): void
    {
        Mail::fake();

        $app = EngineerApplication::create([
            'name' => 'Sarah Connor',
            'email' => 'sarah.c@techcom.co.uk',
            'phone' => '07555666777',
            'postcode' => 'SW1A 1AA',
            'experience_years' => null,
            'status' => 'pending',
        ]);

        $response = $this->postJson("/api/admin/applications/{$app->id}/approve", [
            'service_radius_miles' => 25,
        ], $this->adminHeaders());

        $response->assertStatus(200);

        $user = User::where('email', 'sarah.c@techcom.co.uk')->first();
        $this->assertNotNull($user);

        $engineer = Engineer::where('user_id', $user->id)->first();
        $this->assertNotNull($engineer);
        $this->assertEquals('SW1A 1AA', $engineer->postcode);
    }

    /**
     * Set-Password Email Fix: Ensure setupUrl contains candidate email and verify-token resolves it.
     */
    public function test_engineer_welcome_mail_setup_url_and_token_verification(): void
    {
        $user = User::factory()->create([
            'email' => 'candidate.verified@example.com',
            'role' => 'engineer',
            'onboarding_token' => 'mock-token-xyz-12345',
            'onboarding_token_expires_at' => now()->addDays(7),
        ]);

        $mailable = new \App\Mail\EngineerWelcomeMail($user, $user->onboarding_token);
        $content = $mailable->content();
        $setupUrl = $content->with['setupUrl'];

        $this->assertStringContainsString('token=mock-token-xyz-12345', $setupUrl);
        $this->assertStringContainsString('email=candidate.verified%40example.com', $setupUrl);

        // Verify API endpoint resolves token to real candidate email
        $verifyResponse = $this->getJson('/api/engineer/verify-token?token=mock-token-xyz-12345');
        $verifyResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => 'candidate.verified@example.com',
                    'valid' => true,
                ],
            ]);
    }

    /**
     * Issue 3: Newsletter subscription dispatches welcome email and unsubscribe endpoint works.
     */
    public function test_newsletter_welcome_mail_and_unsubscribe(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/newsletter/subscribe', [
            'email' => 'newsletter.fan@example.com',
            'source' => 'footer',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('subscribers', [
            'email' => 'newsletter.fan@example.com',
            'is_active' => true,
        ]);

        Mail::assertQueued(NewsletterWelcomeMail::class, function ($mail) {
            return $mail->hasTo('newsletter.fan@example.com');
        });

        // Test Unsubscribe
        $unsubResponse = $this->postJson('/api/newsletter/unsubscribe', [
            'email' => 'newsletter.fan@example.com',
        ]);

        $unsubResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('subscribers', [
            'email' => 'newsletter.fan@example.com',
            'is_active' => false,
        ]);
    }

    /**
     * Issue 1: Service image field can be stored and is retrieved in public API.
     */
    public function test_service_image_persists_and_resolves(): void
    {
        $service = Service::create([
            'name' => 'Custom Solar Installation',
            'slug' => 'custom-solar-installation',
            'category' => 'electrical',
            'description' => 'Solar panel mounting and inverter wiring.',
            'base_price' => 450.00,
            'duration_minutes' => 180,
            'image' => '/storage/services/test-solar.jpg',
            'is_active' => true,
            'sort_order' => 99,
        ]);

        $this->assertEquals('/storage/services/test-solar.jpg', $service->image);

        $response = $this->getJson('/api/services');
        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    /**
     * Newsletter Phase 2: Admin can broadcast campaigns to active subscribers.
     */
    public function test_admin_can_broadcast_newsletter_campaign_to_active_subscribers(): void
    {
        Mail::fake();

        // Seed 2 active and 1 inactive subscriber
        Subscriber::create(['email' => 'active1@example.com', 'is_active' => true]);
        Subscriber::create(['email' => 'active2@example.com', 'is_active' => true]);
        Subscriber::create(['email' => 'unsubbed@example.com', 'is_active' => false]);

        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin, 'web')->post('/admin/subscribers/broadcast', [
            'subject' => 'Spring Touring & Safety Inspection Special',
            'preview_text' => 'Get your tourer ready for the bank holiday weekend.',
            'content' => 'Full chassis, gas pressure, and electrical health check recommendations.',
            'cta_text' => 'Book Habitation Check',
            'cta_url' => 'https://mcsnetwork.co.uk/services/habitation-checks',
        ]);

        $response->assertStatus(302)
            ->assertSessionHas('success');

        // Verify campaign stored in database
        $campaign = NewsletterCampaign::where('subject', 'Spring Touring & Safety Inspection Special')->first();
        $this->assertNotNull($campaign);
        $this->assertEquals('sent', $campaign->status);
        $this->assertEquals(2, $campaign->recipient_count);

        // Verify broadcast emails queued for active subscribers only
        Mail::assertQueued(NewsletterBroadcastMail::class, function ($mail) {
            return $mail->hasTo('active1@example.com');
        });
        Mail::assertQueued(NewsletterBroadcastMail::class, function ($mail) {
            return $mail->hasTo('active2@example.com');
        });
        Mail::assertNotQueued(NewsletterBroadcastMail::class, function ($mail) {
            return $mail->hasTo('unsubbed@example.com');
        });
    }

    /**
     * Newsletter Phase 2: Admin can dispatch test preview email.
     */
    public function test_admin_can_send_test_preview_newsletter(): void
    {
        Mail::fake();

        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin, 'web')->post('/admin/subscribers/test-email', [
            'test_email' => 'editor@mcsnetwork.co.uk',
            'subject' => 'Pre-Season Habitation Checks',
            'preview_text' => 'Testing preview delivery.',
            'content' => 'This is a test draft for editorial review.',
        ]);

        $response->assertStatus(302)
            ->assertSessionHas('success');

        Mail::assertQueued(NewsletterBroadcastMail::class, function ($mail) {
            return $mail->hasTo('editor@mcsnetwork.co.uk');
        });
    }

    /**
     * Newsletter Phase 2: API Admin endpoint for broadcast.
     */
    public function test_api_admin_can_broadcast_newsletter_campaign(): void
    {
        Mail::fake();

        Subscriber::create(['email' => 'subscriber.api@example.com', 'is_active' => true]);

        $response = $this->postJson('/api/admin/subscribers/broadcast', [
            'subject' => 'Winter Storage Safety Bulletin',
            'preview_text' => 'Drain down water heaters before freezing temperatures.',
            'content' => 'Protect your caravan plumbing from frost damage.',
        ], $this->adminHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('newsletter_campaigns', [
            'subject' => 'Winter Storage Safety Bulletin',
        ]);
    }

    /**
     * Engineer Application: Reject duplicate email submissions.
     */
    public function test_engineer_application_rejects_duplicate_email(): void
    {
        Mail::fake();

        $payload = [
            'fullName' => 'First Submission',
            'email' => 'duplicate.candidate@example.co.uk',
            'phone' => '07123456789',
            'location' => 'LS1 1AA',
            'message' => 'First application.',
        ];

        // 1. First submission succeeds
        $firstResponse = $this->postJson('/api/engineers/apply', $payload);
        $firstResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        // 2. Second submission with exact same email fails
        $duplicateResponse = $this->postJson('/api/engineers/apply', [
            'fullName' => 'Second Submission',
            'email' => 'duplicate.candidate@example.co.uk',
            'phone' => '07999888777',
            'location' => 'YO1 7AA',
            'message' => 'Trying to apply again.',
        ]);

        $duplicateResponse->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
        $this->assertStringContainsString(
            'already been submitted and is currently under review',
            $duplicateResponse->json('errors.email.0')
        );

        // 3. Case-insensitive duplicate submission fails
        $caseInsensitiveResponse = $this->postJson('/api/engineers/apply', [
            'fullName' => 'Case Insensitive Test',
            'email' => 'DUPLICATE.CANDIDATE@EXAMPLE.CO.UK',
            'phone' => '07999888777',
            'location' => 'YO1 7AA',
        ]);

        $caseInsensitiveResponse->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Engineer Application: Reject if user account already exists.
     */
    public function test_engineer_application_rejects_when_user_already_exists(): void
    {
        Mail::fake();

        User::create([
            'name' => 'Existing Engineer',
            'email' => 'registered.eng@example.com',
            'password' => bcrypt('password123'),
            'role' => 'engineer',
        ]);

        $response = $this->postJson('/api/engineers/apply', [
            'fullName' => 'Existing Engineer Applying Again',
            'email' => 'registered.eng@example.com',
            'phone' => '07000111222',
            'location' => 'M1 1AA',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
        $this->assertStringContainsString(
            'account with this email address already exists',
            $response->json('errors.email.0')
        );
    }

    /**
     * Engineer Application: Reject if approved application already exists.
     */
    public function test_engineer_application_rejects_when_approved_application_exists(): void
    {
        Mail::fake();

        EngineerApplication::create([
            'name' => 'Approved Candidate',
            'email' => 'approved.candidate@example.com',
            'phone' => '07555666777',
            'postcode' => 'BD1 1AA',
            'status' => 'approved',
        ]);

        $response = $this->postJson('/api/engineers/apply', [
            'fullName' => 'Approved Candidate Resubmitting',
            'email' => 'approved.candidate@example.com',
            'phone' => '07555666777',
            'location' => 'BD1 1AA',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
        $this->assertStringContainsString(
            'approved application already exists',
            $response->json('errors.email.0')
        );
    }

    /**
     * Engineer Dashboard: Acceptance rate dynamically calculated on accept and decline.
     */
    public function test_engineer_dynamic_acceptance_rate_and_decline_tracking(): void
    {
        $user = User::create([
            'name' => 'Metric Test Engineer',
            'email' => 'metrics.engineer@example.com',
            'password' => bcrypt('Password123!'),
            'role' => 'engineer',
            'is_active' => true,
        ]);

        $engineer = Engineer::create([
            'user_id' => $user->id,
            'slug' => 'metrics-engineer',
            'service_area' => 'Leeds',
            'service_radius_miles' => 30,
            'postcode' => 'LS1 1AA',
            'acceptance_rate' => 100.00,
            'jobs_completed' => 0,
        ]);

        $token = $user->createToken('test-token', ['role:engineer'])->plainTextToken;

        $booking1 = Booking::create([
            'reference' => 'MCS-TEST-001',
            'customer_name' => 'Customer One',
            'customer_email' => 'c1@example.com',
            'customer_phone' => '07111222333',
            'customer_address' => '1 Test Road',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(2),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'total_amount' => 150.00,
            'deposit_amount' => 50.00,
            'status' => 'assigned',
        ]);

        $job1 = Job::create([
            'booking_id' => $booking1->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        $booking2 = Booking::create([
            'reference' => 'MCS-TEST-002',
            'customer_name' => 'Customer Two',
            'customer_email' => 'c2@example.com',
            'customer_phone' => '07444555666',
            'customer_address' => '2 Test Road',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(3),
            'preferred_time_slot' => 'Afternoon (12:00 - 16:00)',
            'total_amount' => 180.00,
            'deposit_amount' => 50.00,
            'status' => 'assigned',
        ]);

        $job2 = Job::create([
            'booking_id' => $booking2->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        // 1. Accept first job -> 1 accepted, 0 declined = 100%
        $acceptResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/engineer/jobs/{$job1->id}/accept");
        $acceptResponse->assertStatus(200);

        $engineer->refresh();
        $this->assertEquals(100.00, (float) $engineer->acceptance_rate);

        // 2. Decline second job -> 1 accepted, 1 declined = 50%
        $declineResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/engineer/jobs/{$job2->id}/decline", [
                'reason' => 'Schedule conflict',
            ]);
        $declineResponse->assertStatus(200);

        $engineer->refresh();
        $this->assertEquals(50.00, (float) $engineer->acceptance_rate);
        $this->assertDatabaseHas('service_jobs', [
            'id' => $job2->id,
            'status' => 'declined',
            'declined_by_engineer_id' => $engineer->id,
        ]);
    }
}
