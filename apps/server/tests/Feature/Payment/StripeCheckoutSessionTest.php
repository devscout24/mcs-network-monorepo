<?php

namespace Tests\Feature\Payment;

use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StripeCheckoutSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_booking_creation_generates_stripe_checkout_payment_url(): void
    {
        $service = Service::where('is_active', true)->first();

        $payload = [
            'service_ids' => [$service->id],
            'customer_name' => 'Charlie Checkout',
            'customer_email' => 'charlie@example.com',
            'customer_phone' => '07700900111',
            'customer_address' => '50 Checkout Way',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(4)->toDateString(),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'motorhome',
        ];

        $response = $this->postJson('/api/bookings', $payload);

        $response->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'booking' => ['id', 'reference', 'total_amount'],
                    'payment' => ['payment_url', 'session_id', 'amount', 'currency'],
                ],
            ]);

        $paymentUrl = $response->json('data.payment.payment_url');
        $sessionId = $response->json('data.payment.session_id');

        $this->assertNotEmpty($paymentUrl);
        $this->assertNotEmpty($sessionId);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $response->json('data.booking.id'),
            'status' => 'pending',
        ]);
    }

    public function test_verify_checkout_endpoint_confirms_booking_and_dispatches_email(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-CHECKOUT-VERIFY-1',
            'customer_name' => 'Diana Verify',
            'customer_email' => 'diana@example.com',
            'customer_phone' => '07700900222',
            'customer_address' => '12 Verify Lane',
            'customer_postcode' => 'LS2 2BB',
            'preferred_date' => now()->addDays(5)->toDateString(),
            'preferred_time_slot' => 'Afternoon (12:00 - 16:00)',
            'total_amount' => 175.00,
            'deposit_amount' => 43.75,
            'status' => 'pending',
            'payment_status' => 'pending',
            'stripe_payment_intent_id' => 'pi_test_verify_session_999',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
            'amount' => 175.00,
            'currency' => 'gbp',
            'status' => 'pending',
        ]);

        $response = $this->postJson('/api/booking/verify-checkout', [
            'booking_reference' => $booking->reference,
            'session_id' => 'cs_test_mock_12345',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $freshBooking = $booking->fresh();
        $this->assertContains($freshBooking->status, ['confirmed', 'assigned']);
        $this->assertEquals('authorized', $freshBooking->payment_status);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'status' => 'authorized',
        ]);

        Mail::assertQueued(BookingConfirmedMail::class, function ($mail) use ($booking) {
            return $mail->hasTo('diana@example.com') &&
                   $mail->booking->id === $booking->id;
        });
    }

    public function test_webhook_checkout_session_completed_confirms_booking(): void
    {
        Mail::fake();

        $booking = Booking::create([
            'reference' => 'MCS-WH-CHECKOUT-1',
            'customer_name' => 'Edward Webhook',
            'customer_email' => 'edward@example.com',
            'customer_phone' => '07700900333',
            'customer_address' => '34 Webhook Road',
            'customer_postcode' => 'LS3 3CC',
            'preferred_date' => now()->addDays(6)->toDateString(),
            'total_amount' => 190.00,
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        $payload = [
            'id' => 'evt_test_checkout_session_completed_777',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_wh_session_777',
                    'client_reference_id' => $booking->reference,
                    'payment_intent' => 'pi_test_wh_created_intent_777',
                    'payment_status' => 'unpaid', // manual capture hold
                    'metadata' => [
                        'booking_id' => (string) $booking->id,
                        'booking_reference' => $booking->reference,
                    ],
                ],
            ],
        ];

        $response = $this->postJson('/api/webhooks/stripe', $payload);
        $response->assertStatus(200)->assertJson(['received' => true]);

        $freshBooking = $booking->fresh();
        $this->assertContains($freshBooking->status, ['confirmed', 'assigned']);
        $this->assertEquals('authorized', $freshBooking->payment_status);
        $this->assertEquals('pi_test_wh_created_intent_777', $freshBooking->stripe_payment_intent_id);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_wh_created_intent_777',
            'status' => 'authorized',
        ]);

        Mail::assertQueued(BookingConfirmedMail::class, function ($mail) use ($booking) {
            return $mail->hasTo('edward@example.com') &&
                   $mail->booking->id === $booking->id;
        });
    }
}
