<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RateLimitingAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth:127.0.0.1');
    }

    protected function tearDown(): void
    {
        RateLimiter::clear('auth:127.0.0.1');
        parent::tearDown();
    }

    public function test_auth_route_throttles_after_six_attempts_returning_429(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            // 6 attempts should not trigger rate limit (they return 401 unauthenticated or 422 validation error)
            for ($i = 0; $i < 6; $i++) {
                $response = $this->postJson('/api/engineer/login', [
                    'email' => 'wrong@example.com',
                    'password' => 'wrong-pass',
                ]);

                $this->assertNotEquals(429, $response->status(), "Attempt " . ($i + 1) . " should not be throttled yet");
            }

            // 7th attempt must return HTTP 429 Too Many Requests
            $seventhResponse = $this->postJson('/api/engineer/login', [
                'email' => 'wrong@example.com',
                'password' => 'wrong-pass',
            ]);

            $seventhResponse->assertStatus(429);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
