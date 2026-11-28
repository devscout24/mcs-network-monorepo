<?php

namespace Tests\Feature\Engineer;

use App\Models\Earning;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EngineerEarningsAndProfileTest extends TestCase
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

    public function test_engineer_can_view_earnings_summary_and_ledger(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/engineer/earnings');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    'summary' => [
                        'available_balance',
                        'pending_balance',
                        'total_paid_out',
                    ],
                    'earnings' => [
                        'current_page',
                        'data',
                    ],
                ],
            ]);
    }

    public function test_engineer_can_add_encrypted_payment_method(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/engineer/payment-methods', [
                'account_holder_name' => 'David Miller Business',
                'bank_name' => 'Santander UK',
                'account_number' => '99887766',
                'sort_code' => '09-01-28',
                'is_default' => true,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'bank_name' => 'Santander UK',
                    'masked_account_number' => '****7766',
                    'sort_code' => '09-01-28',
                ],
            ]);

        // Verify account number is encrypted in raw database
        $raw = PaymentMethod::where('bank_name', 'Santander UK')->first();
        $this->assertNotEquals('99887766', $raw->getRawOriginal('account_number'));
        $this->assertEquals('99887766', $raw->account_number); // Decrypted via cast
    }

    public function test_engineer_can_request_payout_within_available_balance(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/engineer/payouts/request', [
                'amount' => 50.00,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Payout request submitted! Admin will process transfer to your bank.',
                'data' => [
                    'amount' => 50.00,
                    'status' => 'pending',
                ],
            ]);

        $this->assertDatabaseHas('payout_requests', [
            'engineer_id' => $this->engineerUser->engineer->id,
            'amount' => 50.00,
            'status' => 'pending',
        ]);
    }

    public function test_engineer_cannot_request_payout_exceeding_balance(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/engineer/payouts/request', [
                'amount' => 99999.00,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_engineer_can_view_and_update_profile(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/engineer/profile', [
                'phone' => '07999 123456',
                'service_radius_miles' => 45,
                'service_area' => 'Greater Leeds & Yorkshire Dales',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'phone' => '07999 123456',
                    'service_radius_miles' => 45,
                    'service_area' => 'Greater Leeds & Yorkshire Dales',
                ],
            ]);

        $this->assertEquals('07999 123456', $this->engineerUser->fresh()->phone);
        $this->assertEquals(45, $this->engineerUser->engineer->fresh()->service_radius_miles);
    }

    public function test_engineer_can_change_password(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/engineer/change-password', [
                'current_password' => 'Password123!',
                'password' => 'NewStrongPassword2026!',
                'password_confirmation' => 'NewStrongPassword2026!',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Password updated successfully.',
            ]);

        $this->assertTrue(Hash::check('NewStrongPassword2026!', $this->engineerUser->fresh()->password));
    }
}
