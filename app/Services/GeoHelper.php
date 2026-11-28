<?php

namespace App\Services;

class GeoHelper
{
    /**
     * Calculate great-circle distance between two points in meters (Haversine formula).
     */
    public static function distanceMeters(
        float $lat1, float $lng1,
        float $lat2, float $lng2
    ): float {
        $earthRadius = 6371000; // in meters

        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lngDelta / 2) * sin($lngDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }

    /**
     * Classify distance in meters into descriptive proximity categories.
     */
    public static function classifyDistance(float $meters): string
    {
        if ($meters <= 50) {
            return 'VERY_NEAR';
        }
        if ($meters <= 250) {
            return 'NEAR';
        }
        if ($meters <= 1000) {
            return 'MODERATE';
        }
        if ($meters <= 5000) {
            return 'FAR';
        }

        return 'VERY_FAR';
    }
}
