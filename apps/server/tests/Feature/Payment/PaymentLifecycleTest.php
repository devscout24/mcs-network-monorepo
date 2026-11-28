<?php

namespace Tests\Feature\Payment;

use App\Mail\BookingCancelledMail;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentRefundedMail;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->adminUser = User::where('role', 'super_admin')->first();
    }

    public function test_admin_can_cancel_booking_and_release_payment_hold(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-TEST-CANCEL-1',
            'customer_name' => 'John Cancel',
            'customer_email' => 'john.cancel@example.com',
            'customer_phone' => '07700900111',
            'customer_address' => '12 Cancel Lane',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(2)->toDateString(),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'total_amount' => 150.00,
            'deposit_amount' => 37.50,
            'status' => 'confirmed',
            'payment_status' => 'authorized',
            'stripe_payment_intent_id' => 'pi_test_hold_12345',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
            'amount' => 150.00,
            'currency' => 'gbp',
            'status' => 'authorized',
        ]);

        // 1. Cancel via Web Admin
        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/bookings/{$booking->id}/cancel", [
                'cancellation_reason' => 'Customer requested date change before dispatch',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $freshBooking = $booking->fresh();
        $this->assertEquals('cancelled', $freshBooking->status);
        $this->assertEquals('refunded', $freshBooking->payment_status);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_hold_12345',
            'status' => 'refunded',
        ]);

        Mail::assertQueued(BookingCancelledMail::class, function ($mail) use ($booking) {
            return $mail->hasTo('john.cancel@example.com') &&
                   $mail->booking->id === $booking->id;
        });
    }

    public function test_admin_can_refund_captured_booking_full_or_partial(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-TEST-REFUND-1',
            'customer_name' => 'Sarah Refund',
            'customer_email' => 'sarah.refund@example.com',
            'customer_phone' => '07700900222',
            'customer_address' => '45 Refund Road',
            'customer_postcode' => 'LS2 2BB',
            'preferred_date' => now()->subDay()->toDateString(),
            'preferred_time_slot' => 'Afternoon (12:00 - 16:00)',
            'total_amount' => 200.00,
            'deposit_amount' => 50.00,
            'status' => 'completed',
            'payment_status' => 'captured',
            'stripe_payment_intent_id' => 'pi_test_captured_67890',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
            'amount' => 200.00,
            'captured_amount' => 200.00,
            'currency' => 'gbp',
            'status' => 'captured',
        ]);

        // Process partial refund via Web Admin
        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/bookings/{$booking->id}/refund", [
                'refund_amount' => 75.00,
                'reason' => 'Goodwill gesture for delay',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $freshBooking = $booking->fresh();
        // Since job was completed, booking status should remain completed while payment status is refunded
        $this->assertEquals('completed', $freshBooking->status);
        $this->assertEquals('refunded', $freshBooking->payment_status);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_captured_67890',
            'status' => 'refunded',
            'refunded_amount' => 75.00,
        ]);

        Mail::assertQueued(PaymentRefundedMail::class, function ($mail) use ($booking) {
            return $mail->hasTo('sarah.refund@example.com') &&
                   $mail->refundAmount === 75.00;
        });
    }

    public function test_admin_api_can_process_refund(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-TEST-REFUND-API',
            'customer_name' => 'API Refund User',
            'customer_email' => 'api.refund@example.com',
            'customer_phone' => '07700900333',
            'customer_address' => '78 API Street',
            'customer_postcode' => 'LS3 3CC',
            'preferred_date' => now()->toDateString(),
            'total_amount' => 100.00,
            'status' => 'completed',
            'payment_status' => 'captured',
            'stripe_payment_intent_id' => 'pi_test_api_ref_111',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
            'amount' => 100.00,
            'captured_amount' => 100.00,
            'currency' => 'gbp',
            'status' => 'captured',
        ]);

        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->postJson("/api/admin/bookings/{$booking->id}/refund", [
                'refund_amount' => 50.00,
                'reason' => 'Customer service credit',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'status' => 'refunded',
            'refunded_amount' => 50.00,
        ]);
    }

    public function test_expire_pending_bookings_command_cleans_up_abandoned_drafts(): void
    {
        // 1. Stale draft (> 30 mins old)
        $staleBooking = Booking::create([
            'reference' => 'MCS-STALE-DRAFT-1',
            'customer_name' => 'Stale User',
            'customer_email' => 'stale@example.com',
            'customer_phone' => '07700900444',
            'customer_address' => '99 Stale Road',
            'customer_postcode' => 'LS4 4DD',
            'preferred_date' => now()->addDays(3)->toDateString(),
            'total_amount' => 120.00,
            'status' => 'pending',
            'payment_status' => 'pending',
            'stripe_payment_intent_id' => 'pi_test_stale_999',
        ]);
        Booking::where('id', $staleBooking->id)->update(['created_at' => now()->subMinutes(45)]);

        // 2. Fresh draft (< 30 mins old)
        $freshDraft = Booking::create([
            'reference' => 'MCS-FRESH-DRAFT-2',
            'customer_name' => 'Fresh User',
            'customer_email' => 'fresh@example.com',
            'customer_phone' => '07700900555',
            'customer_address' => '100 Fresh Road',
            'customer_postcode' => 'LS4 4DD',
            'preferred_date' => now()->addDays(3)->toDateString(),
            'total_amount' => 120.00,
            'status' => 'pending',
            'payment_status' => 'pending',
            'stripe_payment_intent_id' => 'pi_test_fresh_888',
        ]);
        Booking::where('id', $freshDraft->id)->update(['created_at' => now()->subMinutes(10)]);

        // Execute command
        $this->artisan('bookings:expire-pending --minutes=30')
            ->expectsOutputToContain('Scanning for abandoned booking drafts')
            ->assertExitCode(0);

        // Stale draft should be cancelled
        $this->assertEquals('cancelled', $staleBooking->fresh()->status);
        $this->assertEquals('failed', $staleBooking->fresh()->payment_status);

        // Fresh draft should remain pending
        $this->assertEquals('pending', $freshDraft->fresh()->status);
        $this->assertEquals('pending', $freshDraft->fresh()->payment_status);
    }

    public function test_webhook_payment_failed_dispatches_email_and_marks_failed(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-FAIL-PAY-1',
            'customer_name' => 'Fail User',
            'customer_email' => 'fail@example.com',
            'customer_phone' => '07700900666',
            'customer_address' => '1 Fail Way',
            'customer_postcode' => 'LS5 5EE',
            'preferred_date' => now()->addDays(2)->toDateString(),
            'total_amount' => 130.00,
            'status' => 'pending',
            'payment_status' => 'pending',
            'stripe_payment_intent_id' => 'pi_test_fail_webhook_001',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_fail_webhook_001',
            'amount' => 130.00,
            'currency' => 'gbp',
            'status' => 'pending',
        ]);

        $payload = [
            'id' => 'evt_test_payment_failed_999',
            'type' => 'payment_intent.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'pi_test_fail_webhook_001',
                    'last_payment_error' => [
                        'message' => 'Insufficient funds on test card',
                    ],
                ],
            ],
        ];

        $response = $this->postJson('/api/webhooks/stripe', $payload);
        $response->assertStatus(200)->assertJson(['received' => true]);

        $this->assertEquals('failed', $booking->fresh()->payment_status);
        $this->assertDatabaseHas('payments', [
            'stripe_payment_intent_id' => 'pi_test_fail_webhook_001',
            'status' => 'failed',
            'failure_message' => 'Insufficient funds on test card',
        ]);

        Mail::assertQueued(PaymentFailedMail::class, function ($mail) use ($booking) {
            return $mail->hasTo('fail@example.com') &&
                   $mail->booking->id === $booking->id;
        });
    }

    public function test_webhook_charge_refunded_dispatches_email_and_updates_ledger(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-WEBHOOK-REFUND-1',
            'customer_name' => 'Webhook Refund User',
            'customer_email' => 'wh.refund@example.com',
            'customer_phone' => '07700900777',
            'customer_address' => '2 WH Way',
            'customer_postcode' => 'LS6 6FF',
            'preferred_date' => now()->toDateString(),
            'total_amount' => 180.00,
            'status' => 'completed',
            'payment_status' => 'captured',
            'stripe_payment_intent_id' => 'pi_test_wh_ref_999',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_wh_ref_999',
            'amount' => 180.00,
            'captured_amount' => 180.00,
            'currency' => 'gbp',
            'status' => 'captured',
        ]);

        $payload = [
            'id' => 'evt_test_charge_refunded_888',
            'type' => 'charge.refunded',
            'data' => [
                'object' => [
                    'payment_intent' => 'pi_test_wh_ref_999',
                    'amount_refunded' => 18000, // in pence (£180.00)
                ],
            ],
        ];

        $response = $this->postJson('/api/webhooks/stripe', $payload);
        $response->assertStatus(200)->assertJson(['received' => true]);

        $this->assertEquals('refunded', $booking->fresh()->payment_status);
        $this->assertEquals('completed', $booking->fresh()->status); // Completed status preserved

        $this->assertDatabaseHas('payments', [
            'stripe_payment_intent_id' => 'pi_test_wh_ref_999',
            'status' => 'refunded',
            'refunded_amount' => 180.00,
        ]);

        Mail::assertQueued(PaymentRefundedMail::class, function ($mail) {
            return $mail->hasTo('wh.refund@example.com') &&
                   $mail->refundAmount === 180.00;
        });
    }
}
