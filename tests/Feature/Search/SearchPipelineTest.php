<?php

namespace Tests\Feature\Search;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\DuplicateCandidate;
use App\Models\ExternalSearchResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_discovers_candidates_and_generates_duplicate_cases(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        // Create 2 records with same name and same NIB / location signal (representing duplicate group)
        $biz1 = Business::create([
            'original_name' => 'TK AL-MISBAH MELATI',
            'sls_code' => '7207 - SE26mply3lDDFE',
            'nib' => '1234567890123',
            'original_status' => 'tidak_ditemukan',
        ]);

        $biz2 = Business::create([
            'original_name' => 'TK AL-MISBAH MELATI',
            'sls_code' => '7207 - SE26mptu04A94B',
            'nib' => '1234567890123',
            'original_status' => 'tidak_ditemukan',
        ]);

        // Run search via API
        $response = $this->actingAs($user)->postJson("/api/v1/businesses/{$biz1->id}/location/search", [
            'provider' => 'fake',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $biz1->refresh();
        $this->assertSame(LocationStatus::Found, $biz1->location_status);
        $this->assertNotNull($biz1->latitude);
        $this->assertNotNull($biz1->longitude);
        $this->assertNotNull($biz1->primary_candidate_id);

        // Run search on second record
        $this->actingAs($user)->postJson("/api/v1/businesses/{$biz2->id}/location/search", [
            'provider' => 'fake',
        ]);

        // Verify duplicate candidate case created between biz1 and biz2
        $dupCase = DuplicateCandidate::where(function ($q) use ($biz1, $biz2) {
            $q->where('source_business_id', min($biz1->id, $biz2->id))
                ->where('candidate_business_id', max($biz1->id, $biz2->id));
        })->first();

        $this->assertNotNull($dupCase);
        $this->assertGreaterThanOrEqual(60.0, $dupCase->total_score);
    }

    public function test_browser_ingest_uses_google_place_coordinates_instead_of_map_viewport(): void
    {
        $business = Business::create([
            'original_name' => 'Cuci Motor Komplit Depi',
            'location_status' => 'PENDING',
        ]);
        $token = $this->extensionToken();
        $queue = $this->withToken($token)->getJson('/api/v1/search-assistant/queue?worker_id=test-worker&limit=1&claim=1')
            ->assertOk()
            ->json('data.items.0');
        $googleMapsUrl = 'https://www.google.com/maps/place/Cuci+Motor+Komplit+Depi/@-0.8850717,119.87051,15z/data=!4m6!3m5!1s0x2d8bedcecaea5b39:0x91d3aa6139f72b70!8m2!3d-0.8901185!4d119.8642892!16s%2Fg%2F11h_82gzjr';

        $response = $this->withToken($token)->postJson('/api/v1/search-assistant/ingest', [
            'business_id' => $business->id,
            'worker_id' => 'test-worker',
            'attempt_id' => $queue['attempt_id'],
            'extension_version' => '2.0.0',
            'observation_state' => 'DIRECT_PLACE',
            'query' => 'Cuci Motor Komplit Depi',
            'results' => [[
                'title' => 'Cuci Motor Komplit Depi',
                'title_source' => 'google_maps_dom',
                'observation_state' => 'DIRECT_PLACE',
                'address' => 'Besusu Barat, Kota Palu',
                'latitude' => -0.8850717,
                'longitude' => 119.87051,
                'url' => $googleMapsUrl,
                'category' => 'Tempat Pencucian Mobil',
                'external_id' => 'gmaps_viewport_coordinate',
            ]],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.business.latitude', -0.8901185)
            ->assertJsonPath('data.business.longitude', 119.8642892)
            ->assertJsonPath('data.business.location_provenance.provider_label', 'Google Maps — Browser Assistant')
            ->assertJsonMissingPath('data.business.primary_candidate.raw_payload');
        $candidate = ExternalSearchResult::query()->sole();
        $this->assertSame(-0.8901185, $candidate->latitude);
        $this->assertSame(119.8642892, $candidate->longitude);
        $this->assertSame(-0.8901185, $candidate->raw_payload['latitude']);
        $this->assertSame(119.8642892, $candidate->raw_payload['longitude']);
        $this->assertSame(LocationStatus::Found, $business->fresh()->location_status);
        $this->assertSame(ValidationStatus::Draft, $business->fresh()->validation_status);
    }

    public function test_browser_ingest_rejects_observation_without_precise_coordinates_and_keeps_business_pending(): void
    {
        $business = Business::create([
            'original_name' => 'Nama Tanpa Koordinat',
            'location_status' => LocationStatus::Pending,
        ]);

        $token = $this->extensionToken();
        $queue = $this->withToken($token)->getJson('/api/v1/search-assistant/queue?worker_id=no-coord-worker&limit=1&claim=1')
            ->assertOk()
            ->json('data.items.0');
        $response = $this->withToken($token)->postJson('/api/v1/search-assistant/ingest', [
            'business_id' => $business->id,
            'worker_id' => 'no-coord-worker',
            'attempt_id' => $queue['attempt_id'],
            'extension_version' => '2.0.0',
            'observation_state' => 'DIRECT_PLACE',
            'query' => 'Nama Tanpa Koordinat Palu',
            'results' => [[
                'title' => 'Nama Tanpa Koordinat',
                'title_source' => 'google_maps_dom',
                'observation_state' => 'DIRECT_PLACE',
                'address' => 'Palu, Sulawesi Tengah',
                'latitude' => null,
                'longitude' => null,
                'url' => 'https://www.google.com/maps/search/Nama+Tanpa+Koordinat',
                'category' => null,
                'external_id' => 'search-result-without-coordinate',
            ]],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['results.0.latitude', 'results.0.longitude']);

        $business->refresh();
        $this->assertSame(LocationStatus::Pending, $business->location_status);
        $this->assertNull($business->primary_candidate_id);
        $this->assertNull($business->location_confidence);
    }

    private function extensionToken(): string
    {
        return User::factory()->operator()->create()
            ->createToken('extension_scraper:test-device', ['scraping.run'])
            ->plainTextToken;
    }
}
