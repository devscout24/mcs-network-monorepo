<?php

namespace Tests\Feature\Middleware;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class RequestCorrelationMiddlewareTest extends TestCase
{
    public function test_assigns_generated_request_id_if_header_absent(): void
    {
        $response = $this->get('/up');

        $response->assertStatus(200);
        $requestId = $response->headers->get('X-Request-ID');

        $this->assertNotNull($requestId);
        $this->assertTrue(Str::isUuid($requestId));
    }

    public function test_preserves_passed_request_id_header(): void
    {
        $customId = 'custom-correlation-id-9988';

        $response = $this->withHeader('X-Request-ID', $customId)
            ->get('/up');

        $response->assertStatus(200);
        $this->assertSame($customId, $response->headers->get('X-Request-ID'));
    }

    public function test_shares_request_id_in_log_context(): void
    {
        $customId = 'test-log-context-uuid-1234';

        $this->withHeader('X-Request-ID', $customId)
            ->get('/up');

        $shared = Log::sharedContext();
        $this->assertArrayHasKey('request_id', $shared);
        $this->assertSame($customId, $shared['request_id']);
    }
}
