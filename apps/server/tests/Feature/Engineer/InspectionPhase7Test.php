<?php

namespace Tests\Feature\Engineer;

use App\Models\Booking;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\JobChecklistResponse;
use App\Models\JobDampReading;
use App\Models\JobInspection;
use App\Models\JobSignature;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\InspectionFormResolver;
use App\Services\InspectionPdfService;
use App\Mail\JobCompletedMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InspectionPhase7Test extends TestCase
{
    use RefreshDatabase;

    protected User $engineerUser;
    protected Engineer $engineer;
    protected string $engineerToken;
    protected User $adminUser;
    protected string $adminToken;
    protected Job $motorhomeJob;
    protected JobInspection $inspection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Create engineer
        $this->engineerUser = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
        ]);
        $this->engineer = Engineer::create([
            'user_id' => $this->engineerUser->id,
            'name' => 'Dave Engineer',
            'email' => $this->engineerUser->email,
            'phone' => '07700 900111',
            'postcode' => 'LS1 1AA',
            'status' => 'active',
            'is_active' => true,
            'qualifications' => ['NCC Verified', 'AWS Certified Engineer'],
        ]);
        $this->engineerToken = $this->engineerUser->createToken('test', ['role:engineer'])->plainTextToken;

        // 2. Create admin
        $this->adminUser = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $this->adminToken = $this->adminUser->createToken('test', ['role:admin', 'role:super_admin'])->plainTextToken;

        // 3. Create motorhome booking & job
        $booking = Booking::create([
            'reference' => 'MCS-P7-' . uniqid(),
            'customer_name' => 'John Doe',
            'customer_email' => 'john.doe@example.com',
            'customer_phone' => '07123456789',
            'customer_address' => '12 High Street',
            'customer_city' => 'Manchester',
            'customer_postcode' => 'M1 1AA',
            'preferred_date' => now()->addDays(2),
            'status' => 'confirmed',
            'total_amount' => 299.00,
        ]);
        Vehicle::create([
            'booking_id' => $booking->id,
            'vehicle_type' => 'motorhome',
            'make' => 'Auto-Trail',
            'model' => 'Tracker',
            'year' => 2023,
            'registration_number' => 'MH23 ABC',
            'vin' => 'VF123456789012345',
            'location_type' => 'Home',
        ]);
        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_phase7_hold',
            'amount' => 299.00,
            'platform_fee' => 44.85,
            'engineer_amount' => 254.15,
            'status' => 'authorized',
            'currency' => 'gbp',
        ]);

        $this->motorhomeJob = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $this->engineer->id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $this->inspection = InspectionFormResolver::resolveForJob($this->motorhomeJob);

        // Populate valid inspection data
        $this->inspection->update([
            'vin' => 'VF123456789012345',
            'mileage' => '12450',
            'registration' => 'MH23 ABC',
            'status' => 'submitted',
            'safety_dates' => [
                'smoke_alarm_expiry' => '2028-05',
                'co_alarm_expiry' => '2029-01',
                'fire_extinguisher_expiry' => '2027-11',
            ],
            'observations' => [
                ['item_number' => 1, 'description' => 'Rear left marker light bulb replaced.'],
            ],
            'eicr' => 'yes',
            'handover_checks' => array_fill_keys(['keys','hookup_cable','water_pump','gas_bottle','step','wheel_brace','handbrake','hitch','road_lights','stabiliser','windows_vents','lockers'], true),
            'test_readings' => [
                'co_room_ppm' => 0.0,
                'co_appliance_ppm' => 0.0,
                'gas_operating_pressure_mbar' => 37.0,
                'flue_combustion_ratio' => '0.0002',
                'mains_voltage_vac' => 238,
                'residual_current_device_ms' => 18,
                'rcd_1x' => 'Pass',
                'rcd_5x' => 'Pass',
            ],
            'meter_conditions' => [
                'meter_model' => 'Protimeter Digital SurveyMaster',
                'calibration' => 'MCS-TEST-777',
                'temperature' => '19',
                'weather' => 'Dry and clear',
            ],
            'damp_comments' => 'All readings nominal. Habitation shell free from moisture ingress.',
        ]);

        // Pass all checklist items
        $this->inspection->load('responses.inspectionItem');
        foreach ($this->inspection->responses as $resp) {
            $resp->update([
                'status' => $resp->inspectionItem?->response_type === 'yes_no' ? 'no' : 'pass',
            ]);
        }

        // Add moisture readings
        JobDampReading::create([
            'job_inspection_id' => $this->inspection->id,
            'view' => 'front',
            'x' => 0.305,
            'y' => 0.450,
            'value' => 12,
            'band' => 'green',
        ]);
        JobDampReading::create([
            'job_inspection_id' => $this->inspection->id,
            'view' => 'ceiling',
            'x' => 0.500,
            'y' => 0.500,
            'value' => 24,
            'band' => 'orange',
        ]);

        // Add dual signatures
        $dummySig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        JobSignature::create([
            'job_inspection_id' => $this->inspection->id,
            'role' => 'engineer',
            'signed_by_name' => 'Dave Engineer',
            'signed_at' => now(),
            'signature_path' => $dummySig,
        ]);
        JobSignature::create([
            'job_inspection_id' => $this->inspection->id,
            'role' => 'customer',
            'signed_by_name' => 'John Doe',
            'signed_at' => now(),
            'signature_path' => $dummySig,
        ]);
    }

    public function test_service_checklists_table_is_dropped(): void
    {
        $this->assertFalse(Schema::hasTable('service_checklists'), 'service_checklists table must be dropped in Phase 7.');
        $this->assertFalse(
            Schema::hasColumn('job_checklist_responses', 'service_checklist_id'),
            'job_checklist_responses.service_checklist_id must be dropped in Phase 7.'
        );
    }

    public function test_legacy_engineer_checklist_endpoint_is_removed(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->engineerToken)
            ->postJson("/api/engineer/jobs/{$this->motorhomeJob->id}/checklist", [
                'items' => [],
            ]);

        $response->assertStatus(404);
    }

    public function test_legacy_admin_service_checklist_endpoints_are_removed(): void
    {
        $service = Service::first();

        $addResponse = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson("/api/admin/services/{$service->id}/checklists", [
                'section' => 'Underbody',
                'item_name' => 'Custom Item',
            ]);
        $addResponse->assertStatus(404);

        $delResponse = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson("/api/admin/services/{$service->id}/checklists/999");
        $delResponse->assertStatus(404);
    }

    public function test_admin_can_view_read_only_digital_inspection(): void
    {
        $this->actingAs($this->adminUser, 'web');

        $response = $this->get("/admin/jobs/{$this->motorhomeJob->id}/inspection");

        $response->assertStatus(200);
        $response->assertSee('Sheet 1: Digital Inspection Checklist');
        $response->assertSee('Sheet 2: Finalisation');
        $response->assertSee('Sheet 3: Moisture Ingress Guidance');
        $response->assertSee('Sheet 4: Damp Survey');
        $response->assertSee('Ceiling / Roof');
        $response->assertSee('24%');
        $response->assertSee('Auto-Trail');
        $response->assertSee('VF123456789012345');
        $response->assertSee('MH23 ABC');
        $response->assertSee('Dave Engineer');
        $response->assertSee('John Doe');
    }

    public function test_inspection_pdf_service_generates_valid_pdf_stream(): void
    {
        $pdfService = app(InspectionPdfService::class);
        $binary = $pdfService->outputPdf($this->inspection);

        $this->assertNotEmpty($binary);
        $this->assertStringStartsWith('%PDF-', $binary, 'Inspection report must be a valid binary PDF document.');
    }

    public function test_admin_can_download_official_inspection_pdf(): void
    {
        $this->actingAs($this->adminUser, 'web');

        $response = $this->get("/admin/jobs/{$this->motorhomeJob->id}/inspection/pdf");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename=', $response->headers->get('Content-Disposition') ?? '');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_job_completed_mail_attaches_official_inspection_pdf(): void
    {
        $this->motorhomeJob->update(['status' => 'completed', 'completed_at' => now()]);

        $mailable = new JobCompletedMail($this->motorhomeJob->fresh(['booking.vehicle', 'engineer.user', 'inspection']));
        $attachments = $mailable->attachments();

        $this->assertCount(1, $attachments);
        $attachment = $attachments[0];
        $this->assertStringContainsString('MCS_Inspection_Report_', $attachment->as);
        $this->assertStringEndsWith('.pdf', $attachment->as);
        $this->assertEquals('application/pdf', $attachment->mime);
    }
}
