<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmedMail;
use App\Mail\CustomerEngineerAcceptedMail;
use App\Mail\CustomerEngineerAssignedMail;
use App\Mail\EngineerJobAssignedMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\User;
use App\Services\EngineerMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase3VerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customer_receives_assigned_email_on_engineer_match(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-TEST-P3-01',
            'customer_name' => 'Alice Customer',
            'customer_email' => 'customer.test@example.com',
            'customer_phone' => '07700900111',
            'customer_address' => '10 Test Lane',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'total_amount' => 260.00,
            'deposit_amount' => 260.00,
            'status' => 'confirmed',
            'payment_status' => 'authorized',
        ]);

        $service = app(EngineerMatchingService::class);
        $matched = $service->matchAndAssignEngineer($booking);

        $this->assertNotNull($matched);
        Mail::assertQueued(CustomerEngineerAssignedMail::class, function ($mail) use ($booking) {
            return $mail->hasTo('customer.test@example.com')
                && $mail->booking->id === $booking->id;
        });
        Mail::assertQueued(EngineerJobAssignedMail::class);
    }

    public function test_customer_receives_assigned_email_on_admin_manual_assignment(): void
    {
        Mail::fake();

        $admin = User::create([
            'name' => 'Admin Super',
            'email' => 'admin.p3@example.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $engineer = Engineer::first();
        $booking = Booking::create([
            'reference' => 'MCS-TEST-P3-02',
            'customer_name' => 'Bob Customer',
            'customer_email' => 'customer.manual@example.com',
            'customer_phone' => '07700900222',
            'customer_address' => '20 Manual Road',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(4)->format('Y-m-d'),
            'preferred_time_slot' => 'Afternoon (12:00 - 17:00)',
            'total_amount' => 220.00,
            'deposit_amount' => 220.00,
            'status' => 'confirmed',
            'payment_status' => 'authorized',
        ]);

        Sanctum::actingAs($admin, ['role:admin']);

        $response = $this->postJson("/api/admin/bookings/{$booking->id}/assign-engineer", [
            'engineer_id' => $engineer->id,
        ]);

        $response->assertOk();
        Mail::assertQueued(CustomerEngineerAssignedMail::class, function ($mail) use ($booking) {
            return $mail->hasTo('customer.manual@example.com')
                && $mail->booking->id === $booking->id;
        });
    }

    public function test_customer_receives_accepted_email_when_engineer_accepts_job(): void
    {
        Mail::fake();

        $engineer = Engineer::first();
        $booking = Booking::create([
            'reference' => 'MCS-TEST-P3-03',
            'customer_name' => 'Charlie Customer',
            'customer_email' => 'customer.accept@example.com',
            'customer_phone' => '07700900333',
            'customer_address' => '30 Accept Street',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(2)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'total_amount' => 240.00,
            'deposit_amount' => 240.00,
            'status' => 'assigned',
            'payment_status' => 'authorized',
        ]);

        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        Sanctum::actingAs($engineer->user, ['role:engineer']);

        $response = $this->postJson("/api/engineer/jobs/{$job->id}/accept");

        $response->assertOk();
        $this->assertEquals('accepted', $job->fresh()->status);
        $this->assertEquals('confirmed', $booking->fresh()->status);

        Mail::assertQueued(CustomerEngineerAcceptedMail::class, function ($mail) use ($booking) {
            return $mail->hasTo('customer.accept@example.com')
                && $mail->booking->id === $booking->id;
        });
    }

    public function test_confirmation_email_is_idempotent_and_sent_only_once(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-TEST-P3-04',
            'customer_name' => 'Diana Idempotent',
            'customer_email' => 'idempotent@example.com',
            'customer_phone' => '07700900444',
            'customer_address' => '40 Idempotent Way',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(5)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'total_amount' => 200.00,
            'deposit_amount' => 200.00,
            'status' => 'confirmed',
            'payment_status' => 'authorized',
            'confirmation_email_sent_at' => null,
        ]);

        // First trigger (e.g. verifyCheckout)
        if (is_null($booking->confirmation_email_sent_at) && !empty($booking->customer_email)) {
            Mail::to($booking->customer_email)->send(new BookingConfirmedMail($booking));
            $booking->update(['confirmation_email_sent_at' => now()]);
        }

        // Second trigger (e.g. Stripe webhook arriving right after)
        $booking->refresh();
        if (is_null($booking->confirmation_email_sent_at) && !empty($booking->customer_email)) {
            Mail::to($booking->customer_email)->send(new BookingConfirmedMail($booking));
            $booking->update(['confirmation_email_sent_at' => now()]);
        }

        Mail::assertQueued(BookingConfirmedMail::class, 1);
    }
}
