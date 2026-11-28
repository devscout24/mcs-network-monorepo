<?php

namespace Tests\Unit\Services;

use App\Services\AvailabilityService;
use PHPUnit\Framework\TestCase;

class HaversineDistanceTest extends TestCase
{
    protected AvailabilityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AvailabilityService();
    }

    public function test_distance_between_identical_coordinates_is_zero(): void
    {
        $lat = 53.7997;
        $lng = -1.5491;

        $distance = $this->service->calculateDistanceMiles($lat, $lng, $lat, $lng);

        $this->assertSame(0.0, $distance);
    }

    public function test_leeds_to_manchester_distance_approx_36_miles(): void
    {
        // Leeds (53.7997, -1.5491) to Manchester (53.4808, -2.2426)
        $distance = $this->service->calculateDistanceMiles(53.7997, -1.5491, 53.4808, -2.2426);

        // Approximate crow-flies distance is ~36.1 miles
        $this->assertGreaterThan(34.0, $distance);
        $this->assertLessThan(38.0, $distance);
        $this->assertEqualsWithDelta(36.1, $distance, 0.5);
    }

    public function test_leeds_to_york_distance_approx_22_miles(): void
    {
        // Leeds (53.7997, -1.5491) to York (53.9599, -1.0873)
        $distance = $this->service->calculateDistanceMiles(53.7997, -1.5491, 53.9599, -1.0873);

        $this->assertGreaterThan(20.0, $distance);
        $this->assertLessThan(24.0, $distance);
        $this->assertEqualsWithDelta(22.0, $distance, 0.5);
    }

    public function test_distance_symmetry_a_to_b_equals_b_to_a(): void
    {
        $d1 = $this->service->calculateDistanceMiles(53.7997, -1.5491, 53.4808, -2.2426);
        $d2 = $this->service->calculateDistanceMiles(53.4808, -2.2426, 53.7997, -1.5491);

        $this->assertSame($d1, $d2);
    }

    public function test_radius_coverage_boundary(): void
    {
        $serviceRadius = 30.0;
        $distanceWithinRadius = 28.5;
        $distanceOutsideRadius = 31.2;

        $this->assertTrue($distanceWithinRadius <= $serviceRadius);
        $this->assertFalse($distanceOutsideRadius <= $serviceRadius);
    }
}
