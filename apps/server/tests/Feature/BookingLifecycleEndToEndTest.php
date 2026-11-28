<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Engineer;
use App\Models\PaymentMethod;
use App\Models\PayoutRequest;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingLifecycleEndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_complete_end_to_end_platform_lifecycle(): void
    {
        // -------------------------------------------------------------
        // STEP 1: Customer checks availability for UK Postcode
        // -------------------------------------------------------------
        $availResponse = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'LS1 1AA',
            'date' => now()->addDays(3)->format('Y-m-d'),
        ]);

        $availResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'covered' => true,
                ],
            ]);

        // -------------------------------------------------------------
        // STEP 2: Customer creates booking draft with vehicle & services
        // -------------------------------------------------------------
        $service = Service::where('slug', 'motorhome-habitation-check')->first();

        $bookingDraftResponse = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'customer_name' => 'Sarah Jenkins',
            'customer_email' => 'sarah.jenkins@example.com',
            'customer_phone' => '07888123456',
            'customer_address' => '14 Headingley Lane',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'vehicle_type' => 'motorhome',
            'registration_number' => 'WK21 XYZ',
            'make' => 'Auto-Trail',
            'model' => 'Tracker FB',
            'year' => '2021',
            'current_location_type' => 'home',
        ]);

        $bookingDraftResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        $reference = $bookingDraftResponse->json('data.booking.reference');
        $bookingId = $bookingDraftResponse->json('data.booking.id');

        $this->assertNotEmpty($reference);

        // -------------------------------------------------------------
        // STEP 3: Customer confirms booking (simulating Stripe hold)
        // -------------------------------------------------------------
        $confirmResponse = $this->postJson('/api/booking/confirm', [
            'booking_reference' => $reference,
        ]);

        $confirmResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'engineer_assigned' => false,
                    'booking' => [
                        'payment_status' => 'authorized',
                    ],
                ],
            ]);

        // Dispatch & assign engineer via admin dispatch workflow
        $firstEngineer = \App\Models\Engineer::with('user')->first();
        \App\Models\Job::create([
            'booking_id' => $bookingId,
            'engineer_id' => $firstEngineer->id,
            'status' => 'new',
        ]);

        $booking = Booking::with(['job.engineer.user'])->find($bookingId);
        $this->assertNotNull($booking->job);
        $engineer = $booking->job->engineer;
        $jobId = $booking->job->id;

        // -------------------------------------------------------------
        // STEP 4: Engineer logs in and views new job
        // -------------------------------------------------------------
        $engineerUser = $engineer->user;
        $engLoginResponse = $this->postJson('/api/auth/engineer/login', [
            'email' => $engineerUser->email,
            'password' => 'Password123!',
        ]);

        $engLoginResponse->assertStatus(200);
        $engineerToken = $engLoginResponse->json('data.token');
        $engineerHeaders = [
            'Authorization' => "Bearer {$engineerToken}",
            'Accept' => 'application/json',
        ];

        // Engineer accepts job
        $acceptResponse = $this->postJson("/api/engineer/jobs/{$jobId}/accept", [], $engineerHeaders);
        $acceptResponse->assertStatus(200);
        $this->assertEquals('accepted', $booking->job->fresh()->status);

        // -------------------------------------------------------------
        // STEP 5: Engineer starts job, fills checklist, uploads photos
        // -------------------------------------------------------------
        $booking->update(['preferred_date' => now()->toDateString()]);

        $startResponse = $this->postJson("/api/engineer/jobs/{$jobId}/start", [], $engineerHeaders);
        $startResponse->assertStatus(200);
        $this->assertEquals('in_progress', $booking->job->fresh()->status);

        // Save checklist responses via digital inspection endpoint
        $checklistItems = $booking->job->fresh()->checklistResponses;
        $responses = [];
        foreach ($checklistItems as $ci) {
            $responses[] = [
                'inspection_item_id' => $ci->inspection_item_id,
                'status' => str_contains(strtolower($ci->item_name), 'frost') ? 'no' : 'pass',
                'notes' => 'Inspected and verified to standard.',
            ];
        }

        $checklistResponse = $this->postJson("/api/engineer/jobs/{$jobId}/inspection/checklist", [
            'items' => $responses,
        ], $engineerHeaders);
        $checklistResponse->assertStatus(200);

        // Upload photo proof
        $photoFile = UploadedFile::fake()->image('habitation_seal.jpg');
        $photoResponse = $this->postJson("/api/engineer/jobs/{$jobId}/photos", [
            'photo' => $photoFile,
            'caption' => 'Sealant condition inspected - no degradation',
        ], $engineerHeaders);
        $photoResponse->assertStatus(201);

        // Satisfy submit gate requirements
        $resolver = app(\App\Services\InspectionFormResolver::class);
        $inspection = $resolver->ensureInspectionExists($booking->job);
        if ($inspection) {
            foreach ($booking->job->fresh()->checklistResponses as $resp) {
                $resp->update([
                    'status' => str_contains(strtolower($resp->item_name), 'frost') ? 'no' : 'pass',
                ]);
            }
            $inspection->update([
                'safety_dates' => ['smoke' => '05/2028', 'co' => '11/2027', 'ext' => '01/2029'],
                'test_readings' => [
                    'bat' => '12.8V', 'rcd1' => '22ms', 'rcd5' => '14ms', 'earth' => '0.04',
                    'cont' => '0.02', 'chg' => '14.2V', 'hose' => '2026', 'reg' => '2024',
                ],
                'eicr' => 'no',
                'handover_checks' => array_fill(0, 12, true),
            ]);
            $inspection->signatures()->create(['role' => 'engineer', 'signature_path' => 'sig.png', 'signed_at' => now()]);
            $inspection->signatures()->create(['role' => 'customer', 'signature_path' => 'sig2.png', 'signed_at' => now()]);
        }

        // -------------------------------------------------------------
        // STEP 6: Engineer marks job complete
        // -------------------------------------------------------------
        $completeResponse = $this->postJson("/api/engineer/jobs/{$jobId}/complete", [
            'engineer_notes' => 'All habitation checks completed successfully.',
        ], $engineerHeaders);

        $completeResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertEquals('completed', $booking->job->fresh()->status);
        $this->assertEquals('captured', $booking->fresh()->payment_status);

        $reviewToken = $completeResponse->json('data.review_token');
        $this->assertNotEmpty($reviewToken);

        // -------------------------------------------------------------
        // STEP 7: Customer verifies token & submits review
        // -------------------------------------------------------------
        $verifyReview = $this->getJson("/api/reviews/verify/{$reviewToken}");
        $verifyReview->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'booking' => [
                        'service_name' => $booking->items->first()?->service?->name ?? 'Habitation Checks & Caravan Servicing',
                    ],
                ],
            ]);

        $submitReview = $this->postJson('/api/reviews/submit', [
            'token' => $reviewToken,
            'overall_rating' => 5,
            'punctuality_rating' => 5,
            'quality_rating' => 5,
            'communication_rating' => 5,
            'comment' => 'Outstanding service! Very thorough and explained everything clearly.',
        ]);

        $submitReview->assertStatus(200)
            ->assertJson(['success' => true]);

        // Review token is single use
        $reverify = $this->getJson("/api/reviews/verify/{$reviewToken}");
        $reverify->assertStatus(410);

        // -------------------------------------------------------------
        // STEP 8: Engineer requests payout
        // -------------------------------------------------------------
        $paymentMethod = PaymentMethod::create([
            'engineer_id' => $engineer->id,
            'account_holder_name' => $engineerUser->name,
            'bank_name' => 'Lloyds Bank',
            'account_number' => '12345678',
            'sort_code' => '309089',
            'is_default' => true,
        ]);

        $payoutRequestResponse = $this->postJson('/api/engineer/payouts/request', [
            'amount' => 100.00,
            'payment_method_id' => $paymentMethod->id,
        ], $engineerHeaders);

        $payoutRequestResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        $payoutId = $payoutRequestResponse->json('data.id');

        // -------------------------------------------------------------
        // STEP 9: Super Admin approves payout
        // -------------------------------------------------------------
        app('auth')->forgetGuards();

        $adminLoginResponse = $this->postJson('/api/auth/admin/login', [
            'email' => 'admin@mcsnetwork.co.uk',
            'password' => 'Password123!',
        ]);
        $adminLoginResponse->assertStatus(200);
        $adminToken = $adminLoginResponse->json('data.token');

        $adminHeaders = [
            'Authorization' => "Bearer {$adminToken}",
            'Accept' => 'application/json',
        ];

        $approvePayoutResponse = $this->postJson("/api/admin/payouts/{$payoutId}/approve", [
            'admin_notes' => 'BACS Faster Payment sent.',
        ], $adminHeaders);

        $approvePayoutResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $payout = PayoutRequest::find($payoutId);
        $this->assertEquals('processed', $payout->status);
    }
}
