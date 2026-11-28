<?php

namespace Tests\Feature\Engineer;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Earning;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\JobChecklistResponse;
use App\Models\JobInspection;
use App\Models\JobPhoto;
use App\Models\JobSignature;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\StripePaymentService;
use Database\Seeders\InspectionFormSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class InspectionPhase6Test extends TestCase
{
    use RefreshDatabase;

    protected Engineer $engineer;
    protected User $engineerUser;
    protected Service $motorhomeService;
    protected Service $caravanService;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake([\App\Jobs\SendReviewRequestJob::class]);
        Storage::fake('public');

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

        // Mock StripePaymentService
        $mockStripe = Mockery::mock(StripePaymentService::class);
        $mockStripe->shouldReceive('capturePayment')->byDefault()->andReturn(true);
        $this->app->instance(StripePaymentService::class, $mockStripe);
    }

    protected function createJob(string $vehicleType, Service $service): Job
    {
        $booking = Booking::create([
            'reference' => 'MCS-P6-' . uniqid(),
            'customer_name' => 'Sarah Johnson',
            'customer_email' => 'sarah@example.com',
            'customer_phone' => '07700 900555',
            'customer_address' => '10 Green Way',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(2),
            'status' => 'in_progress',
            'total_amount' => 280.00,
        ]);

        Vehicle::create([
            'booking_id' => $booking->id,
            'make' => $vehicleType === 'caravan' ? 'Bailey' : 'Swift',
            'model' => $vehicleType === 'caravan' ? 'Pegasus' : 'Bolero',
            'vehicle_type' => $vehicleType,
            'registration_number' => $vehicleType === 'caravan' ? null : 'AB20 CDE',
        ]);

        BookingItem::create([
            'booking_id' => $booking->id,
            'service_id' => $service->id,
            'price_at_booking' => 280.00,
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_' . uniqid(),
            'amount' => 280.00,
            'currency' => 'GBP',
            'status' => 'authorized',
            'payment_method' => 'card',
        ]);

        return Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $this->engineer->id,
            'status' => 'in_progress',
            'scheduled_date' => now()->addDays(2),
        ]);
    }

    protected function populateCompleteInspection(Job $job, JobInspection $inspection, bool $isCaravan = false): void
    {
        // 1. Fill all checklist items
        foreach ($job->checklistResponses as $resp) {
            $resp->update([
                'status' => str_contains(strtolower($resp->item_name), 'frost') ? 'no' : 'pass',
            ]);
        }

        // 2. Safety dates
        $inspection->update([
            'safety_dates' => [
                'smoke' => '05/2028',
                'co' => '11/2027',
                'ext' => '01/2029',
            ],
            // 3. Test readings
            'test_readings' => [
                'bat' => '12.8V',
                'rcd1' => '22ms',
                'rcd5' => '14ms',
                'earth' => '0.04',
                'cont' => '0.02',
                'chg' => '14.2V',
                'hose' => '2026',
                'reg' => '2024',
            ],
            // 4. EICR
            'eicr' => 'no',
            // 5. Handover checks
            'handover_checks' => [
                0 => true, 1 => true, 2 => true, 3 => true,
                4 => true, 5 => true, 6 => true, 7 => 'N/A',
                8 => true, 9 => true, 10 => true, 11 => true,
            ],
        ]);

        // 6. Caravan specific
        if ($isCaravan) {
            $inspection->update([
                'torque' => [
                    'torque' => '110Nm',
                    'tsig' => 'TM',
                    'tname' => 'Tom Mitchell',
                    'tsig2' => 'N/A',
                    'tname2' => 'N/A',
                ],
                'tyres' => [
                    'age_0' => '2023', 'psi_0' => '42', 'mm_0' => '6.5',
                    'not_fitted_1' => '1',
                    'age_2' => '2023', 'psi_2' => '42', 'mm_2' => '6.2',
                    'not_fitted_3' => '1',
                    'not_fitted_4' => '1',
                ],
            ]);
        }

        // 7. Proof photo
        $job->photos()->create([
            'photo_url' => 'job-media/test.jpg',
            'media_type' => 'photo',
        ]);

        // 8. Signatures
        $inspection->signatures()->create([
            'role' => 'engineer',
            'signature_path' => 'signatures/eng.png',
            'signed_by_name' => 'Tom Mitchell',
            'signed_at' => now(),
        ]);
        $inspection->signatures()->create([
            'role' => 'customer',
            'signature_path' => 'signatures/cust.png',
            'signed_by_name' => 'Sarah Johnson',
            'signed_at' => now(),
        ]);
    }

    public function test_rule_1_and_2_unanswered_checklist_fails_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $res = $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection);

        // Leave one item pending
        $job->checklistResponses()->first()->update(['status' => 'pending']);

        $submitRes = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $submitRes->assertStatus(422);

        $labels = array_column($submitRes->json('errors.problems'), 'label');
        $this->assertTrue(collect($labels)->contains(fn ($l) => str_starts_with($l, 'Checklist, ')));
    }

    public function test_rule_3_missing_safety_dates_fail_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection);

        // Clear one safety date
        $inspection->update(['safety_dates' => ['smoke' => '05/2028', 'co' => '']]);

        $res = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $res->assertStatus(422);

        $labels = array_column($res->json('errors.problems'), 'label');
        $this->assertContains('Safety dates', $labels);
    }

    public function test_rule_4_missing_test_readings_fail_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection);

        // Remove earth reading
        $inspection->update(['test_readings' => ['bat' => '12.8V', 'rcd1' => '22ms']]);

        $res = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $res->assertStatus(422);

        $labels = array_column($res->json('errors.problems'), 'label');
        $this->assertContains('Test readings', $labels);
    }

    public function test_rule_5_missing_or_invalid_eicr_fails_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection);

        // Clear EICR
        $inspection->update(['eicr' => null]);

        $res = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $res->assertStatus(422);

        $labels = array_column($res->json('errors.problems'), 'label');
        $this->assertContains('EICR offered', $labels);
    }

    public function test_rule_6_missing_handover_checks_fail_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection);

        // Untick handover checks
        $inspection->update(['handover_checks' => [0 => true, 1 => false]]);

        $res = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $res->assertStatus(422);

        $labels = array_column($res->json('errors.problems'), 'label');
        $this->assertContains('Hand-over checks', $labels);
    }

    public function test_rule_7_caravan_missing_torque_fails_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('caravan', $this->caravanService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection, true);

        // Clear torque
        $inspection->update(['torque' => []]);

        $res = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $res->assertStatus(422);

        $labels = array_column($res->json('errors.problems'), 'label');
        $this->assertContains('Wheel bolt torque', $labels);
    }

    public function test_rule_7_torque_cannot_be_na_but_second_signoff_can_be_na(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('caravan', $this->caravanService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection, true);

        // 1. Setting torque to 'N/A' must fail gate
        $inspection->update([
            'torque' => [
                'torque' => 'N/A',
                'tsig' => 'TM',
                'tname' => 'Tom Mitchell',
                'tsig2' => 'N/A',
                'tname2' => 'N/A',
            ],
        ]);
        $failRes = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $failRes->assertStatus(422);
        $labels = array_column($failRes->json('errors.problems'), 'label');
        $this->assertContains('Wheel bolt torque', $labels);

        // 2. Setting torque/tsig/tname to real values while tsig2/tname2 are 'N/A' passes
        $inspection->update([
            'torque' => [
                'torque' => '130 Nm',
                'tsig' => 'TM',
                'tname' => 'Tom Mitchell',
                'tsig2' => 'N/A',
                'tname2' => 'N/A',
            ],
        ]);
        $passRes = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $passRes->assertStatus(200);
    }

    public function test_rule_8_caravan_missing_tyres_fails_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('caravan', $this->caravanService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection, true);

        // Clear tyres
        $inspection->update(['tyres' => []]);

        $res = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $res->assertStatus(422);

        $labels = array_column($res->json('errors.problems'), 'label');
        $this->assertContains('Tyres', $labels);
    }

    public function test_rule_9_missing_proof_media_fails_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection);

        // Delete all photos
        $job->photos()->delete();

        $res = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $res->assertStatus(422);

        $labels = array_column($res->json('errors.problems'), 'label');
        $this->assertContains('Job proof', $labels);
    }

    public function test_rule_10_missing_signatures_fail_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection);

        // Delete customer signature
        $inspection->signatures()->where('role', 'customer')->delete();

        $res = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $res->assertStatus(422);

        $labels = array_column($res->json('errors.problems'), 'label');
        $this->assertContains('Signatures', $labels);
    }

    public function test_media_upload_accepts_140mb_file_and_can_be_deleted(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        // 140MB video file (140 * 1024 KB)
        $file = UploadedFile::fake()->create('walkaround_video.mp4', 140 * 1024, 'video/mp4');

        $uploadRes = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/media", [
            'file' => $file,
            'caption' => 'Full vehicle walkaround video',
        ]);

        $uploadRes->assertStatus(201)
            ->assertJsonPath('data.media_type', 'video')
            ->assertJsonPath('data.caption', 'Full vehicle walkaround video');

        $mediaId = $uploadRes->json('data.id');
        $this->assertDatabaseHas('job_photos', [
            'id' => $mediaId,
            'media_type' => 'video',
        ]);

        // Delete media
        $deleteRes = $this->deleteJson("/api/engineer/jobs/{$job->id}/inspection/media/{$mediaId}");
        $deleteRes->assertStatus(200);

        $this->assertDatabaseMissing('job_photos', ['id' => $mediaId]);
    }

    public function test_signatures_can_be_saved_as_base64(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);

        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $sigRes = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/signature", [
            'role' => 'engineer',
            'signature' => $base64Png,
            'signed_by_name' => 'Tom Mitchell',
        ]);

        $sigRes->assertStatus(200)
            ->assertJsonPath('data.role', 'engineer')
            ->assertJsonPath('data.signed_by_name', 'Tom Mitchell');

        $this->assertDatabaseHas('job_signatures', [
            'role' => 'engineer',
            'signed_by_name' => 'Tom Mitchell',
        ]);
    }

    public function test_happy_path_submitting_complete_inspection_completes_job_and_captures_payment(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");
        $inspection = JobInspection::where('job_id', $job->id)->first();

        $this->populateCompleteInspection($job, $inspection);

        $submitRes = $this->postJson("/api/engineer/jobs/{$job->id}/inspection/submit");
        $submitRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'completed');

        // Verify database updates
        $this->assertDatabaseHas('job_inspections', [
            'id' => $inspection->id,
            'status' => 'submitted',
        ]);

        $this->assertDatabaseHas('service_jobs', [
            'id' => $job->id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('bookings', [
            'id' => $job->booking_id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('earnings', [
            'job_id' => $job->id,
            'engineer_id' => $this->engineer->id,
            'status' => 'available',
        ]);

        $this->assertDatabaseHas('reviews', [
            'job_id' => $job->id,
            'engineer_id' => $this->engineer->id,
        ]);
    }

    public function test_engineer_job_complete_endpoint_also_enforces_submit_gate(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);
        $job = $this->createJob('motorhome', $this->motorhomeService);
        $this->getJson("/api/engineer/jobs/{$job->id}/inspection");

        // Call old complete endpoint when inspection is incomplete
        $res = $this->postJson("/api/engineer/jobs/{$job->id}/complete");
        $res->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertNotEmpty($res->json('errors.problems'));
    }
}
