<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FrontendBackendAlignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-05 10:00:00'); // Fixed Tuesday: results must not depend on the weekday CI runs
        $this->seed();
    }

    public function test_booking_availability_accepts_nested_location_and_returns_frontend_date_options(): void
    {
        $response = $this->postJson('/api/booking/check-availability', [
            'location' => [
                'postcode' => 'LS1 1AA',
            ],
            'selectedServiceIds' => ['motorhome-habitation-check', 'gas-safety-checks'],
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
                    'slots',
                    'dates' => [
                        '*' => [
                            'id',
                            'dayOfWeek',
                            'dayNumber',
                            'fullDateString',
                        ],
                    ],
                    'time_slots' => [
                        '*' => [
                            'id',
                            'title',
                            'timeRange',
                        ],
                    ],
                ],
            ]);
    }

    public function test_create_booking_transparently_unpacks_frontend_booking_wizard_payload(): void
    {
        $response = $this->postJson('/api/bookings', [
            'selectedServiceIds' => ['motorhome-habitation-check'],
            'customer' => [
                'fullName' => 'Sarah Connor',
                'email' => 'sarah@example.com',
                'phone' => '07700 900888',
            ],
            'location' => [
                'addressLine1' => '42 Cyber Way',
                'townCity' => 'Leeds',
                'postcode' => 'LS1 2AB',
            ],
            'vehicle' => [
                'makeModel' => 'Fiat Ducato',
                'registration' => 'YK23 XYZ',
            ],
            'selectedDateId' => 'date-1',
            'selectedTimeSlotId' => 'morning',
            'assignedEngineer' => [
                'slug' => 'tom-mitchell',
                'name' => 'Tom Mitchell',
            ],
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Booking draft created successfully.',
            ])
            ->assertJsonStructure([
                'data' => [
                    'booking' => [
                        'id',
                        'reference',
                        'customer_name',
                    ],
                    'payment',
                ],
            ]);

        $this->assertDatabaseHas('bookings', [
            'customer_name' => 'Sarah Connor',
            'customer_email' => 'sarah@example.com',
            'customer_postcode' => 'LS1 2AB',
        ]);

        $this->assertDatabaseHas('vehicles', [
            'registration_number' => 'YK23 XYZ',
            'make' => 'Fiat',
            'model' => 'Ducato',
        ]);
    }

    public function test_engineer_application_accepts_frontend_camelcase_fields(): void
    {
        $response = $this->postJson('/api/engineers/apply', [
            'fullName' => 'Dave Lister',
            'email' => 'dave.lister@red-dwarf.space',
            'phone' => '07700 900111',
            'location' => 'LS2 9JT',
            'message' => 'Passionate caravan technician with 5 years experience.',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('engineer_applications', [
            'name' => 'Dave Lister',
            'email' => 'dave.lister@red-dwarf.space',
            'postcode' => 'LS2 9JT',
            'cover_note' => 'Passionate caravan technician with 5 years experience.',
        ]);
    }

    public function test_engineer_set_password_accepts_new_password_aliases(): void
    {
        $user = User::factory()->create([
            'role' => 'engineer',
            'onboarding_token' => 'test-onboarding-token-12345',
            'onboarding_token_expires_at' => now()->addDays(3),
        ]);

        $response = $this->postJson('/api/engineers/set-password', [
            'token' => 'test-onboarding-token-12345',
            'newPassword' => 'SuperSecret123!',
            'confirmPassword' => 'SuperSecret123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $user->refresh();
        $this->assertNull($user->onboarding_token);
        $this->assertTrue(Hash::check('SuperSecret123!', $user->password));
    }

    public function test_engineer_public_profile_returns_frontend_booking_assigned_engineer_shape(): void
    {
        $response = $this->getJson('/api/engineers/tom-mitchell');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'slug' => 'tom-mitchell',
                    'name' => 'Tom Mitchell',
                    'eyebrow' => "YOU'RE BOOKING WITH",
                    'badgeText' => 'booked via QR link',
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'slug',
                    'avatarUrl',
                    'eyebrow',
                    'badgeText',
                    'fallbackNotice',
                ],
            ]);
    }
}
