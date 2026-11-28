<?php

namespace Tests\Unit\Services;

use App\Services\GeoHelper;
use PHPUnit\Framework\TestCase;

class GeoHelperTest extends TestCase
{
    public function test_haversine_calculates_distance_accurately(): void
    {
        // Palu coordinate points ~500m apart
        $lat1 = -0.8917;
        $lng1 = 119.8707;
        $lat2 = -0.8950;
        $lng2 = 119.8730;

        $distance = GeoHelper::distanceMeters($lat1, $lng1, $lat2, $lng2);

        $this->assertGreaterThan(350, $distance);
        $this->assertLessThan(600, $distance);
    }

    public function test_classifies_distance_correctly(): void
    {
        $this->assertEquals('VERY_NEAR', GeoHelper::classifyDistance(30.0));
        $this->assertEquals('NEAR', GeoHelper::classifyDistance(120.0));
        $this->assertEquals('MODERATE', GeoHelper::classifyDistance(800.0));
        $this->assertEquals('FAR', GeoHelper::classifyDistance(3000.0));
        $this->assertEquals('VERY_FAR', GeoHelper::classifyDistance(15000.0));
    }
}
