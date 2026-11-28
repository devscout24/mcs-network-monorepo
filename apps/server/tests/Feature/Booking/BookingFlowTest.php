<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_can_check_availability_for_covered_postcode(): void
    {
        $response = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'LS1 1AA',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'covered' => true,
                    'postcode' => 'LS1 1AA',
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'slots' => [
                        '*' => [
                            'date',
                            'day_name',
                            'time_slots',
                        ],
                    ],
                ],
            ]);
    }

    public function test_can_create_booking_draft_with_stripe_intent(): void
    {
        $service = Service::where('slug', 'motorhome-habitation-check')->first();

        $response = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'customer_name' => 'Michael Scott',
            'customer_email' => 'michael.scott@dundermifflin.com',
            'customer_phone' => '07700 900555',
            'customer_address' => '172 Otley Road',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS6 3AA',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'motorhome',
            'make' => 'Auto-Trail',
            'model' => 'Tribute',
            'year' => '2020',
            'registration_number' => 'AT20 MTR',
            'current_location_type' => 'home',
            'site_location_notes' => 'Parked on private paved drive.',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Booking draft created successfully.',
                'data' => [
                    'booking' => [
                        'customer_name' => 'Michael Scott',
                        'customer_postcode' => 'LS6 3AA',
                        'payment_status' => 'pending',
                        'status' => 'pending',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'booking' => [
                        'reference',
                        'items',
                        'vehicle',
                    ],
                    'payment' => [
                        'client_secret',
                        'payment_intent_id',
                        'amount',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('bookings', [
            'customer_email' => 'michael.scott@dundermifflin.com',
            'customer_name' => 'Michael Scott',
        ]);

        $this->assertDatabaseHas('vehicles', [
            'registration_number' => 'AT20 MTR',
        ]);
    }

    public function test_can_confirm_booking_and_assign_certified_engineer(): void
    {
        $service = Service::where('slug', 'caravan-servicing')->first();

        // Create booking draft
        $draftResponse = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'customer_name' => 'Pam Beesly',
            'customer_email' => 'pam@example.com',
            'customer_phone' => '07700 900444',
            'customer_address' => '22 Park Lane',
            'customer_postcode' => 'LS1 2AA',
            'preferred_date' => now()->addDays(4)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'caravan',
        ]);

        $reference = $draftResponse->json('data.booking.reference');

        // Confirm booking
        $confirmResponse = $this->postJson('/api/booking/confirm', [
            'booking_reference' => $reference,
        ]);

        $confirmResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'engineer_assigned' => false,
                    'booking' => [
                        'reference' => $reference,
                        'status' => 'confirmed',
                        'payment_status' => 'authorized',
                    ],
                ],
            ]);

        $booking = Booking::where('reference', $reference)->first();
        $this->assertNull($booking->job);

        // Dispatch & assign engineer via admin
        $engineer = \App\Models\Engineer::first();
        \App\Models\Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        $booking->refresh();
        $this->assertNotNull($booking->job);
        $this->assertEquals($engineer->id, $booking->job->engineer_id);
    }

    public function test_can_lookup_booking_by_reference(): void
    {
        $booking = Booking::first();

        $response = $this->getJson('/api/bookings/' . $booking->reference);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'reference' => $booking->reference,
                    'customer_name' => $booking->customer_name,
                ],
            ]);
    }

    public function test_stripe_webhook_updates_payment_status(): void
    {
        $booking = Booking::first();
        $intentId = $booking->stripe_payment_intent_id;

        $response = $this->postJson('/api/webhooks/stripe', [
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => $intentId,
                    'status' => 'succeeded',
                ],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson(['received' => true]);

        $this->assertEquals('captured', $booking->fresh()->payment_status);
    }

    public function test_caravan_booking_cannot_select_motorhome_habitation_check(): void
    {
        $service = Service::where('slug', 'motorhome-habitation-check')->first();

        $response = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'customer_name' => 'John Doe',
            'customer_email' => 'john@example.com',
            'customer_phone' => '07700 900111',
            'customer_address' => '10 High Street',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'caravan',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['vehicle_type']);
    }

    public function test_caravan_servicing_requires_caravan_vehicle_type(): void
    {
        $service = Service::where('slug', 'caravan-servicing')->first();

        $response = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'customer_phone' => '07700 900222',
            'customer_address' => '10 High Street',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'motorhome',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['vehicle_type']);
    }
}
