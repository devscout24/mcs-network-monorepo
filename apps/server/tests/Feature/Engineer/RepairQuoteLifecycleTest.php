<?php

namespace Tests\Feature\Engineer;

use App\Models\Booking;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RepairQuoteLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineerUser;
    protected Engineer $engineer;
    protected Job $job;
    protected Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        // Create repair service
        $repairService = Service::create([
            'name' => 'Repairs',
            'slug' => 'repairs',
            'price_from' => 75.00,
            'is_system' => true,
            'is_active' => true,
        ]);

        // Create engineer
        $this->engineerUser = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
            'email' => 'tom.mitchell@example.com',
            'name' => 'Tom Mitchell',
        ]);

        $this->engineer = Engineer::create([
            'user_id' => $this->engineerUser->id,
            'slug' => 'tom-mitchell',
            'postcode' => 'LS1 1AA',
            'service_radius_miles' => 50,
            'is_active' => true,
        ]);

        // Create customer booking
        $this->booking = Booking::create([
            'reference' => 'MCS-20487',
            'customer_name' => 'Sarah Johnson',
            'customer_email' => 'sarah.johnson@example.com',
            'customer_phone' => '07700900123',
            'customer_address' => '42 Park Lane',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS2 8EY',
            'preferred_date' => now()->addDays(2),
            'preferred_time_slot' => '08:00 - 12:00',
            'total_amount' => 75.00,
            'status' => 'confirmed',
            'payment_status' => 'authorized',
        ]);

        Vehicle::create([
            'booking_id' => $this->booking->id,
            'vehicle_type' => 'motorhome',
            'make' => 'Swift',
            'model' => 'Bolero 684',
            'registration_number' => 'LK19 SWF',
        ]);

        $this->job = Job::create([
            'booking_id' => $this->booking->id,
            'engineer_id' => $this->engineer->id,
            'status' => 'accepted',
        ]);
    }

    public function test_full_repair_quote_and_execution_lifecycle(): void
    {
        Sanctum::actingAs($this->engineerUser, ['role:engineer']);

        // 1. Engineer calculates quote preview
        $calcResponse = $this->postJson("/api/engineer/jobs/{$this->job->id}/repair-quote/calculate", [
            'parts' => [
                ['description' => 'Water pump (12V, 7 bar)', 'cost_price' => 62.00],
                ['description' => 'Pressure switch assembly', 'cost_price' => 140.00],
            ],
            'delivery' => [
                ['description' => 'Next day carriage', 'cost_price' => 8.50],
            ],
            'labour' => [
                ['description' => 'Fit new pump and pressure switch', 'hours' => 1.5],
                ['description' => 'Test and bleed water system', 'hours' => 0.5],
            ],
        ]);

        $calcResponse->assertStatus(200);
        $this->assertEquals(491.80, $calcResponse->json('data.total_amount'));
        $this->assertEquals(156.20, $calcResponse->json('data.engineer_earnings'));

        // 2. Engineer sends Quote v1
        $storeResponse = $this->postJson("/api/engineer/jobs/{$this->job->id}/repair-quote", [
            'version' => 1,
            'parts' => [
                ['description' => 'Water pump (12V, 7 bar)', 'cost_price' => 62.00],
                ['description' => 'Pressure switch assembly', 'cost_price' => 140.00],
            ],
            'delivery' => [
                ['description' => 'Next day carriage', 'cost_price' => 8.50],
            ],
            'labour' => [
                ['description' => 'Fit new pump and pressure switch', 'hours' => 1.5],
                ['description' => 'Test and bleed water system', 'hours' => 0.5],
            ],
        ]);

        $storeResponse->assertStatus(200);
        $quoteToken = $storeResponse->json('data.token');
        $this->assertNotEmpty($quoteToken);
        $this->assertEquals('sent', $storeResponse->json('data.status'));
        $this->assertEquals('quote_sent', $this->job->fresh()->status);

        // 3. Customer views public quote (C3)
        $publicViewResponse = $this->getJson("/api/quotes/{$quoteToken}");
        $publicViewResponse->assertStatus(200);
        $this->assertEquals('Q-20487-1', $publicViewResponse->json('data.quote_reference'));
        $this->assertEquals(491.80, $publicViewResponse->json('data.financials.total_amount'));

        // 4. Customer declines quote with reason (C3 decline)
        $declineResponse = $this->postJson("/api/quotes/{$quoteToken}/decline", [
            'reason' => 'The price is higher than I expected',
        ]);
        $declineResponse->assertStatus(200);
        $this->assertEquals('declined', $declineResponse->json('data.status'));
        $this->assertEquals('quote_declined', $this->job->fresh()->status);

        // 5. Engineer edits quote as Version 2 (cheaper part, e.g. £100 switch instead of £140)
        $v2Response = $this->postJson("/api/engineer/jobs/{$this->job->id}/repair-quote", [
            'version' => 2,
            'parts' => [
                ['description' => 'Water pump (12V, 7 bar)', 'cost_price' => 62.00],
                ['description' => 'Standard pressure switch', 'cost_price' => 100.00],
            ],
            'delivery' => [
                ['description' => 'Next day carriage', 'cost_price' => 8.50],
            ],
            'labour' => [
                ['description' => 'Fit pump & switch', 'hours' => 1.5],
                ['description' => 'Test system', 'hours' => 0.5],
            ],
        ]);

        $v2Response->assertStatus(200);
        $v2Token = $v2Response->json('data.token');
        $this->assertEquals(2, $v2Response->json('data.version'));
        $this->assertEquals('Q-20487-2', $v2Response->json('data.quote_reference'));

        // 6. Customer accepts version 2 and pays upfront
        $acceptResponse = $this->postJson("/api/quotes/{$v2Token}/accept", [
            'signed_name' => 'Sarah Johnson',
        ]);
        $acceptResponse->assertStatus(200);
        $this->assertNotEmpty($acceptResponse->json('data.payment_url'));

        // 7. Verify payment
        $verifyResponse = $this->postJson("/api/quotes/{$v2Token}/verify-payment", [
            'session_id' => 'cs_test_repair_123',
        ]);
        $verifyResponse->assertStatus(200);
        $this->assertEquals('paid', $verifyResponse->json('data.status'));
        $this->assertEquals('quote_paid', $this->job->fresh()->status);

        // Verify engineer earning created in "held_in_job_pot"
        $earning = $this->job->earning;
        $this->assertNotNull($earning);
        $this->assertEquals('held_in_job_pot', $earning->status);

        // Verify engineer dashboard returns action_needed_repair_job (Figma S2)
        $dashResponse = $this->getJson('/api/engineer/dashboard');
        $dashResponse->assertStatus(200);
        $this->assertNotNull($dashResponse->json('data.action_needed_repair_job'));
        $this->assertEquals($this->job->id, $dashResponse->json('data.action_needed_repair_job.id'));
        $this->assertEquals('quote_paid', $dashResponse->json('data.action_needed_repair_job.repair_phase'));

        // 8. Engineer books repair appointment (R2)
        $bookDate = now()->addDays(5)->format('Y-m-d');
        $bookResponse = $this->postJson("/api/engineer/jobs/{$this->job->id}/repair/book", [
            'scheduled_date' => $bookDate,
            'time_slot' => 'morning',
            'notes' => 'Customer confirmed morning time.',
        ]);
        $bookResponse->assertStatus(200);
        $this->assertEquals('repair_booked', $this->job->fresh()->status);
        $this->assertStringStartsWith($bookDate, $bookResponse->json('data.scheduled_date'));

        // Once booked, action_needed_repair_job is cleared from dashboard home
        $dashAfterBook = $this->getJson('/api/engineer/dashboard');
        $dashAfterBook->assertStatus(200);
        $this->assertNull($dashAfterBook->json('data.action_needed_repair_job'));

        // 9. Engineer completes repair and submits proof (R3)
        $proofResponse = $this->postJson("/api/engineer/jobs/{$this->job->id}/repair/proof", [
            'video_url' => 'https://example.com/repair-water-pump.mp4',
            'photos' => ['https://example.com/photo1.jpg', 'https://example.com/photo2.jpg'],
            'customer_confirmed' => true,
            'engineer_notes' => 'New pump and switch tested and bled. Zero leaks.',
        ]);
        $proofResponse->assertStatus(200);
        $this->assertEquals('awaiting_mcs_signoff', $this->job->fresh()->status);

        // Verify Admin can view the job detail page with appointment and proof without error
        $adminUser = User::factory()->create(['role' => 'admin', 'is_active' => true, 'email' => 'admin@mcsnetwork.co.uk']);
        $adminView = $this->actingAs($adminUser, 'web')->get("/admin/jobs/{$this->job->id}");
        $adminView->assertStatus(200);
        $adminView->assertSee('Repair Appointment Booked');
        $adminView->assertSee('Proof of Work Evidence');
        $adminView->assertSee('Sign Off Repair');

        // 10. Admin checks and signs off repair
        $service = app(\App\Services\RepairQuoteService::class);
        $service->adminSignOff($this->job->fresh(), $adminUser, 'Senior engineer checked proof video. Passed.');

        $this->assertEquals('completed', $this->job->fresh()->status);
        $this->assertEquals('available', $this->job->earning->fresh()->status);

        // Verify Admin view shows signed off status
        $adminViewSignedOff = $this->actingAs($adminUser)->get("/admin/jobs/{$this->job->id}");
        $adminViewSignedOff->assertStatus(200);
        $adminViewSignedOff->assertSee('Signed Off by');

        // Customer can view online invoice (C4)
        $invoiceResponse = $this->getJson("/api/quotes/{$v2Token}/invoice");
        $invoiceResponse->assertStatus(200);
        $this->assertEquals('PAID', $invoiceResponse->json('data.status'));
        $this->assertEquals('INV-20487-2', $invoiceResponse->json('data.invoice_reference'));
    }
}
