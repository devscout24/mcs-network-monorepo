<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_check_returns_success(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'MCS Network API is running',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'app',
                'environment',
                'timestamp',
            ])
            ->assertJsonMissing(['security_warning']);
    }

    public function test_health_check_alternative_route(): void
    {
        $response = $this->getJson('/api/health-check');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_health_check_flags_security_warning_if_debug_is_enabled_in_production(): void
    {
        Config::set('app.env', 'production');
        Config::set('app.debug', true);

        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'security_warning' => 'CRITICAL: APP_DEBUG is enabled in production environment.',
            ]);
    }

    public function test_health_check_no_warning_in_production_when_debug_is_disabled(): void
    {
        Config::set('app.env', 'production');
        Config::set('app.debug', false);

        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJsonMissing(['security_warning']);
    }
}
