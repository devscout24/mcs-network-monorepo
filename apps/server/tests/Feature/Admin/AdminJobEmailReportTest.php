<?php

namespace Tests\Feature\Admin;

use App\Mail\InspectionReportSharedMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\InspectionForm;
use App\Models\Job;
use App\Models\JobInspection;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminJobEmailReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $engineerUser;
    protected Engineer $engineer;
    protected User $otherEngineerUser;
    protected Engineer $otherEngineer;
    protected Job $job;
    protected JobInspection $inspection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::where('role', 'super_admin')->first();

        // Create testing engineers
        $this->engineerUser = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
        ]);
        $this->engineer = Engineer::create([
            'user_id' => $this->engineerUser->id,
            'postcode' => 'SW1A 1AA',
            'service_radius_miles' => 50,
        ]);

        $this->otherEngineerUser = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
        ]);
        $this->otherEngineer = Engineer::create([
            'user_id' => $this->otherEngineerUser->id,
            'postcode' => 'EH1 1AA',
            'service_radius_miles' => 50,
        ]);

        // Create booking & vehicle & completed job
        $booking = Booking::create([
            'reference' => 'MCS-2026-TEST1',
            'customer_name' => 'Sarah Connor',
            'customer_email' => 'sarah.connor@example.com',
            'customer_phone' => '07700 900333',
            'customer_address' => '42 Cyberdyne Road',
            'customer_postcode' => 'SW1A 1AA',
            'preferred_date' => now()->toDateString(),
            'preferred_time_slot' => 'morning',
            'status' => 'confirmed',
            'payment_status' => 'authorized',
            'total_amount' => 280.00,
        ]);

        \App\Models\Vehicle::create([
            'booking_id' => $booking->id,
            'vehicle_type' => 'motorhome',
            'make' => 'Auto-Trail',
            'model' => 'Tracker',
            'year' => 2022,
            'registration_number' => 'MC22 REG',
            'vin' => 'AUTOTRAIL999123',
            'location_type' => 'home',
        ]);

        $this->job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $this->engineer->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $form = InspectionForm::first();

        $this->inspection = JobInspection::create([
            'job_id' => $this->job->id,
            'inspection_form_id' => $form?->id ?? 1,
            'status' => 'submitted',
            'job_reference' => 'MCS-2026-TEST1',
            'submitted_at' => now(),
        ]);

        Review::create([
            'job_id' => $this->job->id,
            'engineer_id' => $this->engineer->id,
            'token' => 'test-review-token-12345',
            'is_published' => false,
        ]);
    }

    public function test_admin_can_download_inspection_pdf_for_job(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')
            ->get("/admin/jobs/{$this->job->id}/inspection/pdf");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment; filename=', (string) $response->headers->get('content-disposition'));
    }

    public function test_admin_can_email_inspection_report_to_customer(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/jobs/{$this->job->id}/inspection/email", [
                'custom_notes' => 'Please find attached your verified certificate.',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        Mail::assertQueued(InspectionReportSharedMail::class, function ($mail) {
            return $mail->hasTo('sarah.connor@example.com')
                && $mail->customNotes === 'Please find attached your verified certificate.'
                && $mail->job->id === $this->job->id;
        });

        $this->inspection->refresh();
        $this->assertNotNull($this->inspection->last_emailed_at);
        $this->assertEquals('sarah.connor@example.com', $this->inspection->last_emailed_to);
    }

    public function test_admin_can_email_inspection_report_with_custom_recipient(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->adminUser, 'web')
            ->post("/admin/jobs/{$this->job->id}/inspection/email", [
                'email' => 'alternative.recipient@example.com',
                'custom_notes' => 'Custom note to alternative email.',
            ]);

        $response->assertSessionHasNoErrors();

        Mail::assertQueued(InspectionReportSharedMail::class, function ($mail) {
            return $mail->hasTo('alternative.recipient@example.com');
        });

        $this->inspection->refresh();
        $this->assertEquals('alternative.recipient@example.com', $this->inspection->last_emailed_to);
    }

    public function test_engineer_can_download_own_inspection_pdf_via_api(): void
    {
        $response = $this->actingAs($this->engineerUser, 'sanctum')
            ->get("/api/engineer/jobs/{$this->job->id}/inspection/pdf");

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
    }

    public function test_engineer_cannot_download_other_engineers_inspection_pdf(): void
    {
        $response = $this->actingAs($this->otherEngineerUser, 'sanctum')
            ->get("/api/engineer/jobs/{$this->job->id}/inspection/pdf");

        $response->assertStatus(403);
    }

    public function test_admin_api_can_download_pdf_and_email_report(): void
    {
        Mail::fake();

        // 1. Download PDF via Admin API
        $pdfResponse = $this->actingAs($this->adminUser, 'sanctum')
            ->get("/api/admin/jobs/{$this->job->id}/inspection/pdf");

        $pdfResponse->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfResponse->headers->get('content-type'));

        // 2. Email Report via Admin API
        $emailResponse = $this->actingAs($this->adminUser, 'sanctum')
            ->postJson("/api/admin/jobs/{$this->job->id}/inspection/email", [
                'custom_notes' => 'Dispatched via Admin REST API',
            ]);

        $emailResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'recipient' => 'sarah.connor@example.com',
                ],
            ]);

        Mail::assertQueued(InspectionReportSharedMail::class);
    }
}
