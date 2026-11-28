<?php

namespace Tests\Unit\Services;

use App\Services\CoordinateEvidenceValidator;
use App\Services\GoogleMapsCoordinateParser;
use App\Services\SearchSourceRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CoordinateEvidenceValidatorTest extends TestCase
{
    private CoordinateEvidenceValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new CoordinateEvidenceValidator(
            new GoogleMapsCoordinateParser,
            new SearchSourceRegistry,
        );
    }

    public static function invalidCoordinates(): array
    {
        return [
            'missing latitude' => [null, 119.8642892, 'MISSING_COORDINATE_PAIR'],
            'missing longitude' => [-0.8901185, null, 'MISSING_COORDINATE_PAIR'],
            'zero sentinel' => [0.0, 0.0, 'DEFAULT_COORDINATE'],
            'latitude outside range' => [-91.0, 119.8642892, 'COORDINATE_OUT_OF_RANGE'],
            'longitude outside range' => [-0.8901185, 181.0, 'COORDINATE_OUT_OF_RANGE'],
        ];
    }

    #[DataProvider('invalidCoordinates')]
    public function test_rejects_incomplete_default_and_out_of_range_coordinates(
        ?float $latitude,
        ?float $longitude,
        string $reason,
    ): void {
        $result = $this->validator->validate(
            $latitude,
            $longitude,
            'osm_nominatim',
            'https://www.openstreetmap.org/node/123',
            'node-123',
        );

        $this->assertFalse($result['valid']);
        $this->assertNull($result['evidence_type']);
        $this->assertSame($reason, $result['reason']);
    }

    public function test_rejects_google_viewport_coordinates_without_place_evidence(): void
    {
        $result = $this->validator->validate(
            -0.8850717,
            119.87051,
            'browser_assistant',
            'https://www.google.com/maps/place/Usaha/@-0.8850717,119.87051,15z',
            'google-result-1',
        );

        $this->assertFalse($result['valid']);
        $this->assertSame('MISSING_PLACE_COORDINATE_EVIDENCE', $result['reason']);
    }

    public function test_accepts_google_place_coordinates_that_match_the_place_url(): void
    {
        $url = 'https://www.google.com/maps/place/Usaha/@-0.8850717,119.87051,15z/data=!3d-0.8901185!4d119.8642892';

        $result = $this->validator->validate(
            -0.8901185,
            119.8642892,
            'browser_assistant',
            $url,
            'google-result-1',
        );

        $this->assertTrue($result['valid']);
        $this->assertSame('google_place_url', $result['evidence_type']);
        $this->assertNull($result['reason']);
    }

    public function test_rejects_coordinates_that_do_not_match_the_google_place_url(): void
    {
        $url = 'https://www.google.com/maps/place/Usaha/data=!3d-0.8901185!4d119.8642892';

        $result = $this->validator->validate(
            -0.8850717,
            119.87051,
            'browser_assistant',
            $url,
            'google-result-1',
        );

        $this->assertFalse($result['valid']);
        $this->assertSame('PLACE_COORDINATE_MISMATCH', $result['reason']);
    }

    public function test_accepts_attributable_openstreetmap_and_manual_coordinates(): void
    {
        $openStreetMap = $this->validator->validate(
            -0.8901185,
            119.8642892,
            'osm_nominatim',
            null,
            'node-123',
        );
        $manual = $this->validator->validate(
            -0.8901185,
            119.8642892,
            'manual',
            null,
            null,
        );

        $this->assertTrue($openStreetMap['valid']);
        $this->assertSame('external_identifier', $openStreetMap['evidence_type']);
        $this->assertTrue($manual['valid']);
        $this->assertSame('manual_entry', $manual['evidence_type']);
    }
}
