<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4VerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_covered_postcode_returns_success_and_slots(): void
    {
        $response = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'LS1 1AA',
        ]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('data.covered'));
        $this->assertNotEmpty($response->json('data.dates'));
    }

    public function test_remote_highland_postcode_returns_not_covered_with_clear_message(): void
    {
        $response = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'IV27 4AA',
        ]);

        $response->assertStatus(404);
        $this->assertStringContainsString('IV27 4AA', $response->json('message'));
    }

    public function test_kw_highland_postcode_returns_not_covered(): void
    {
        $response = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'KW1 4YT',
        ]);

        $response->assertStatus(404);
        $this->assertStringContainsString('KW1 4YT', $response->json('message'));
    }
}
