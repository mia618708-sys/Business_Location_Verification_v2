<?php

namespace Tests\Feature\Export;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Exports\BusinessesExport;
use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessesExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_maps_canonical_status_confidence_and_source_label_without_fallback(): void
    {
        $business = Business::create([
            'original_name' => 'Usaha Ekspor',
            'location_status' => LocationStatus::Found,
            'validation_status' => ValidationStatus::Draft,
            'location_source' => 'browser_assistant',
            'location_confidence' => 73,
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
        ]);

        $row = (new BusinessesExport)->map($business);

        $this->assertSame('browser_assistant', $row[10]);
        $this->assertSame('Google Maps — Browser Assistant', $row[11]);
        $this->assertSame(73.0, $row[12]);
        $this->assertSame('DRAFT', $row[14]);
    }
}
