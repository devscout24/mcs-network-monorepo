<?php

namespace Tests\Feature\Engineer;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\JobDampIcon;
use App\Models\JobDampReading;
use App\Models\JobInspection;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\InspectionFormSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InspectionPhase5Test extends TestCase
{
    use RefreshDatabase;

    protected Engineer $engineer;
    protected User $engineerUser;
    protected Service $motorhomeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ServiceSeeder::class);
        $this->seed(InspectionFormSeeder::class);

        $this->engineerUser = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
        ]);
        $this->engineer = Engineer::create([
            'user_id' => $this->engineerUser->id,
            'name' => 'Tom Mitchell',
            'email' => $this->engineerUser->email,
            'phone' => '07700 900444',
            'postcode' => 'LS1 1AA',
            'status' => 'active',
        ]);

        $this->motorhomeService = Service::where('slug', 'motorhome-habitation-check')->first();
    }

    protected function createJob(): Job
    {
        $booking = Booking::create([
            'reference' => 'MCS-DAMP-' . uniqid(),
            'customer_name' => 'Arthur Dent',
            'customer_email' => 'arthur@example.com',
            'customer_phone' => '07700 900999',
            'customer_address' => '42 Country Lane',
            'customer_city' => 'Bristol',
            'customer_postcode' => 'BS1 1AA',
            'preferred_date' => now()->addDays(2),
            'status' => 'in_progress',
            'total_amount' => 280.00,
        ]);

        Vehicle::create([
            'booking_id' => $booking->id,
            'make' => 'Swift',
            'model' => 'Bolero',
            'vehicle_type' => 'motorhome',
            'registration_number' => 'SW20 XYZ',
        ]);

        BookingItem::create([
            'booking_id' => $booking->id,
            'service_id' => $this->motorhomeService->id,
            'price_at_booking' => 280.00,
        ]);

        return Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $this->engineer->id,
            'status' => 'in_progress',
            'scheduled_date' => now()->addDays(2),
        ]);
    }

    public function test_engineer_can_save_damp_view_with_readings_and_icons(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob();

        $payload = [
            'readings' => [
                ['x' => 0.25, 'y' => 0.40, 'value' => 12],
                ['x' => 0.65, 'y' => 0.70, 'value' => 25],
            ],
            'icons' => [
                ['type' => 'window', 'x' => 0.30, 'y' => 0.45, 'rotation' => 0, 'scale' => 1.0],
                ['type' => 'toilet', 'x' => 0.80, 'y' => 0.60, 'rotation' => 90, 'scale' => 1.2],
            ],
        ];

        $response = $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/nearside", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('job_damp_readings', [
            'view' => 'nearside',
            'value' => 12,
            'band' => 'green',
        ]);

        $this->assertDatabaseHas('job_damp_readings', [
            'view' => 'nearside',
            'value' => 25,
            'band' => 'orange',
        ]);

        $this->assertDatabaseHas('job_damp_icons', [
            'view' => 'nearside',
            'type' => 'window',
        ]);

        $this->assertDatabaseHas('job_damp_icons', [
            'view' => 'nearside',
            'type' => 'toilet',
            'rotation' => 90,
        ]);
    }

    public function test_server_assigns_correct_moisture_bands_per_spec(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob();

        // Edge values per §5.7:
        // <=15 -> green, 16..20 -> amber, 21..30 -> orange, >=30 -> red
        $payload = [
            'readings' => [
                ['x' => 0.1, 'y' => 0.1, 'value' => 10], // green
                ['x' => 0.2, 'y' => 0.1, 'value' => 15], // green
                ['x' => 0.3, 'y' => 0.1, 'value' => 16], // amber
                ['x' => 0.4, 'y' => 0.1, 'value' => 20], // amber
                ['x' => 0.5, 'y' => 0.1, 'value' => 21], // orange
                ['x' => 0.6, 'y' => 0.1, 'value' => 30], // red
                ['x' => 0.7, 'y' => 0.1, 'value' => 31], // red
                ['x' => 0.8, 'y' => 0.1, 'value' => 55], // red
            ],
            'icons' => [],
        ];

        $response = $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/offside", $payload);
        $response->assertStatus(200);

        $this->assertDatabaseHas('job_damp_readings', ['view' => 'offside', 'value' => 10, 'band' => 'green']);
        $this->assertDatabaseHas('job_damp_readings', ['view' => 'offside', 'value' => 15, 'band' => 'green']);
        $this->assertDatabaseHas('job_damp_readings', ['view' => 'offside', 'value' => 16, 'band' => 'amber']);
        $this->assertDatabaseHas('job_damp_readings', ['view' => 'offside', 'value' => 20, 'band' => 'amber']);
        $this->assertDatabaseHas('job_damp_readings', ['view' => 'offside', 'value' => 21, 'band' => 'orange']);
        $this->assertDatabaseHas('job_damp_readings', ['view' => 'offside', 'value' => 30, 'band' => 'red']);
        $this->assertDatabaseHas('job_damp_readings', ['view' => 'offside', 'value' => 31, 'band' => 'red']);
        $this->assertDatabaseHas('job_damp_readings', ['view' => 'offside', 'value' => 55, 'band' => 'red']);
    }

    public function test_damp_view_replacement_is_isolated_to_target_view(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob();

        // 1. Populate 'front' with 2 readings
        $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/front", [
            'readings' => [
                ['x' => 0.2, 'y' => 0.2, 'value' => 12],
                ['x' => 0.4, 'y' => 0.4, 'value' => 14],
            ],
            'icons' => [],
        ])->assertStatus(200);

        // 2. Populate 'rear' with 3 readings
        $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/rear", [
            'readings' => [
                ['x' => 0.3, 'y' => 0.3, 'value' => 18],
                ['x' => 0.5, 'y' => 0.5, 'value' => 22],
                ['x' => 0.7, 'y' => 0.7, 'value' => 35],
            ],
            'icons' => [],
        ])->assertStatus(200);

        // 3. Replace 'front' with only 1 reading
        $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/front", [
            'readings' => [
                ['x' => 0.9, 'y' => 0.9, 'value' => 11],
            ],
            'icons' => [],
        ])->assertStatus(200);

        // Assert 'front' now has exactly 1 reading
        $this->assertEquals(1, JobDampReading::where('view', 'front')->count());
        $this->assertDatabaseHas('job_damp_readings', ['view' => 'front', 'value' => 11]);

        // Assert 'rear' still has exactly 3 readings untouched
        $this->assertEquals(3, JobDampReading::where('view', 'rear')->count());
    }

    public function test_invalid_damp_view_or_values_return_validation_errors(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob();

        // Invalid view name
        $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/underbody", [
            'readings' => [],
            'icons' => [],
        ])->assertStatus(422);

        // Out of range value (>99)
        $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/ceiling", [
            'readings' => [
                ['x' => 0.5, 'y' => 0.5, 'value' => 120],
            ],
            'icons' => [],
        ])->assertStatus(422);

        // Out of range coordinate (>1.0)
        $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/ceiling", [
            'readings' => [
                ['x' => 1.5, 'y' => 0.5, 'value' => 20],
            ],
            'icons' => [],
        ])->assertStatus(422);

        // Invalid icon type
        $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/ceiling", [
            'readings' => [],
            'icons' => [
                ['type' => 'turbocharger', 'x' => 0.5, 'y' => 0.5],
            ],
        ])->assertStatus(422);
    }

    public function test_autosave_updates_damp_comments_and_meter_conditions_and_returns_in_get(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob();

        // 1. Partial update of damp comments and meter conditions
        $patchResponse = $this->patchJson("/api/engineer/jobs/{$job->id}/inspection", [
            'damp_comments' => 'Minor damp reading of 19% near skylight seal. Suggest re-check in 3 months.',
            'meter_conditions' => [
                'calibration' => '18.2% test block check OK',
                'weather' => 'Dry and sunny',
                'temperature' => '21C',
                'meterModel' => 'Protimeter MMS2',
            ],
        ]);

        $patchResponse->assertStatus(200);

        // 2. Put a damp reading so damp readings are also populated
        $this->putJson("/api/engineer/jobs/{$job->id}/inspection/damp/ceiling", [
            'readings' => [
                ['x' => 0.5, 'y' => 0.5, 'value' => 19],
            ],
            'icons' => [
                ['type' => 'fan', 'x' => 0.5, 'y' => 0.3, 'rotation' => 0, 'scale' => 1.0],
            ],
        ])->assertStatus(200);

        // 3. GET full inspection
        $getResponse = $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $getResponse->assertStatus(200)
            ->assertJsonPath('data.damp.comments', 'Minor damp reading of 19% near skylight seal. Suggest re-check in 3 months.')
            ->assertJsonPath('data.damp.meter_conditions.calibration', '18.2% test block check OK')
            ->assertJsonPath('data.damp.meter_conditions.weather', 'Dry and sunny')
            ->assertJsonPath('data.damp.meter_conditions.meterModel', 'Protimeter MMS2')
            ->assertJsonPath('data.damp.readings.ceiling.0.value', 19)
            ->assertJsonPath('data.damp.readings.ceiling.0.band', 'amber')
            ->assertJsonPath('data.damp.icons.ceiling.0.type', 'fan');
    }
}
