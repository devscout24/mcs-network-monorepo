<?php

namespace Tests\Feature\Auth;

use App\Mail\EngineerPasswordResetMail;
use App\Models\Engineer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EngineerAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_engineer_can_login_with_valid_credentials(): void
    {
        $response = $this->postJson('/api/auth/engineer/login', [
            'email' => 'dave@mcsnetwork.co.uk',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login successful.',
            ])
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role',
                        'engineer',
                    ],
                ],
            ]);
    }

    public function test_engineer_can_login_via_direct_engineer_endpoint(): void
    {
        $response = $this->postJson('/api/engineer/login', [
            'email' => 'dave@mcsnetwork.co.uk',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login successful.',
            ]);
    }

    public function test_engineer_cannot_login_with_invalid_password(): void
    {
        $response = $this->postJson('/api/auth/engineer/login', [
            'email' => 'dave@mcsnetwork.co.uk',
            'password' => 'WrongPassword999!',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid email or password credentials.',
            ]);
    }

    public function test_admin_cannot_login_via_engineer_endpoint(): void
    {
        $response = $this->postJson('/api/auth/engineer/login', [
            'email' => 'admin@mcsnetwork.co.uk',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized. This portal is for certified engineers only.',
            ]);
    }

    public function test_authenticated_engineer_can_fetch_profile(): void
    {
        $user = User::where('email', 'dave@mcsnetwork.co.uk')->first();
        $token = $user->createToken('test-token', ['role:engineer'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/engineer/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => 'dave@mcsnetwork.co.uk',
                    'name' => 'Dave Miller',
                    'role' => 'engineer',
                ],
            ]);
    }

    public function test_authenticated_engineer_can_fetch_me_via_engineer_prefix(): void
    {
        $user = User::where('email', 'dave@mcsnetwork.co.uk')->first();
        $token = $user->createToken('test-token', ['role:engineer'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/engineer/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => 'dave@mcsnetwork.co.uk',
                ],
            ]);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/auth/engineer/me');

        $response->assertStatus(401);
    }

    public function test_engineer_can_set_password_with_valid_onboarding_token(): void
    {
        $token = Str::random(40);
        $user = User::create([
            'name' => 'New Onboarding Engineer',
            'email' => 'new-engineer@mcsnetwork.co.uk',
            'password' => bcrypt('temporary_secret'),
            'role' => 'engineer',
            'is_active' => false,
            'onboarding_token' => $token,
            'onboarding_token_expires_at' => now()->addDays(7),
        ]);

        $response = $this->postJson('/api/engineer/set-password', [
            'token' => $token,
            'password' => 'NewSecretPassword123!',
            'password_confirmation' => 'NewSecretPassword123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Password created successfully. Welcome to MCS Network!',
            ])
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'user',
                ],
            ]);

        $user->refresh();
        $this->assertNull($user->onboarding_token);
        $this->assertTrue($user->is_active);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewSecretPassword123!', $user->password));
    }

    public function test_set_password_fails_with_invalid_onboarding_token(): void
    {
        $response = $this->postJson('/api/engineer/set-password', [
            'token' => 'completely_invalid_token',
            'password' => 'NewSecretPassword123!',
            'password_confirmation' => 'NewSecretPassword123!',
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid or expired onboarding invitation link.',
            ]);
    }

    public function test_engineer_can_logout(): void
    {
        $user = User::where('email', 'dave@mcsnetwork.co.uk')->first();
        $token = $user->createToken('test-token', ['role:engineer'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/engineer/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logged out successfully.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_engineer_can_request_password_reset_and_receives_queued_mail(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/engineer/forgot-password', [
            'email' => 'dave@mcsnetwork.co.uk',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Password reset instructions dispatched.',
            ]);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'dave@mcsnetwork.co.uk',
        ]);

        Mail::assertQueued(EngineerPasswordResetMail::class, function ($mail) {
            return $mail->hasTo('dave@mcsnetwork.co.uk')
                && str_contains($mail->resetUrl, '/reset-password')
                && str_contains($mail->resetUrl, 'token=');
        });
    }

    public function test_forgot_password_for_non_existent_email_returns_success_without_sending_email(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/engineer/forgot-password', [
            'email' => 'nonexistent@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        Mail::assertNothingQueued();
    }

    public function test_engineer_cannot_reset_password_with_invalid_token(): void
    {
        $response = $this->postJson('/api/engineer/reset-password', [
            'email' => 'dave@mcsnetwork.co.uk',
            'token' => 'invalid-token-12345',
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid or expired password reset token.',
            ]);
    }

    public function test_engineer_can_reset_password_with_valid_token(): void
    {
        $token = Str::random(60);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => 'dave@mcsnetwork.co.uk'],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $response = $this->postJson('/api/engineer/reset-password', [
            'email' => 'dave@mcsnetwork.co.uk',
            'token' => $token,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Password reset successful. You may now log in with your new password.',
            ]);

        $user = User::where('email', 'dave@mcsnetwork.co.uk')->first();
        $this->assertTrue(Hash::check('NewSecurePassword123!', $user->password));

        // Token record should be deleted
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'dave@mcsnetwork.co.uk',
        ]);
    }
}
