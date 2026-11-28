<?php

namespace App\Services;

class CoordinateEvidenceValidator
{
    public function __construct(
        private GoogleMapsCoordinateParser $googleMapsCoordinateParser,
        private SearchSourceRegistry $sourceRegistry,
    ) {}

    /**
     * @return array{valid: bool, evidence_type: ?string, reason: ?string}
     */
    public function validate(
        ?float $latitude,
        ?float $longitude,
        string $provider,
        ?string $url,
        ?string $externalId,
    ): array {
        if ($latitude === null || $longitude === null) {
            return $this->invalid('MISSING_COORDINATE_PAIR');
        }

        if (! is_finite($latitude) || ! is_finite($longitude)
            || $latitude < -90 || $latitude > 90
            || $longitude < -180 || $longitude > 180) {
            return $this->invalid('COORDINATE_OUT_OF_RANGE');
        }

        if ($latitude === 0.0 && $longitude === 0.0) {
            return $this->invalid('DEFAULT_COORDINATE');
        }

        $source = $this->sourceRegistry->describe($provider);
        if ($source['access_mode'] === 'unknown') {
            return $this->invalid('UNREGISTERED_PROVIDER');
        }

        if ($provider === 'browser_assistant') {
            $placeCoordinates = $this->googleMapsCoordinateParser->parse($url);
            if ($placeCoordinates === null) {
                return $this->invalid('MISSING_PLACE_COORDINATE_EVIDENCE');
            }

            if (! $this->coordinatesMatch($latitude, $longitude, $placeCoordinates)) {
                return $this->invalid('PLACE_COORDINATE_MISMATCH');
            }

            return $this->valid('google_place_url');
        }

        if ($provider === 'manual') {
            return $this->valid('manual_entry');
        }

        if ($externalId !== null && trim($externalId) !== '') {
            return $this->valid('external_identifier');
        }

        if ($url !== null && trim($url) !== '') {
            return $this->valid('source_url');
        }

        return $this->invalid('UNATTRIBUTED_COORDINATE');
    }

    /**
     * @param  array{latitude: float, longitude: float}  $coordinates
     */
    private function coordinatesMatch(float $latitude, float $longitude, array $coordinates): bool
    {
        return abs($latitude - $coordinates['latitude']) < 0.0000001
            && abs($longitude - $coordinates['longitude']) < 0.0000001;
    }

    /**
     * @return array{valid: true, evidence_type: string, reason: null}
     */
    private function valid(string $evidenceType): array
    {
        return [
            'valid' => true,
            'evidence_type' => $evidenceType,
            'reason' => null,
        ];
    }

    /**
     * @return array{valid: false, evidence_type: null, reason: string}
     */
    private function invalid(string $reason): array
    {
        return [
            'valid' => false,
            'evidence_type' => null,
            'reason' => $reason,
        ];
    }
}
