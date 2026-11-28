<?php

namespace Tests\Feature\Policy;

use App\Models\Booking;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ResourceAuthorizationPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineerUser1;
    protected Engineer $engineer1;
    protected string $token1;

    protected User $engineerUser2;
    protected Engineer $engineer2;
    protected string $token2;

    protected User $adminUser;
    protected string $adminToken;

    protected Job $job1;
    protected Job $job2;

    protected PaymentMethod $paymentMethod1;
    protected PaymentMethod $paymentMethod2;

    protected function setUp(): void
    {
        parent::setUp();

        // Engineer 1
        $this->engineerUser1 = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
        ]);
        $this->engineer1 = Engineer::create([
            'user_id' => $this->engineerUser1->id,
            'is_available' => true,
            'postcode' => 'SW1A 1AA',
            'service_radius_miles' => 30,
        ]);
        $this->token1 = $this->engineerUser1->createToken('test', ['role:engineer'])->plainTextToken;

        // Engineer 2
        $this->engineerUser2 = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
        ]);
        $this->engineer2 = Engineer::create([
            'user_id' => $this->engineerUser2->id,
            'is_available' => true,
            'postcode' => 'M1 1AE',
            'service_radius_miles' => 25,
        ]);
        $this->token2 = $this->engineerUser2->createToken('test', ['role:engineer'])->plainTextToken;

        // Admin User
        $this->adminUser = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $this->adminToken = $this->adminUser->createToken('test', ['role:admin'])->plainTextToken;

        // Create Bookings & Jobs
        $booking1 = Booking::create([
            'reference' => 'MCS-POL-001',
            'customer_name' => 'Alice Customer',
            'customer_email' => 'alice@example.com',
            'customer_phone' => '07700900001',
            'customer_address' => '10 Downing Street',
            'customer_city' => 'London',
            'customer_postcode' => 'SW1A 1AA',
            'preferred_date' => now()->addDays(1),
            'status' => 'confirmed',
            'total_amount' => 150.00,
        ]);
        $this->job1 = Job::create([
            'booking_id' => $booking1->id,
            'engineer_id' => $this->engineer1->id,
            'status' => 'new',
        ]);

        $booking2 = Booking::create([
            'reference' => 'MCS-POL-002',
            'customer_name' => 'Bob Customer',
            'customer_email' => 'bob@example.com',
            'customer_phone' => '07700900002',
            'customer_address' => '20 Market Street',
            'customer_city' => 'Manchester',
            'customer_postcode' => 'M1 1AE',
            'preferred_date' => now()->addDays(2),
            'status' => 'confirmed',
            'total_amount' => 200.00,
        ]);
        $this->job2 = Job::create([
            'booking_id' => $booking2->id,
            'engineer_id' => $this->engineer2->id,
            'status' => 'new',
        ]);

        // Payment Methods
        $this->paymentMethod1 = PaymentMethod::create([
            'engineer_id' => $this->engineer1->id,
            'account_holder_name' => 'Engineer 1 Ltd',
            'bank_name' => 'Barclays',
            'account_number' => '12345678',
            'sort_code' => '20-00-00',
            'is_default' => true,
        ]);

        $this->paymentMethod2 = PaymentMethod::create([
            'engineer_id' => $this->engineer2->id,
            'account_holder_name' => 'Engineer 2 Ltd',
            'bank_name' => 'HSBC',
            'account_number' => '87654321',
            'sort_code' => '40-00-00',
            'is_default' => true,
        ]);
    }

    public function test_engineer_can_view_own_job(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->getJson("/api/engineer/jobs/{$this->job1->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $this->job1->id,
                ],
            ]);
    }

    public function test_engineer_cannot_view_another_engineers_job(): void
    {
        // Engineer 1 attempts to access Engineer 2's job
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->getJson("/api/engineer/jobs/{$this->job2->id}");

        $response->assertStatus(403);
    }

    public function test_engineer_cannot_accept_another_engineers_job(): void
    {
        // Engineer 1 attempts to accept Engineer 2's job
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->postJson("/api/engineer/jobs/{$this->job2->id}/accept");

        $response->assertStatus(403);
    }

    public function test_engineer_cannot_decline_another_engineers_job(): void
    {
        // Engineer 1 attempts to decline Engineer 2's job
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->postJson("/api/engineer/jobs/{$this->job2->id}/decline", [
                'reason' => 'Not in my area',
            ]);

        $response->assertStatus(403);
    }

    public function test_engineer_cannot_start_another_engineers_job(): void
    {
        // Engineer 1 attempts to start Engineer 2's job
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->postJson("/api/engineer/jobs/{$this->job2->id}/start");

        $response->assertStatus(403);
    }

    public function test_engineer_cannot_access_another_engineers_inspection(): void
    {
        // Engineer 1 attempts to get digital inspection for Engineer 2's job
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->getJson("/api/engineer/jobs/{$this->job2->id}/inspection");

        $response->assertStatus(403);
    }

    public function test_engineer_cannot_delete_another_engineers_payment_method(): void
    {
        // Engineer 1 attempts to delete Engineer 2's payment method
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->deleteJson("/api/engineer/payment-methods/{$this->paymentMethod2->id}");

        $response->assertStatus(403);
    }

    public function test_engineer_can_delete_own_payment_method(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->deleteJson("/api/engineer/payment-methods/{$this->paymentMethod1->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseMissing('payment_methods', [
            'id' => $this->paymentMethod1->id,
        ]);
    }

    public function test_engineer_cannot_request_payout_with_another_engineers_payment_method(): void
    {
        // Give engineer 1 some available earnings
        \App\Models\Earning::create([
            'engineer_id' => $this->engineer1->id,
            'job_id' => $this->job1->id,
            'gross_amount' => 100.00,
            'platform_fee' => 15.00,
            'net_amount' => 85.00,
            'status' => 'available',
        ]);

        // Engineer 1 tries to request payout using Engineer 2's payment method
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token1)
            ->postJson('/api/engineer/payouts/request', [
                'amount' => 50.00,
                'payment_method_id' => $this->paymentMethod2->id,
            ]);

        $response->assertStatus(403);
    }

    public function test_admin_bypasses_engineer_policies_via_before_hook(): void
    {
        $this->assertTrue(Gate::forUser($this->adminUser)->allows('view', $this->job1));
        $this->assertTrue(Gate::forUser($this->adminUser)->allows('update', $this->job1));
        $this->assertTrue(Gate::forUser($this->adminUser)->allows('delete', $this->paymentMethod1));
    }
}
