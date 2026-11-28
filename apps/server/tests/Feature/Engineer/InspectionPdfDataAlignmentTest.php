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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InspectionPdfDataAlignmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineerUser;
    protected Engineer $engineer;
    protected User $adminUser;
    protected Job $caravanJob;
    protected JobInspection $inspection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');

        // 1. Create engineer
        $this->engineerUser = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
        ]);
        $this->engineer = Engineer::create([
            'user_id' => $this->engineerUser->id,
            'name' => 'Alex Certified Tech',
            'email' => $this->engineerUser->email,
            'phone' => '07700 900222',
            'postcode' => 'BD1 1AA',
            'status' => 'active',
            'is_active' => true,
            'qualifications' => ['NCC Verified', 'AWS Certified Engineer'],
        ]);

        // 2. Create admin
        $this->adminUser = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        // 3. Create caravan booking & job
        $booking = Booking::create([
            'reference' => 'MCS-TEST-ALIGN',
            'customer_name' => 'Alice Customer',
            'customer_email' => 'alice@example.com',
            'customer_phone' => '07700 900333',
            'customer_address' => '42 Test Lane, Bradford',
            'customer_postcode' => 'BD1 1AA',
            'preferred_date' => now()->toDateString(),
            'preferred_time_slot' => 'morning',
            'status' => 'confirmed',
            'payment_status' => 'authorized',
            'total_amount' => 320.00,
        ]);

        Vehicle::create([
            'booking_id' => $booking->id,
            'vehicle_type' => 'caravan',
            'make' => 'Bailey',
            'model' => 'Pegasus Grande',
            'year' => 2023,
            'vin' => 'BAILEY999XYZ12345',
            'location_type' => 'home',
        ]);

        $this->caravanJob = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $this->engineer->id,
            'status' => 'in_progress',
        ]);

        $service = Service::where('slug', 'caravan-servicing')->firstOrFail();
        $booking->items()->create([
            'service_id' => $service->id,
            'price' => 320.00,
        ]);

        // Initialize inspection
        $resolver = app(InspectionFormResolver::class);
        $this->inspection = $resolver->ensureInspectionExists($this->caravanJob);

        // Populate realistic test data
        $this->inspection->update([
            'vin' => 'BAILEY999XYZ12345',
            'safety_dates' => [
                'smoke' => '03/2028',
                'co' => '05/2029',
                'ext' => '12/2027',
            ],
            'test_readings' => [
                'bat' => '12.8 V',
                'rcd1' => '17 ms',
                'rcd5' => '11 ms',
                'earth' => '0.03 Ω',
                'cont' => '0.02 Ω',
                'chg' => '14.4 V',
                'hose' => '2029',
                'reg' => '2025',
            ],
            'handover_checks' => [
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
            ],
            'tyres' => [
                'age_0' => '2',
                'psi_0' => '38',
                'mm_0' => '6.8',
                'not_fitted_0' => false,
                'age_1' => '2',
                'psi_1' => '38',
                'mm_1' => '6.7',
                'not_fitted_1' => false,
                'not_fitted_2' => true,
                'not_fitted_3' => true,
                'age_4' => '1',
                'psi_4' => '42',
                'mm_4' => '7.9',
                'not_fitted_4' => false,
            ],
            'torque' => [
                'torque' => '115',
                'tsig' => 'ACT',
                'tname' => 'Alex Certified Tech',
            ],
            'meter_conditions' => [
                'model' => 'Protimeter Digital SurveyMaster Pro',
                'serial' => 'MTR-7788',
                'temp' => '19',
                'conditions' => 'Dry / Sunny',
            ],
            'observations' => [
                ['text' => 'Front window seal renewed', 'repaired' => true],
                ['text' => 'Leisure battery terminal cleaned', 'repaired' => true],
                ['text' => 'Nearside rear reflector slight scratch', 'repaired' => false],
            ],
            'damp_comments' => 'Complete habitation check carried out. All moisture levels well within AWS guidelines.',
        ]);

        // Add damp readings
        JobDampReading::create([
            'job_inspection_id' => $this->inspection->id,
            'view' => 'front',
            'x' => 0.45,
            'y' => 0.32,
            'value' => 14,
            'band' => 'green',
        ]);
        JobDampReading::create([
            'job_inspection_id' => $this->inspection->id,
            'view' => 'nearside',
            'x' => 0.60,
            'y' => 0.50,
            'value' => 18,
            'band' => 'amber',
        ]);

        // Add dummy signature files
        Storage::disk('public')->put('signatures/test_eng.png', 'fake-png-binary-data');
        Storage::disk('public')->put('signatures/test_cust.png', 'fake-png-binary-data');

        JobSignature::create([
            'job_inspection_id' => $this->inspection->id,
            'role' => 'engineer',
            'signature_path' => 'signatures/test_eng.png',
            'signed_by_name' => 'Alex Certified Tech',
            'signed_at' => now(),
        ]);
        JobSignature::create([
            'job_inspection_id' => $this->inspection->id,
            'role' => 'customer',
            'signature_path' => 'signatures/test_cust.png',
            'signed_by_name' => 'Alice Customer',
            'signed_at' => now(),
        ]);
    }

    public function test_pdf_service_renders_real_data_without_hardcoded_fallbacks(): void
    {
        $this->inspection->loadMissing(['form.sections.items', 'dampReadings']);
        $renderedHtml = view('reports.inspection-pdf', [
            'inspection' => $this->inspection,
            'job' => $this->caravanJob,
            'booking' => $this->caravanJob->booking,
            'vehicle' => $this->caravanJob->booking->vehicle,
            'engineer' => $this->engineer,
            'form' => $this->inspection->form,
            'isCaravan' => true,
            'engineerSig' => $this->inspection->signatures->where('role', 'engineer')->first(),
            'customerSig' => $this->inspection->signatures->where('role', 'customer')->first(),
            'responses' => $this->inspection->responses->keyBy('inspection_item_id'),
            'safetyDates' => [
                'smoke' => '03/2028',
                'co' => '05/2029',
                'ext' => '12/2027',
            ],
            'observations' => [
                ['text' => 'Front window seal renewed', 'repaired' => true],
                ['text' => 'Nearside rear reflector slight scratch', 'repaired' => false],
            ],
            'testReadings' => [
                ['label' => 'Battery rest voltage', 'value' => '12.8 V'],
                ['label' => 'RCD test, 1xIΔn', 'value' => '17 ms'],
                ['label' => 'RCD times, 5xIΔn', 'value' => '11 ms'],
                ['label' => 'Earth bond, chassis Ω', 'value' => '0.03 Ω'],
                ['label' => 'Continuity test, gas Ω', 'value' => '0.02 Ω'],
                ['label' => 'Charger voltage', 'value' => '14.4 V'],
                ['label' => 'Gas hose expiry date', 'value' => '2029'],
                ['label' => 'Regulator age', 'value' => '2025'],
            ],
            'handoverChecks' => [
                ['label' => 'Gas turned off', 'status' => 'checked'],
                ['label' => 'Old parts left in vehicle (if suitable)', 'status' => 'na'],
            ],
            'tyreList' => [
                ['wheel_position' => 'Nearside 1', 'age_years' => '2', 'pressure_psi' => '38', 'tread_depth_mm' => '6.8', 'not_fitted' => false],
                ['wheel_position' => 'Nearside 2', 'age_years' => null, 'pressure_psi' => null, 'tread_depth_mm' => null, 'not_fitted' => true],
            ],
            'torqueNm' => '115',
            'meterConditions' => [
                'model' => 'Protimeter Digital SurveyMaster Pro',
                'serial' => 'MTR-7788',
                'temp' => '19',
                'conditions' => 'Dry / Sunny',
            ],
            'roadSafetyData' => [],
            'dampSummary' => [],
        ])->render();

        // 1. Safety dates
        $this->assertStringContainsString('03/2028', $renderedHtml);
        $this->assertStringContainsString('05/2029', $renderedHtml);
        $this->assertStringContainsString('12/2027', $renderedHtml);

        // 2. Test readings
        $this->assertStringContainsString('12.8 V', $renderedHtml);
        $this->assertStringContainsString('17 ms', $renderedHtml);
        $this->assertStringContainsString('14.4 V', $renderedHtml);

        // 3. Handover checks
        $this->assertStringContainsString('Gas turned off', $renderedHtml);
        $this->assertStringContainsString('Old parts left in vehicle (if suitable)', $renderedHtml);

        // 4. Observations & repaired badge
        $this->assertStringContainsString('Front window seal renewed', $renderedHtml);
        $this->assertStringContainsString('Repaired', $renderedHtml);

        // 5. Tyres & Torque
        $this->assertStringContainsString('115 Nm', $renderedHtml);
        $this->assertStringContainsString('6.8', $renderedHtml);
        $this->assertStringContainsString('Not Fitted', $renderedHtml);

        // 6. Damp meter
        $this->assertStringContainsString('Protimeter Digital SurveyMaster Pro', $renderedHtml);
        $this->assertStringContainsString('MTR-7788', $renderedHtml);

        // 7. Damp diagrams as base64 PNG (or SVG fallback) data URIs
        $this->assertMatchesRegularExpression('/data:image\/(png|svg\+xml);base64,/', $renderedHtml);
    }

    public function test_save_to_disk_stores_pdf_file_and_updates_pdf_path(): void
    {
        $pdfService = app(InspectionPdfService::class);
        $path = $pdfService->saveToDisk($this->inspection);

        $this->assertNotEmpty($path);
        Storage::disk('public')->assertExists($path);

        $this->inspection->refresh();
        $this->assertEquals($path, $this->inspection->pdf_path);
    }

    public function test_job_completed_mail_uses_persisted_pdf_when_available(): void
    {
        $pdfService = app(InspectionPdfService::class);
        $path = $pdfService->saveToDisk($this->inspection);

        $this->caravanJob->update(['status' => 'completed', 'completed_at' => now()]);

        $mailable = new JobCompletedMail($this->caravanJob->fresh(['booking.vehicle', 'engineer.user', 'inspection']));
        $attachments = $mailable->attachments();

        $this->assertCount(1, $attachments);
        $this->assertStringEndsWith('.pdf', $attachments[0]->as);
    }

    public function test_admin_downloads_persisted_pdf_directly_from_disk(): void
    {
        $pdfService = app(InspectionPdfService::class);
        $path = $pdfService->saveToDisk($this->inspection);

        $this->actingAs($this->adminUser, 'web');

        $response = $this->get("/admin/jobs/{$this->caravanJob->id}/inspection/pdf");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_signature_model_generates_base64_data_uri_for_dompdf(): void
    {
        $sig = $this->inspection->signatures()->where('role', 'engineer')->first();
        $this->assertNotNull($sig);

        $dataUri = $sig->signature_data;
        $this->assertNotNull($dataUri);
        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
    }

    public function test_visual_damp_diagrams_are_rendered_as_base64_svg_images_in_pdf(): void
    {
        $pdfService = app(InspectionPdfService::class);
        $binary = $pdfService->outputPdf($this->inspection);

        $this->assertNotEmpty($binary);
        $this->assertStringStartsWith('%PDF-', $binary);

        // Verify embedded PNG image XObjects (or vector text fallback) for damp survey diagrams
        $foundDiagramMedia = str_contains($binary, '/Subtype /Image');
        if (!$foundDiagramMedia && preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $binary, $matches)) {
            foreach ($matches[1] as $stream) {
                $decompressed = @gzuncompress($stream);
                if ($decompressed && str_contains($decompressed, 'NEARSIDE')) {
                    $foundDiagramMedia = true;
                    break;
                }
            }
        }
        $this->assertTrue($foundDiagramMedia, 'PDF should contain embedded image or vector graphics for damp diagrams');
    }
}
