<?php

namespace Tests\Feature\Payment;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\StripeEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_booking_draft_creation_records_payment_in_ledger(): void
    {
        $service = Service::where('is_active', true)->first();

        $payload = [
            'service_ids' => [$service->id],
            'customer_name' => 'Alice Test',
            'customer_email' => 'alice@example.com',
            'customer_phone' => '07700900123',
            'customer_address' => '10 Test Street',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(5)->toDateString(),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'motorhome',
        ];

        $response = $this->postJson('/api/bookings', $payload);

        $response->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'booking' => ['id', 'reference', 'total_amount'],
                    'payment' => ['payment_url', 'session_id', 'client_secret', 'payment_intent_id', 'amount', 'currency'],
                ],
            ]);

        $bookingId = $response->json('data.booking.id');
        $intentId = $response->json('data.payment.payment_intent_id');

        $this->assertDatabaseHas('payments', [
            'booking_id' => $bookingId,
            'stripe_payment_intent_id' => $intentId,
            'status' => 'pending',
            'currency' => 'gbp',
        ]);
    }

    public function test_booking_confirmation_updates_payment_ledger_status(): void
    {
        $booking = Booking::create([
            'reference' => 'MCS-TEST-' . rand(1000, 9999),
            'customer_name' => 'Bob Test',
            'customer_email' => 'bob@example.com',
            'customer_phone' => '07700900456',
            'customer_address' => '20 Test Road',
            'customer_postcode' => 'LS2 2BB',
            'preferred_date' => now()->addDays(3)->toDateString(),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'total_amount' => 120.00,
            'deposit_amount' => 30.00,
            'status' => 'pending',
            'payment_status' => 'pending',
            'stripe_payment_intent_id' => 'pi_test_' . rand(10000, 99999),
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
            'amount' => 120.00,
            'currency' => 'gbp',
            'status' => 'pending',
        ]);

        $response = $this->postJson('/api/booking/confirm', [
            'booking_reference' => $booking->reference,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals('confirmed', $booking->fresh()->status);
        $this->assertEquals('authorized', $booking->fresh()->payment_status);

        if ($booking->stripe_payment_intent_id) {
            $this->assertDatabaseHas('payments', [
                'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
                'status' => 'authorized',
            ]);
        }
    }

    public function test_webhook_deduplication_via_stripe_events(): void
    {
        $booking = Booking::first();
        $intentId = $booking->stripe_payment_intent_id ?? 'pi_test_dedup_123';
        $booking->update(['stripe_payment_intent_id' => $intentId]);

        Payment::updateOrCreate(
            ['stripe_payment_intent_id' => $intentId],
            [
                'booking_id' => $booking->id,
                'amount' => 100.00,
                'currency' => 'gbp',
                'status' => 'pending',
            ]
        );

        $eventPayload = [
            'id' => 'evt_test_unique_99999',
            'type' => 'payment_intent.amount_capturable_updated',
            'data' => [
                'object' => [
                    'id' => $intentId,
                    'status' => 'requires_capture',
                ],
            ],
        ];

        // 1. First delivery
        $res1 = $this->postJson('/api/webhooks/stripe', $eventPayload);
        $res1->assertStatus(200)->assertJson(['received' => true]);

        $this->assertDatabaseHas('stripe_events', [
            'event_id' => 'evt_test_unique_99999',
            'event_type' => 'payment_intent.amount_capturable_updated',
        ]);
        $this->assertEquals('authorized', $booking->fresh()->payment_status);

        // 2. Duplicate delivery
        $res2 = $this->postJson('/api/webhooks/stripe', $eventPayload);
        $res2->assertStatus(200)->assertJson(['received' => true, 'duplicate' => true]);
    }
}
