<?php

namespace Tests\Feature\Actions\Search;

use App\Actions\Search\RepairScrapedCoordinatesAction;
use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepairScrapedCoordinatesActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_repairs_candidate_and_primary_business_from_google_place_coordinates(): void
    {
        [$business, $candidate] = $this->createMismatchedScraperResult();

        $result = app(RepairScrapedCoordinatesAction::class)->handle();

        $this->assertSame(1, $result['repaired_candidates']);
        $this->assertSame(1, $result['updated_businesses']);
        $this->assertSame(-0.8901185, $candidate->fresh()->latitude);
        $this->assertSame(119.8642892, $candidate->fresh()->longitude);
        $this->assertSame(-0.8901185, $candidate->fresh()->raw_payload['latitude']);
        $this->assertSame(119.8642892, $candidate->fresh()->raw_payload['longitude']);
        $this->assertSame(-0.8901185, $business->fresh()->latitude);
        $this->assertSame(119.8642892, $business->fresh()->longitude);
    }

    public function test_dry_run_reports_mismatch_without_changing_coordinates(): void
    {
        [$business, $candidate] = $this->createMismatchedScraperResult();

        $result = app(RepairScrapedCoordinatesAction::class)->handle(dryRun: true);

        $this->assertSame(1, $result['repaired_candidates']);
        $this->assertSame(1, $result['updated_businesses']);
        $this->assertSame(-0.8850717, $candidate->fresh()->latitude);
        $this->assertSame(119.87051, $candidate->fresh()->longitude);
        $this->assertSame(-0.8850717, $business->fresh()->latitude);
        $this->assertSame(119.87051, $business->fresh()->longitude);
    }

    public function test_repairs_candidate_coordinates_when_business_is_soft_deleted(): void
    {
        [$business, $candidate] = $this->createMismatchedScraperResult();
        $business->delete();

        $result = app(RepairScrapedCoordinatesAction::class)->handle();

        $this->assertSame(1, $result['repaired_candidates']);
        $this->assertSame(0, $result['updated_businesses']);
        $this->assertSame(-0.8901185, $candidate->fresh()->latitude);
        $this->assertSame(119.8642892, $candidate->fresh()->longitude);
    }

    /**
     * @return array{Business, ExternalSearchResult}
     */
    private function createMismatchedScraperResult(): array
    {
        $business = Business::create([
            'original_name' => 'Cuci Motor Komplit Depi',
            'latitude' => -0.8850717,
            'longitude' => 119.87051,
            'location_status' => 'FOUND',
            'location_source' => 'browser_assistant',
        ]);
        $search = ExternalSearch::create([
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'query' => 'Cuci Motor Komplit Depi',
            'status' => 'COMPLETED',
            'result_count' => 1,
        ]);
        $url = 'https://www.google.com/maps/place/Cuci+Motor+Komplit+Depi/@-0.8850717,119.87051,15z/data=!4m6!3m5!1s0x2d8bedcecaea5b39:0x91d3aa6139f72b70!8m2!3d-0.8901185!4d119.8642892!16s%2Fg%2F11h_82gzjr';
        $candidate = ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'external_id' => 'gmaps_viewport_coordinate',
            'title' => 'Cuci Motor Komplit Depi',
            'address' => 'Besusu Barat, Kota Palu',
            'latitude' => -0.8850717,
            'longitude' => 119.87051,
            'url' => $url,
            'category' => 'Tempat Pencucian Mobil',
            'score' => 80,
            'is_selected' => true,
            'raw_payload' => [
                'title' => 'Cuci Motor Komplit Depi',
                'latitude' => -0.8850717,
                'longitude' => 119.87051,
                'url' => $url,
            ],
        ]);
        $business->update(['primary_candidate_id' => $candidate->id]);

        return [$business, $candidate];
    }
}
