<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use App\Services\LocationCandidateSelector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationCandidateSelectorTest extends TestCase
{
    use RefreshDatabase;

    public function test_keeps_low_scoring_coordinate_candidate_for_review_without_selecting_it(): void
    {
        $business = Business::create(['original_name' => 'Cuci Motor Komplit Depi']);
        $search = $this->createSearch($business);
        $lowerScore = $this->createBrowserCandidate(
            $search,
            $business,
            'Kandidat Nilai Rendah',
            -0.8900000,
            119.8640000,
            45,
        );
        $higherScore = $this->createBrowserCandidate(
            $search,
            $business,
            'Kandidat Nilai Tinggi',
            -0.8901185,
            119.8642892,
            58,
        );

        $selected = app(LocationCandidateSelector::class)->applyBestCandidate($business);

        $this->assertNull($selected);
        $business->refresh();
        $this->assertSame(LocationStatus::Pending, $business->location_status);
        $this->assertSame(ValidationStatus::Draft, $business->validation_status);
        $this->assertSame('NEEDS_REVIEW', $business->processing_status);
        $this->assertNull($business->primary_candidate_id);
        $this->assertNull($business->latitude);
        $this->assertNull($business->longitude);
        $this->assertNull($business->location_confidence);
        $this->assertFalse($lowerScore->fresh()->is_selected);
        $this->assertFalse($higherScore->fresh()->is_selected);
    }

    public function test_selects_a_high_confidence_candidate_with_valid_coordinate_and_identity_evidence(): void
    {
        $business = Business::create(['original_name' => 'Cuci Motor Komplit Depi']);
        $search = $this->createSearch($business);
        $candidate = $this->createBrowserCandidate(
            $search,
            $business,
            'Cuci Motor Komplit Depi',
            -0.8901185,
            119.8642892,
            86,
        );
        $candidate->update([
            'name_score' => 55,
            'match_status' => 'HIGH_CONFIDENCE',
            'reason_codes' => ['EXACT_NAME'],
        ]);

        $selected = app(LocationCandidateSelector::class)->applyBestCandidate($business);

        $this->assertSame($candidate->id, $selected?->id);
        $business->refresh();
        $this->assertSame(LocationStatus::Found, $business->location_status);
        $this->assertSame(ValidationStatus::Draft, $business->validation_status);
        $this->assertSame($candidate->id, $business->primary_candidate_id);
        $this->assertSame(86.0, $business->location_confidence);
    }

    public function test_automatic_selection_does_not_overwrite_an_ambiguous_field_decision(): void
    {
        $business = Business::create([
            'original_name' => 'Usaha Ambigu',
            'validation_status' => ValidationStatus::Ambiguous,
            'location_status' => LocationStatus::Found,
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
            'location_source' => 'browser_assistant',
        ]);

        $selected = app(LocationCandidateSelector::class)->applyBestCandidate($business);

        $this->assertNull($selected);
        $business->refresh();
        $this->assertSame(ValidationStatus::Ambiguous, $business->validation_status);
        $this->assertSame(-0.8901185, $business->latitude);
        $this->assertSame(119.8642892, $business->longitude);
    }

    public function test_returns_automatic_draft_to_pending_and_clears_stale_location_when_no_candidate_has_valid_evidence(): void
    {
        $business = Business::create([
            'original_name' => 'Nama Tanpa Titik Valid',
            'location_status' => LocationStatus::Found,
            'validation_status' => ValidationStatus::Draft,
            'latitude' => -0.8917,
            'longitude' => 119.8707,
            'maps_url' => 'https://maps.example/stale',
            'location_source' => 'browser_assistant',
            'location_confidence' => 80,
        ]);
        $search = $this->createSearch($business);
        $candidate = ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'external_id' => 'viewport-only',
            'title' => 'Nama Tanpa Titik Valid',
            'latitude' => null,
            'longitude' => null,
            'url' => 'https://www.google.com/maps/place/Nama/@-0.8917,119.8707,15z',
            'score' => 80,
            'is_selected' => true,
        ]);
        $business->update(['primary_candidate_id' => $candidate->id]);

        $selected = app(LocationCandidateSelector::class)->applyBestCandidate($business);

        $this->assertNull($selected);
        $business->refresh();
        $this->assertSame(LocationStatus::Pending, $business->location_status);
        $this->assertSame(ValidationStatus::Draft, $business->validation_status);
        $this->assertSame('SEARCH_PENDING', $business->processing_status);
        $this->assertNull($business->latitude);
        $this->assertNull($business->longitude);
        $this->assertNull($business->maps_url);
        $this->assertNull($business->location_source);
        $this->assertNull($business->location_confidence);
        $this->assertNull($business->primary_candidate_id);
        $this->assertFalse($candidate->fresh()->is_selected);
    }

    private function createSearch(Business $business): ExternalSearch
    {
        return ExternalSearch::create([
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'query' => $business->original_name,
            'status' => 'COMPLETED',
            'result_count' => 2,
        ]);
    }

    private function createBrowserCandidate(
        ExternalSearch $search,
        Business $business,
        string $title,
        float $latitude,
        float $longitude,
        float $score,
    ): ExternalSearchResult {
        return ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'external_id' => md5($title),
            'title' => $title,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'url' => "https://www.google.com/maps/place/{$title}/data=!3d{$latitude}!4d{$longitude}",
            'score' => $score,
        ]);
    }
}
