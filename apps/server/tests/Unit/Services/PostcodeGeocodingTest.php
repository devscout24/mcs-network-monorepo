<?php

namespace Tests\Unit\Services;

use App\Services\AvailabilityService;
use PHPUnit\Framework\TestCase;

class PostcodeGeocodingTest extends TestCase
{
    protected AvailabilityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AvailabilityService();
    }

    public function test_resolves_known_outward_codes(): void
    {
        // Leeds
        $leeds = $this->service->geocodePostcode('LS1 1AA');
        $this->assertNotNull($leeds);
        $this->assertEquals(53.7997, $leeds['lat']);
        $this->assertEquals(-1.5491, $leeds['lng']);

        // Manchester
        $manc = $this->service->geocodePostcode('M1 1AE');
        $this->assertNotNull($manc);
        $this->assertEquals(53.4808, $manc['lat']);
        $this->assertEquals(-2.2426, $manc['lng']);

        // Birmingham
        $bham = $this->service->geocodePostcode('B1 1AA');
        $this->assertNotNull($bham);
        $this->assertEquals(52.4862, $bham['lat']);
        $this->assertEquals(-1.8904, $bham['lng']);

        // Sheffield
        $sheff = $this->service->geocodePostcode('S1 2AA');
        $this->assertNotNull($sheff);
        $this->assertEquals(53.3811, $sheff['lat']);
        $this->assertEquals(-1.4701, $sheff['lng']);

        // York
        $york = $this->service->geocodePostcode('YO1 1AA');
        $this->assertNotNull($york);
        $this->assertEquals(53.9599, $york['lat']);
        $this->assertEquals(-1.0873, $york['lng']);
    }

    public function test_case_and_whitespace_insensitivity(): void
    {
        // Lowercase with extra spaces
        $coords1 = $this->service->geocodePostcode('  ls1 4dy  ');
        $coords2 = $this->service->geocodePostcode('LS14DY');

        $this->assertSame($coords1, $coords2);
    }

    public function test_returns_null_for_unmapped_uk_postcodes(): void
    {
        $unknown = $this->service->geocodePostcode('ZZ99 9ZZ');

        $this->assertNull($unknown);
    }
}
