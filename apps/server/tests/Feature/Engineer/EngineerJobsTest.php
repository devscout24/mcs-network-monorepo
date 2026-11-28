<?php

namespace Tests\Feature\Engineer;

use App\Models\Job;
use App\Models\User;
use App\Services\InspectionFormResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EngineerJobsTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineerUser;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->engineerUser = User::where('email', 'dave@mcsnetwork.co.uk')->first();
        $this->token = $this->engineerUser->createToken('test-token', ['role:engineer'])->plainTextToken;
    }

    public function test_engineer_can_view_dashboard_kpis(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/engineer/dashboard');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'engineer' => [
                        'name' => 'Dave Miller',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'kpis' => [
                        'new_jobs',
                        'active_jobs',
                        'completed_this_month',
                        'available_earnings',
                        'pending_earnings',
                    ],
                ],
            ]);
    }

    public function test_engineer_can_view_tabbed_jobs(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/engineer/jobs?tab=new');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'status',
                        'booking_reference',
                    ],
                ],
            ]);
    }

    public function test_engineer_can_accept_new_job(): void
    {
        $job = Job::where('engineer_id', $this->engineerUser->engineer->id)
            ->where('status', 'new')
            ->first();

        $this->assertNotNull($job);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/accept");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $job->id,
                    'status' => 'accepted',
                ],
            ]);

        $this->assertEquals('accepted', $job->fresh()->status);
        $this->assertGreaterThan(0, $job->fresh()->checklistResponses()->count());
    }

    public function test_engineer_can_start_accepted_job(): void
    {
        $job = Job::where('engineer_id', $this->engineerUser->engineer->id)
            ->where('status', 'accepted')
            ->first();

        if ($job->booking) {
            $job->booking->update(['preferred_date' => now()->toDateString()]);
        }

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/start");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $job->id,
                    'status' => 'in_progress',
                ],
            ]);

        $this->assertEquals('in_progress', $job->fresh()->status);
    }

    public function test_engineer_cannot_start_job_before_scheduled_date(): void
    {
        $job = Job::where('engineer_id', $this->engineerUser->engineer->id)
            ->where('status', 'accepted')
            ->first();

        $job->booking->update(['preferred_date' => now()->addDays(2)->toDateString()]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/start");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        // But setting to today allows starting without error
        $job->booking->update(['preferred_date' => now()->toDateString()]);
        $responseToday = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/start");

        $responseToday->assertStatus(200);
        $this->assertEquals('in_progress', $job->fresh()->status);
    }

    public function test_engineer_can_save_checklist_responses(): void
    {
        $job = Job::where('engineer_id', $this->engineerUser->engineer->id)->first();
        $inspection = InspectionFormResolver::resolveForJob($job);
        $inspection->load('form.sections.items');
        $firstItem = $inspection->form->sections->first()->items->first();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/inspection/checklist", [
                'items' => [
                    [
                        'inspection_item_id' => $firstItem->id,
                        'status' => 'pass',
                        'notes' => 'Tested and verified',
                    ],
                ],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('job_checklist_responses', [
            'job_id' => $job->id,
            'inspection_item_id' => $firstItem->id,
            'status' => 'pass',
        ]);
    }

    public function test_engineer_can_upload_photo_proof(): void
    {
        Storage::fake('public');

        $job = Job::where('engineer_id', $this->engineerUser->engineer->id)
            ->first();

        $file = UploadedFile::fake()->image('damp_reading.jpg', 800, 600);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/photos", [
                'photo' => $file,
                'caption' => 'Wall moisture reading at 11%',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'caption' => 'Wall moisture reading at 11%',
                ],
            ]);

        $this->assertDatabaseHas('job_photos', [
            'job_id' => $job->id,
            'caption' => 'Wall moisture reading at 11%',
        ]);
    }

    public function test_engineer_can_complete_job_and_earn_payout(): void
    {
        $job = Job::where('engineer_id', $this->engineerUser->engineer->id)
            ->where('status', 'accepted')
            ->first();

        // 1. Verify attempting to complete without filling up checklist returns 422
        $unfilledResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/complete", [
                'engineer_notes' => 'Inspection completed thoroughly. Customer satisfied.',
            ]);
        $unfilledResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        // 2. Complete all checklist items and required submit gate fields
        foreach ($job->checklistResponses as $resp) {
            $resp->update([
                'status' => str_contains(strtolower($resp->item_name), 'frost') ? 'no' : 'pass',
            ]);
        }
        $resolver = app(\App\Services\InspectionFormResolver::class);
        $inspection = $resolver->ensureInspectionExists($job);
        if ($inspection) {
            $inspection->update([
                'safety_dates' => ['smoke' => '05/2028', 'co' => '11/2027', 'ext' => '01/2029'],
                'test_readings' => [
                    'bat' => '12.8V', 'rcd1' => '22ms', 'rcd5' => '14ms', 'earth' => '0.04',
                    'cont' => '0.02', 'chg' => '14.2V', 'hose' => '2026', 'reg' => '2024',
                ],
                'eicr' => 'no',
                'handover_checks' => array_fill(0, 12, true),
                'torque' => ['torque' => '110Nm', 'tsig' => 'TM', 'tname' => 'Tom', 'tsig2' => 'N/A', 'tname2' => 'N/A'],
                'tyres' => [
                    'not_fitted_0' => '1', 'not_fitted_1' => '1', 'not_fitted_2' => '1',
                    'not_fitted_3' => '1', 'not_fitted_4' => '1',
                ],
            ]);
            $job->photos()->create(['photo_url' => 'test.jpg', 'media_type' => 'photo']);
            $inspection->signatures()->create(['role' => 'engineer', 'signature_path' => 'sig.png', 'signed_at' => now()]);
            $inspection->signatures()->create(['role' => 'customer', 'signature_path' => 'sig2.png', 'signed_at' => now()]);
        }

        // 3. Now completing the job succeeds
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/complete", [
                'engineer_notes' => 'Inspection completed thoroughly. Customer satisfied.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'job' => [
                        'status' => 'completed',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'review_token',
                ],
            ]);

        $this->assertEquals('completed', $job->fresh()->status);

        // Verify earnings record created
        $this->assertDatabaseHas('earnings', [
            'engineer_id' => $this->engineerUser->engineer->id,
            'job_id' => $job->id,
            'status' => 'available',
        ]);

        // Verify customer review record created
        $this->assertDatabaseHas('reviews', [
            'job_id' => $job->id,
            'engineer_id' => $this->engineerUser->engineer->id,
        ]);
    }

    public function test_engineer_can_view_and_update_schedule(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/engineer/schedule');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    'is_available',
                    'schedules' => [
                        '*' => [
                            'day_of_week',
                            'day_name',
                            'start_time',
                            'end_time',
                            'is_available',
                        ],
                    ],
                ],
            ]);

        // Update Monday schedule
        $updateResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/engineer/schedule', [
                'schedules' => [
                    [
                        'day_of_week' => 1,
                        'start_time' => '07:30',
                        'end_time' => '18:00',
                        'is_available' => true,
                    ],
                ],
            ]);

        $updateResponse->assertStatus(200);
    }

    public function test_engineer_can_toggle_availability(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/engineer/availability', [
                'is_available' => false,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_available' => false,
                ],
            ]);

        $this->assertFalse((bool) $this->engineerUser->engineer->fresh()->is_available);
    }

    public function test_engineer_schedule_returns_up_to_2_months_of_days_by_default(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/engineer/schedule');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_days' => 84,
                ],
            ]);

        $days = $response->json('data.days');
        $this->assertCount(84, $days);
        $this->assertEquals(84, $response->json('data.total_days'));
        $this->assertNotNull($response->json('data.start_date'));
        $this->assertNotNull($response->json('data.end_date'));
    }

    public function test_engineer_schedule_includes_future_booked_jobs_within_2_months(): void
    {
        $futureDate = now()->addWeeks(3)->startOfWeek()->format('Y-m-d');

        $booking = \App\Models\Booking::create([
            'reference' => 'MCS-FUTURE-3W',
            'status' => 'confirmed',
            'payment_status' => 'authorized',
            'customer_name' => 'Future Booking Customer',
            'customer_email' => 'future@example.com',
            'customer_phone' => '07123456789',
            'customer_postcode' => 'SW1A 1AA',
            'customer_address' => '10 Downing Street',
            'preferred_date' => $futureDate,
            'preferred_time_slot' => '10:00',
            'total_amount' => 250.00,
            'deposit_amount' => 50.00,
        ]);

        $service = \App\Models\Service::first();
        \App\Models\BookingItem::create([
            'booking_id' => $booking->id,
            'service_id' => $service->id,
            'price' => 250.00,
        ]);

        $job = \App\Models\Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $this->engineerUser->engineer->id,
            'status' => 'accepted',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/engineer/schedule');

        $response->assertStatus(200);

        $days = collect($response->json('data.days'));
        $targetDay = $days->firstWhere('date', $futureDate);

        $this->assertNotNull($targetDay, "Future date {$futureDate} should exist in schedule days.");
        $this->assertCount(1, $targetDay['jobs']);
        $this->assertEquals('MCS-FUTURE-3W', $targetDay['jobs'][0]['reference']);
        $this->assertEquals('10:00', $targetDay['jobs'][0]['time']);
        $this->assertEquals('accepted', $targetDay['jobs'][0]['status']);
    }
}
