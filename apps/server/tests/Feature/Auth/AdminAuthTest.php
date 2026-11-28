<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $response = $this->postJson('/api/auth/admin/login', [
            'email' => 'admin@mcsnetwork.co.uk',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Administrator login successful.',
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
                    ],
                ],
            ]);
    }

    public function test_engineer_cannot_login_via_admin_endpoint(): void
    {
        $response = $this->postJson('/api/auth/admin/login', [
            'email' => 'dave@mcsnetwork.co.uk',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Access restricted to Super Administrators only.',
            ]);
    }

    public function test_authenticated_admin_can_fetch_profile(): void
    {
        $user = User::where('email', 'admin@mcsnetwork.co.uk')->first();
        $token = $user->createToken('test-token', ['role:admin'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/admin/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => 'admin@mcsnetwork.co.uk',
                    'role' => 'super_admin',
                ],
            ]);
    }

    public function test_engineer_cannot_access_admin_endpoints(): void
    {
        $user = User::where('email', 'dave@mcsnetwork.co.uk')->first();
        $token = $user->createToken('test-token', ['role:engineer'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/admin/me');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Access denied. Super Administrator privileges required.',
            ]);
    }
}
