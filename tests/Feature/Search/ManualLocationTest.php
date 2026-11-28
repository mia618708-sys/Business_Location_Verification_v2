<?php

namespace Tests\Feature\Search;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_422_when_manual_coordinate_pair_is_incomplete(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create(['original_name' => 'Usaha Manual']);

        $response = $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/location/manual", [
            'latitude' => -0.8901185,
        ]);

        $response->assertUnprocessable();

        $this->assertSame(LocationStatus::Pending, $business->fresh()->location_status);
    }

    public function test_manual_google_place_url_uses_place_coordinates_and_remains_draft(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create(['original_name' => 'Usaha Manual']);
        $googleMapsUrl = 'https://www.google.com/maps/place/Usaha/@-0.8850717,119.87051,15z/data=!3d-0.8901185!4d119.8642892';

        $response = $this->actingAs($user)->postJson("/api/v1/businesses/{$business->id}/location/manual", [
            'maps_url' => $googleMapsUrl,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.latitude', -0.8901185)
            ->assertJsonPath('data.longitude', 119.8642892)
            ->assertJsonPath('data.location_status', 'FOUND')
            ->assertJsonPath('data.validation_status', 'DRAFT');

        $business->refresh();
        $this->assertSame(LocationStatus::Found, $business->location_status);
        $this->assertSame(ValidationStatus::Draft, $business->validation_status);
        $this->assertSame('manual', $business->location_source);
    }

    public function test_returns_422_when_confirmed_candidate_has_no_coordinate_evidence(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create(['original_name' => 'Usaha Kandidat Kosong']);
        $search = ExternalSearch::create([
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'query' => 'Usaha Kandidat Kosong',
            'status' => 'COMPLETED',
            'result_count' => 1,
        ]);
        $candidate = ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'external_id' => 'empty-coordinate',
            'title' => 'Usaha Kandidat Kosong',
            'url' => 'https://www.google.com/maps/search/Usaha+Kandidat+Kosong',
            'score' => 80,
        ]);

        $response = $this->actingAs($user)->postJson(
            "/api/v1/businesses/{$business->id}/candidates/{$candidate->id}/confirm"
        );

        $response
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertSame(LocationStatus::Pending, $business->fresh()->location_status);
    }

    public function test_returns_422_when_manual_business_creation_has_an_incomplete_coordinate_pair(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        $response = $this->actingAs($user)->postJson('/api/v1/businesses', [
            'original_name' => 'Usaha Baru Parsial',
            'latitude' => -0.8901185,
        ]);

        $response->assertUnprocessable();
        $this->assertDatabaseMissing('businesses', ['original_name' => 'Usaha Baru Parsial']);
    }

    public function test_manual_business_creation_with_coordinates_records_manual_provenance_and_draft_status(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        $response = $this->actingAs($user)->postJson('/api/v1/businesses', [
            'original_name' => 'Usaha Baru Bertitik',
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.location_status', 'FOUND')
            ->assertJsonPath('data.validation_status', 'DRAFT')
            ->assertJsonPath('data.location_source', 'manual');
    }

    public function test_manual_business_update_rejects_an_incomplete_coordinate_pair(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create(['original_name' => 'Usaha Update Parsial']);

        $this->actingAs($user)->putJson("/api/v1/businesses/{$business->id}", [
            'latitude' => -0.8901185,
        ])->assertUnprocessable();

        $business->refresh();
        $this->assertNull($business->latitude);
        $this->assertSame(LocationStatus::Pending, $business->location_status);
    }

    public function test_manual_business_update_with_coordinates_uses_selector_and_resets_verification_to_draft(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create([
            'original_name' => 'Usaha Update Bertitik',
            'validation_status' => ValidationStatus::Valid,
        ]);

        $this->actingAs($user)->putJson("/api/v1/businesses/{$business->id}", [
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
        ])
            ->assertOk()
            ->assertJsonPath('data.location_status', 'FOUND')
            ->assertJsonPath('data.validation_status', 'DRAFT')
            ->assertJsonPath('data.location_source', 'manual');
    }

    public function test_confirmed_candidate_response_exposes_provenance_without_raw_payload(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create(['original_name' => 'Usaha Kandidat Valid']);
        $search = ExternalSearch::create([
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'query' => 'Usaha Kandidat Valid Palu',
            'status' => 'COMPLETED',
            'result_count' => 1,
        ]);
        $candidate = ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'external_id' => 'valid-place',
            'title' => 'Usaha Kandidat Valid',
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
            'url' => 'https://www.google.com/maps/place/Valid/data=!3d-0.8901185!4d119.8642892',
            'score' => 70,
            'raw_payload' => ['private_provider_field' => 'must-not-leak'],
        ]);

        $response = $this->actingAs($user)->postJson(
            "/api/v1/businesses/{$business->id}/candidates/{$candidate->id}/confirm"
        );

        $response
            ->assertOk()
            ->assertJsonPath('data.location_confidence', 70)
            ->assertJsonPath('data.location_provenance.provider_key', 'browser_assistant')
            ->assertJsonMissingPath('data.primary_candidate.raw_payload');
    }
}
