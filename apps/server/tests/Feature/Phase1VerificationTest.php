<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\Job;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Phase1VerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-05 10:00:00'); // Fixed Tuesday: results must not depend on the weekday CI runs
        $this->seed();
    }

    public function test_booking_store_aligns_deposit_amount_with_total_amount(): void
    {
        $service = Service::where('slug', 'motorhome-habitation-check')->first()
            ?? Service::first();

        $response = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'customer_name' => 'Alice Test',
            'customer_email' => 'alice.test@example.com',
            'customer_phone' => '07700900111',
            'customer_address' => '10 Test Lane',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(5)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'motorhome',
        ]);

        $response->assertStatus(201);
        $bookingData = $response->json('data.booking');

        $this->assertEquals($bookingData['total_amount'], $bookingData['deposit_amount']);
        $this->assertGreaterThan(0, $bookingData['deposit_amount']);
    }

    public function test_dual_triggered_matching_and_email_is_idempotent(): void
    {
        Mail::fake();

        $engineer = Engineer::firstOrFail();

        $booking = Booking::create([
            'reference' => 'MCS-TEST-DUAL-1',
            'customer_name' => 'Charlie Dual',
            'customer_email' => 'charlie.dual@example.com',
            'customer_phone' => '07700900888',
            'customer_address' => '88 Leeds Road',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(4)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'total_amount' => 260.00,
            'deposit_amount' => 260.00,
            'status' => 'pending',
            'payment_status' => 'pending',
            'notes' => "[REF:eng={$engineer->id}:flyer=1]",
            'stripe_payment_intent_id' => 'pi_test_dual_intent_1',
        ]);

        // 1. Verify checkout trigger
        $verifyRes = $this->postJson('/api/booking/verify-checkout', [
            'booking_reference' => $booking->reference,
            'session_id' => 'cs_test_mock_dual_1',
        ]);
        $verifyRes->assertStatus(200);

        $booking->refresh();
        $this->assertEquals('assigned', $booking->status);
        $this->assertNotNull($booking->confirmation_email_sent_at);
        $this->assertEquals(1, Job::where('booking_id', $booking->id)->count());

        // 2. Webhook trigger for the same booking
        $webhookPayload = [
            'id' => 'evt_test_dual_wh_1',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_dual_wh_1',
                    'client_reference_id' => $booking->reference,
                    'payment_intent' => 'pi_test_dual_intent_1',
                    'payment_status' => 'unpaid',
                    'metadata' => [
                        'booking_id' => (string) $booking->id,
                        'booking_reference' => $booking->reference,
                    ],
                ],
            ],
        ];

        $webhookRes = $this->postJson('/api/webhooks/stripe', $webhookPayload);
        $webhookRes->assertStatus(200);

        // Assert job is not duplicated
        $this->assertEquals(1, Job::where('booking_id', $booking->id)->count());

        // Assert confirmation email sent exactly once
        Mail::assertQueued(BookingConfirmedMail::class, 1);
    }

    public function test_engineer_application_approval_generates_slug(): void
    {
        Mail::fake();

        $application = EngineerApplication::create([
            'name' => 'Robert Applicant',
            'email' => 'robert.app@example.com',
            'phone' => '07111222333',
            'postcode' => 'LS2 9NZ',
            'radius_miles' => 25,
            'status' => 'pending',
        ]);

        $admin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($admin, 'web')->post("/admin/applications/{$application->id}/approve");
        $response->assertRedirect();

        $engineer = Engineer::whereHas('user', fn ($q) => $q->where('email', 'robert.app@example.com'))->first();
        $this->assertNotNull($engineer);
        $this->assertEquals('robert-applicant', $engineer->slug);

        // Verify public profile endpoint resolves the newly approved engineer
        $profileRes = $this->getJson("/api/engineers/{$engineer->slug}/public-profile");
        $profileRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Robert Applicant',
                    'slug' => 'robert-applicant',
                ],
            ]);
    }

    public function test_admin_bookings_unassigned_filter(): void
    {
        $admin = User::where('role', 'super_admin')->first();

        // Create an unassigned booking
        $unassigned = Booking::create([
            'reference' => 'MCS-TEST-UNASSIGNED-1',
            'customer_name' => 'Unassigned Customer',
            'customer_email' => 'unassigned@example.com',
            'customer_phone' => '07700900999',
            'customer_address' => '99 Island Road',
            'customer_postcode' => 'ZE1 0AA', // Shetland (no engineers covering)
            'preferred_date' => now()->addDays(5)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'total_amount' => 260.00,
            'deposit_amount' => 260.00,
            'status' => 'confirmed',
            'payment_status' => 'authorized',
        ]);

        $response = $this->actingAs($admin, 'web')->get('/admin/bookings?status=unassigned');
        $response->assertStatus(200);
        $response->assertSee('MCS-TEST-UNASSIGNED-1');
    }
}
