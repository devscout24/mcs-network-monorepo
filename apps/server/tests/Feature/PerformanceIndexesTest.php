<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerformanceIndexesTest extends TestCase
{
    use RefreshDatabase;
    public function test_composite_performance_indexes_exist(): void
    {
        $this->assertTrue(
            Schema::hasIndex('earnings', 'earnings_engineer_status_idx'),
            'Index earnings_engineer_status_idx does not exist on earnings table.'
        );

        $this->assertTrue(
            Schema::hasIndex('service_jobs', 'service_jobs_engineer_status_idx'),
            'Index service_jobs_engineer_status_idx does not exist on service_jobs table.'
        );

        $this->assertTrue(
            Schema::hasIndex('bookings', 'bookings_status_created_at_idx'),
            'Index bookings_status_created_at_idx does not exist on bookings table.'
        );

        $this->assertTrue(
            Schema::hasIndex('payout_requests', 'payout_requests_engineer_status_idx'),
            'Index payout_requests_engineer_status_idx does not exist on payout_requests table.'
        );
    }
}
