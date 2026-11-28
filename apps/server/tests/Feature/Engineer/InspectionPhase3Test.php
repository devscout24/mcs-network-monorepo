<?php

namespace Tests\Feature\Engineer;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Engineer;
use App\Models\InspectionForm;
use App\Models\Job;
use App\Models\JobChecklistResponse;
use App\Models\JobInspection;
use App\Models\JobPhoto;
use App\Models\JobSignature;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\InspectionFormSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InspectionPhase3Test extends TestCase
{
    use RefreshDatabase;

    protected Engineer $engineer;
    protected User $engineerUser;
    protected Service $motorhomeService;
    protected Service $caravanService;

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
            'name' => 'Brian Tech',
            'email' => $this->engineerUser->email,
            'phone' => '07700 900333',
            'postcode' => 'LS1 1AA',
            'status' => 'active',
        ]);

        $this->motorhomeService = Service::where('slug', 'motorhome-habitation-check')->first();
        $this->caravanService = Service::where('slug', 'caravan-servicing')->first();
    }

    protected function createJob(string $vehicleType, Service $service): Job
    {
        $booking = Booking::create([
            'reference' => 'MCS-TEST-' . uniqid(),
            'customer_name' => 'Alice Wonder',
            'customer_email' => 'alice@example.com',
            'customer_phone' => '07700 900555',
            'customer_address' => '42 Wonder Lane',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(2),
            'status' => 'in_progress',
            'total_amount' => 280.00,
        ]);

        Vehicle::create([
            'booking_id' => $booking->id,
            'make' => 'Swift',
            'model' => 'Bolero',
            'vehicle_type' => $vehicleType,
            'registration_number' => 'SW19 ABC',
        ]);

        BookingItem::create([
            'booking_id' => $booking->id,
            'service_id' => $service->id,
            'price_at_booking' => 280.00,
        ]);

        return Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $this->engineer->id,
            'status' => 'in_progress',
            'scheduled_date' => now()->addDays(2),
        ]);
    }

    public function test_get_inspection_payload_returns_all_spec_fields(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        $response = $this->getJson("/api/engineer/jobs/{$job->id}/inspection");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'job_id',
                    'status',
                    'form' => [
                        'key',
                        'name',
                        'has_mileage',
                        'has_registration',
                        'has_tyres_torque',
                        'sections' => [
                            '*' => [
                                'key',
                                'name',
                                'items' => [
                                    '*' => ['id', 'label', 'response_type']
                                ]
                            ]
                        ],
                        'damp_bands',
                        'views',
                        'icons',
                    ],
                    'header' => [
                        'customer_name',
                        'make_model',
                        'vin',
                        'mileage',
                        'registration',
                        'job_reference',
                    ],
                    'responses',
                    'observations',
                    'handover_checks',
                    'test_readings',
                    'safety_dates',
                    'damp' => [
                        'comments',
                        'readings',
                        'icons',
                    ],
                    'media',
                    'signatures',
                ],
            ]);

        $this->assertEquals('motorhome', $response->json('data.form.key'));
        $this->assertCount(7, $response->json('data.form.sections'));
        $this->assertCount(43, $response->json('data.responses'));
    }

    public function test_caravan_booking_inspection_loads_caravan_form_with_correct_name(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('caravan', $this->caravanService);

        $response = $this->getJson("/api/engineer/jobs/{$job->id}/inspection");

        $response->assertStatus(200);
        $this->assertEquals('caravan', $response->json('data.form.key'));
        $this->assertEquals('Caravan Service & Damp Report', $response->json('data.form.name'));
        $this->assertCount(7, $response->json('data.form.sections'));
        $this->assertCount(57, $response->json('data.responses'));
    }

    public function test_autosave_updates_partial_fields_and_vehicle_registration(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        $payload = [
            'vin' => '17CHARACTERSVIN12',
            'registration' => 'NEWREG12',
            'mileage' => '52100',
            'safety_dates' => [
                'smoke' => '12/2028',
                'co' => 'N/A',
                'ext' => '2027',
            ],
            'observations' => [
                ['text' => 'Minor trim crack nearside', 'repaired' => true],
            ],
            'damp_comments' => 'All readings dry and under AWS limits.',
        ];

        $response = $this->patchJson("/api/engineer/jobs/{$job->id}/inspection", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $inspection = JobInspection::where('job_id', $job->id)->first();
        $this->assertEquals('17CHARACTERSVIN12', $inspection->vin);
        $this->assertEquals('NEWREG12', $inspection->registration);
        $this->assertEquals('52100', $inspection->mileage);
        $this->assertEquals('12/2028', $inspection->safety_dates['smoke']);
        $this->assertEquals('All readings dry and under AWS limits.', $inspection->damp_comments);

        // Vehicle registration synced
        $this->assertEquals('NEWREG12', $job->booking->vehicle->fresh()->registration_number);
    }

    public function test_save_checklist_bulk_upserts_item_statuses_and_notes(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        // Preload inspection
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");

        $item1 = JobChecklistResponse::where('job_id', $job->id)->first();

        $response = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/checklist", [
            'items' => [
                [
                    'id' => $item1->id,
                    'status' => 'rectified',
                    'notes' => 'Adjusted steady catch on site',
                ],
            ],
        ]);

        $response->assertStatus(200);

        $item1->refresh();
        $this->assertEquals('rectified', $item1->status);
        $this->assertEquals('Adjusted steady catch on site', $item1->notes);
    }

    public function test_upload_item_photo_attaches_photo_to_failed_line(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $item = JobChecklistResponse::where('job_id', $job->id)->first();

        $file = UploadedFile::fake()->image('fault_proof.jpg', 600, 400);

        $response = $this->postJson(
            "/api/engineer/jobs/{$job->id}/inspection/checklist/{$item->id}/photo",
            ['photo' => $file]
        );

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'data' => ['photo_url', 'photo_path']]);

        $item->refresh();
        $this->assertNotNull($item->photo_path);
        Storage::disk('public')->assertExists($item->photo_path);
    }

    public function test_submit_gate_returns_422_with_problems_when_checklist_incomplete(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        $response = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'problems' => [
                        '*' => ['label', 'count', 'step']
                    ]
                ]
            ]);

        $problems = $response->json('errors.problems');
        $this->assertNotEmpty($problems);

        // Job is still in_progress
        $this->assertEquals('in_progress', $job->fresh()->status);
    }

    public function test_submit_gate_succeeds_when_all_rules_satisfied(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        // Preload inspection
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");

        // 1. Fill all checklist items with pass, and water frost line with 'no'
        JobChecklistResponse::where('job_id', $job->id)->update(['status' => 'pass']);
        $frostItem = \App\Models\InspectionItem::where('label', 'No test due to frost')->first();
        if ($frostItem) {
            JobChecklistResponse::where('job_id', $job->id)
                ->where('inspection_item_id', $frostItem->id)
                ->update(['status' => 'no']);
        }

        // 2. Setup inspection header & sheets
        $inspection = JobInspection::where('job_id', $job->id)->first();
        $inspection->update([
            'vin' => '17CHARACTERSVIN12',
            'mileage' => '45000',
            'eicr' => 'no',
            'safety_dates' => [
                'smoke' => '10/2028',
                'co' => '10/2028',
                'ext' => '2028',
            ],
            'handover_checks' => [
                'Gas turned off' => true,
                'Lights turned off' => true,
                'Roof lights latched' => true,
                'Water pump turned off' => true,
                'Windows locked' => true,
                '12V/main power switch turned off' => true,
                'All cupboards closed/latched' => true,
                'Old parts left in vehicle (if suitable)' => true,
                'Exterior lockers locked' => true,
                'Service book stamped' => true,
                'Exterior door locked' => true,
                'Protective coverings removed' => true,
            ],
            'test_readings' => [
                'bat' => '12.8',
                'rcd1' => '24',
                'rcd5' => '18',
                'earth' => '0.04',
                'cont' => '0.02',
                'chg' => '14.2',
                'hose' => '2028',
                'reg' => '2023',
            ],
        ]);

        // 3. Attach at least 1 photo proof
        JobPhoto::create([
            'job_id' => $job->id,
            'photo_url' => 'https://example.com/proof.jpg',
            'caption' => 'Inspection overview photo',
        ]);

        // 4. Attach engineer and customer signatures
        JobSignature::create([
            'job_inspection_id' => $inspection->id,
            'role' => 'engineer',
            'signature_path' => 'signatures/engineer_sig.png',
            'signed_by_name' => 'Brian Tech',
            'signed_at' => now(),
        ]);

        JobSignature::create([
            'job_inspection_id' => $inspection->id,
            'role' => 'customer',
            'signature_path' => 'signatures/customer_sig.png',
            'signed_by_name' => 'Alice Wonder',
            'signed_at' => now(),
        ]);

        $response = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertEquals('completed', $job->fresh()->status);
        $this->assertEquals('submitted', $inspection->fresh()->status);
    }
}
