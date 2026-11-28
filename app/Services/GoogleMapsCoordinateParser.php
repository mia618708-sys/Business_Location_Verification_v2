<?php

namespace App\Services;

class GoogleMapsCoordinateParser
{
    /**
     * @return array{latitude: float, longitude: float}|null
     */
    public function parse(?string $url): ?array
    {
        if ($url === null || $url === '') {
            return null;
        }

        if (preg_match('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', urldecode($url), $matches) !== 1) {
            return null;
        }

        $latitude = (float) $matches[1];
        $longitude = (float) $matches[2];

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];
    }
}
