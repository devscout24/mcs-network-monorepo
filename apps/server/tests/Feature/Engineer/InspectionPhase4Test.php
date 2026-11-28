<?php

namespace Tests\Feature\Engineer;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Engineer;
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
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InspectionPhase4Test extends TestCase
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
            'name' => 'Tom Mitchell',
            'email' => $this->engineerUser->email,
            'phone' => '07700 900444',
            'postcode' => 'LS1 1AA',
            'status' => 'active',
        ]);

        $this->motorhomeService = Service::where('slug', 'motorhome-habitation-check')->first();
        $this->caravanService = Service::where('slug', 'caravan-servicing')->first();
    }

    protected function createJob(string $vehicleType, Service $service): Job
    {
        $booking = Booking::create([
            'reference' => 'MCS-FINAL-' . uniqid(),
            'customer_name' => 'Robert Smith',
            'customer_email' => 'robert@example.com',
            'customer_phone' => '07700 900777',
            'customer_address' => '15 Meadow Close',
            'customer_city' => 'York',
            'customer_postcode' => 'YO1 1AA',
            'preferred_date' => now()->addDays(2),
            'status' => 'in_progress',
            'total_amount' => 280.00,
        ]);

        Vehicle::create([
            'booking_id' => $booking->id,
            'make' => $vehicleType === 'caravan' ? 'Bailey' : 'Swift',
            'model' => $vehicleType === 'caravan' ? 'Pegasus' : 'Bolero',
            'vehicle_type' => $vehicleType,
            'registration_number' => $vehicleType === 'caravan' ? null : 'YK20 ABC',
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

    public function test_observations_caps_at_10_lines(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        // 1. Submit 10 observation lines -> should succeed
        $tenLines = [];
        for ($i = 1; $i <= 10; $i++) {
            $tenLines[] = ['text' => "Observation line {$i}", 'repaired' => ($i % 2 === 0)];
        }

        $res10 = $this->patchJson("/api/engineer/jobs/{$job->id}/inspection", [
            'observations' => $tenLines,
        ]);
        $res10->assertStatus(200);

        $inspection = JobInspection::where('job_id', $job->id)->first();
        $this->assertCount(10, $inspection->observations);
        $this->assertTrue($inspection->observations[1]['repaired']);

        // 2. Submit 11 observation lines -> should fail validation
        $elevenLines = $tenLines;
        $elevenLines[] = ['text' => 'Observation line 11', 'repaired' => false];

        $res11 = $this->patchJson("/api/engineer/jobs/{$job->id}/inspection", [
            'observations' => $elevenLines,
        ]);
        $res11->assertStatus(422)
            ->assertJsonValidationErrors(['observations']);
    }

    public function test_eicr_normalizes_case_and_accepts_na(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        $res = $this->patchJson("/api/engineer/jobs/{$job->id}/inspection", [
            'eicr' => 'N/A',
        ]);
        $res->assertStatus(200);

        $inspection = JobInspection::where('job_id', $job->id)->first();
        $this->assertEquals('na', $inspection->eicr);
    }

    public function test_caravan_torque_and_tyres_mandatory_for_caravan(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $caravanJob = $this->createJob('caravan', $this->caravanService);

        // Preload inspection
        $this->getJson("/api/engineer/jobs/{$caravanJob->id}/inspection");

        // Pass all checklist items
        JobChecklistResponse::where('job_id', $caravanJob->id)->update(['status' => 'pass']);
        $frostItem = \App\Models\InspectionItem::where('label', 'No test due to frost')->first();
        if ($frostItem) {
            JobChecklistResponse::where('job_id', $caravanJob->id)
                ->where('inspection_item_id', $frostItem->id)
                ->update(['status' => 'no']);
        }

        // Fill generic sheets but NOT torque/tyres
        $inspection = JobInspection::where('job_id', $caravanJob->id)->first();
        $inspection->update([
            'vin' => '17CHARACTERSVIN12',
            'eicr' => 'no',
            'safety_dates' => ['smoke' => '10/2028', 'co' => '10/2028', 'ext' => '2028'],
            'handover_checks' => array_fill(0, 12, true),
            'test_readings' => [
                'bat' => '12.8', 'rcd1' => '24', 'rcd5' => '18',
                'earth' => '0.04', 'cont' => '0.02', 'chg' => '14.2',
                'hose' => '2028', 'reg' => '2023',
            ],
        ]);

        JobPhoto::create([
            'job_id' => $caravanJob->id,
            'photo_url' => 'https://example.com/proof.jpg',
        ]);

        JobSignature::create([
            'job_inspection_id' => $inspection->id,
            'role' => 'engineer',
            'signature_path' => 'signatures/engineer_sig.png',
            'signed_by_name' => 'Tom Mitchell',
            'signed_at' => now(),
        ]);
        JobSignature::create([
            'job_inspection_id' => $inspection->id,
            'role' => 'customer',
            'signature_path' => 'signatures/customer_sig.png',
            'signed_by_name' => 'Robert Smith',
            'signed_at' => now(),
        ]);

        // Submit should fail because torque & tyres are missing for caravan
        $res = $this->postJson("/api/engineer/jobs/{$caravanJob->id}/inspection/submit");
        $res->assertStatus(422);

        $problems = $res->json('errors.problems');
        $labels = array_column($problems, 'label');
        $this->assertContains('Wheel bolt torque', $labels);
        $this->assertContains('Tyres', $labels);
    }

    public function test_caravan_tyre_not_fitted_satisfies_entire_column(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $caravanJob = $this->createJob('caravan', $this->caravanService);

        $this->getJson("/api/engineer/jobs/{$caravanJob->id}/inspection");

        // Single-axle caravan: N/S/F (col 0) fitted, N/S/R (col 1) not fitted,
        // O/S/F (col 2) fitted, O/S/R (col 3) not fitted, Spare (col 4) not fitted.
        $tyrePayload = [
            // Col 0 fitted
            'age_0' => '2023', 'psi_0' => '42', 'mm_0' => '6.5',
            // Col 1 not fitted
            'not_fitted_1' => '1',
            // Col 2 fitted
            'age_2' => '2023', 'psi_2' => '42', 'mm_2' => '6.2',
            // Col 3 not fitted
            'not_fitted_3' => '1',
            // Col 4 not fitted
            'not_fitted_4' => '1',
        ];

        $res = $this->patchJson("/api/engineer/jobs/{$caravanJob->id}/inspection", [
            'tyres' => $tyrePayload,
            'torque' => [
                'torque' => '130',
                'tsig' => 'TM',
                'tname' => 'Tom Mitchell',
                'tsig2' => 'N/A',
                'tname2' => 'N/A',
            ],
        ]);
        $res->assertStatus(200);

        $inspection = JobInspection::where('job_id', $caravanJob->id)->first();
        $this->assertEquals('130', $inspection->torque['torque']);
        $this->assertEquals('1', $inspection->tyres['not_fitted_1']);
    }

    public function test_handover_checks_accepts_h_prefix_keys_and_old_parts_na(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        $handoverChecks = [
            'h:Gas turned off' => true,
            'h:Lights turned off' => true,
            'h:Roof lights latched' => true,
            'h:Water pump turned off' => true,
            'h:Windows locked' => true,
            'h:12V/main power switch turned off' => true,
            'h:All cupboards closed/latched' => true,
            'h:Old parts left in vehicle (if suitable)' => 'N/A',
            'h:Exterior lockers locked' => true,
            'h:Service book stamped' => true,
            'h:Exterior door locked' => true,
            'h:Protective coverings removed' => true,
        ];

        $res = $this->patchJson("/api/engineer/jobs/{$job->id}/inspection", [
            'handover_checks' => $handoverChecks,
        ]);
        $res->assertStatus(200);

        $inspection = JobInspection::where('job_id', $job->id)->first();
        $this->assertEquals('N/A', $inspection->handover_checks['h:Old parts left in vehicle (if suitable)']);
    }
}
