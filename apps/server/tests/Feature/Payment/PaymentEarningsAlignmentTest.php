<?php

namespace Tests\Feature\Payment;

use App\Models\Booking;
use App\Models\Earning;
use App\Models\Job;
use App\Models\Payment;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentEarningsAlignmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineerUser;
    protected string $token;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->engineerUser = User::where('email', 'dave@mcsnetwork.co.uk')->first();
        $this->token = $this->engineerUser->createToken('test-token', ['role:engineer'])->plainTextToken;
        $this->adminUser = User::where('role', 'super_admin')->first();
    }

    public function test_engineer_completes_job_with_custom_capture_amount_and_aligns_earnings(): void
    {
        $engineer = $this->engineerUser->engineer;

        $booking = Booking::create([
            'reference' => 'MCS-ALIGN-TEST-01',
            'customer_name' => 'Align Customer',
            'customer_email' => 'align@example.com',
            'customer_phone' => '07700900888',
            'customer_address' => '12 Align Way',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->toDateString(),
            'total_amount' => 200.00,
            'deposit_amount' => 50.00,
            'status' => 'assigned',
            'payment_status' => 'authorized',
            'stripe_payment_intent_id' => 'pi_test_align_hold_001',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
            'amount' => 200.00,
            'currency' => 'gbp',
            'status' => 'authorized',
        ]);

        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        // Complete checklist and submit gate fields
        $resolver = app(\App\Services\InspectionFormResolver::class);
        $inspection = $resolver->ensureInspectionExists($job);
        if ($inspection) {
            foreach ($job->checklistResponses as $resp) {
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
            $job->photos()->create(['photo_url' => 'test.jpg', 'media_type' => 'photo']);
            $inspection->signatures()->create(['role' => 'engineer', 'signature_path' => 'sig.png', 'signed_at' => now()]);
            $inspection->signatures()->create(['role' => 'customer', 'signature_path' => 'sig2.png', 'signed_at' => now()]);
        }

        // Complete job with final_amount = 160.00 (less than 200.00 hold)
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/complete", [
                'engineer_notes' => 'Job complete, minor discount applied.',
                'final_amount' => 160.00,
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // 1. Verify Payment ledger captured exactly 160.00
        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_align_hold_001',
            'status' => 'captured',
            'captured_amount' => 160.00,
        ]);

        // 2. Verify booking updated
        $this->assertEquals(160.00, (float) $booking->fresh()->total_amount);
        $this->assertEquals('captured', $booking->fresh()->payment_status);
        $this->assertEquals('completed', $booking->fresh()->status);

        // 3. Verify earnings derived strictly from captured 160.00 (not quoted 200.00)
        // 15% platform fee of 160.00 = 24.00, net = 136.00
        $earning = Earning::where('job_id', $job->id)->first();
        $this->assertNotNull($earning);
        $this->assertEquals(160.00, (float) $earning->gross_amount);
        $this->assertEquals(24.00, (float) $earning->platform_fee);
        $this->assertEquals(136.00, (float) $earning->net_amount);
    }

    public function test_engineer_cannot_exceed_preauthorized_hold_amount(): void
    {
        $engineer = $this->engineerUser->engineer;

        $booking = Booking::create([
            'reference' => 'MCS-EXCEED-TEST-02',
            'customer_name' => 'Exceed Customer',
            'customer_email' => 'exceed@example.com',
            'customer_phone' => '07700900999',
            'customer_address' => '34 Exceed Lane',
            'customer_postcode' => 'LS2 2BB',
            'preferred_date' => now()->toDateString(),
            'total_amount' => 100.00,
            'deposit_amount' => 25.00,
            'status' => 'assigned',
            'payment_status' => 'authorized',
            'stripe_payment_intent_id' => 'pi_test_exceed_hold_002',
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
            'amount' => 100.00,
            'currency' => 'gbp',
            'status' => 'authorized',
        ]);

        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $job->checklistResponses()->create([
            'item_name' => 'Test Check',
            'section' => 'Gas',
            'status' => 'pass',
        ]);

        // Attempting to capture 150.00 on a 100.00 hold must fail
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/engineer/jobs/{$job->id}/complete", [
                'engineer_notes' => 'Attempting to capture more than held.',
                'final_amount' => 150.00,
            ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertEquals('authorized', $booking->fresh()->payment_status);
        $this->assertEquals('in_progress', $job->fresh()->status);
    }

    public function test_admin_overview_kpis_reflect_captured_amounts_from_payment_ledger(): void
    {
        $booking = Booking::first();
        Payment::create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_kpi_captured_999',
            'amount' => 350.00,
            'captured_amount' => 350.00,
            'currency' => 'gbp',
            'status' => 'captured',
        ]);

        $adminToken = $this->adminUser->createToken('admin-test', ['role:super_admin'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->getJson('/api/admin/overview');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $gross = $response->json('data.kpis.total_gross_revenue');
        $this->assertGreaterThanOrEqual(350.00, $gross);
    }

    public function test_admin_settings_blade_displays_stripe_gateway_telemetry(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')
            ->get('/admin/settings');

        $response->assertStatus(200)
            ->assertSee('Stripe Payment Gateway & Webhook Health', false)
            ->assertSee('Publishable Key')
            ->assertSee('Secret API Key')
            ->assertSee('Realized Captured Revenue');
    }
}
