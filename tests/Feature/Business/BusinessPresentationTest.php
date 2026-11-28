<?php

namespace Tests\Feature\Business;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use App\Models\SearchKeyword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_and_detail_expose_the_same_confidence_and_safe_provenance(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create([
            'original_name' => 'Cuci Motor Komplit Depi',
            'location_status' => LocationStatus::Found,
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
            'location_source' => 'browser_assistant',
            'location_confidence' => 58,
            'metadata' => [
                'location_selection_method' => 'automatic',
                'coordinate_evidence_type' => 'google_place_url',
            ],
        ]);
        $keyword = SearchKeyword::create([
            'business_id' => $business->id,
            'keyword' => 'Cuci Motor Komplit Depi Palu',
            'keyword_type' => 'NAME_CITY',
            'priority' => 1,
            'is_active' => true,
        ]);
        $search = ExternalSearch::create([
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'keyword_id' => $keyword->id,
            'query' => 'Cuci Motor Komplit Depi Palu',
            'status' => 'COMPLETED',
            'result_count' => 1,
            'started_at' => '2026-08-29 08:00:00',
            'finished_at' => '2026-08-29 08:00:05',
        ]);
        $candidate = ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $business->id,
            'provider' => 'browser_assistant',
            'external_id' => 'google-place-depi',
            'title' => 'Cuci Motor Komplit Depi',
            'address' => 'Jl. Sriwijaya, Lrg. Bakso, Besusu Barat, Kota Palu',
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
            'url' => 'https://www.google.com/maps/place/Depi/data=!3d-0.8901185!4d119.8642892',
            'score' => 58,
            'name_score' => 35,
            'admin_area_score' => 10,
            'distance_score' => 8,
            'address_score' => 0,
            'category_score' => 5,
            'consensus_score' => 0,
            'reason_codes' => ['EXACT_NAME', 'SAME_CITY', 'CATEGORY_MATCH'],
            'scoring_version' => 'v1.0',
            'match_status' => 'NEEDS_REVIEW',
            'is_selected' => true,
            'raw_payload' => ['private_provider_field' => 'must-not-leak'],
        ]);
        $business->update(['primary_candidate_id' => $candidate->id]);

        $listResponse = $this->actingAs($user)->getJson('/api/v1/businesses?per_page=20');
        $detailResponse = $this->actingAs($user)->getJson("/api/v1/businesses/{$business->id}");

        $listResponse
            ->assertOk()
            ->assertJsonPath('data.0.location_confidence', 58)
            ->assertJsonPath('data.0.location_provenance.provider_key', 'browser_assistant')
            ->assertJsonPath('data.0.location_provenance.provider_label', 'Google Maps — Browser Assistant')
            ->assertJsonMissingPath('data.0.primary_candidate.raw_payload');

        $detailResponse
            ->assertOk()
            ->assertJsonPath('data.location_confidence', 58)
            ->assertJsonPath('data.location_provenance.query', 'Cuci Motor Komplit Depi Palu')
            ->assertJsonPath('data.location_provenance.keyword_type', 'NAME_CITY')
            ->assertJsonPath('data.location_provenance.coordinate_evidence_type', 'google_place_url')
            ->assertJsonPath('data.source_address', null)
            ->assertJsonPath('data.candidate_address.address', 'Jl. Sriwijaya, Lrg. Bakso, Besusu Barat, Kota Palu')
            ->assertJsonPath('data.candidate_address.provider_label', 'Google Maps — Browser Assistant')
            ->assertJsonPath('data.address_verification_prefill.address', 'Jl. Sriwijaya, Lrg. Bakso, Besusu Barat, Kota Palu')
            ->assertJsonPath('data.address_verification_prefill.street', 'Jl. Sriwijaya')
            ->assertJsonPath('data.address_verification_prefill.lane', 'Lrg. Bakso')
            ->assertJsonPath('data.verified_address', null)
            ->assertJsonPath('data.verified_address_provenance', null)
            ->assertJsonPath('data.confidence_explanation.total', 58)
            ->assertJsonPath('data.confidence_explanation.components.0.value', 35)
            ->assertJsonPath('data.confidence_explanation.components.0.maximum', 35)
            ->assertJsonPath('data.confidence_explanation.reasons.0.code', 'EXACT_NAME')
            ->assertJsonPath('data.candidates.0.provenance.external_id', 'google-place-depi')
            ->assertJsonMissingPath('data.primary_candidate.raw_payload')
            ->assertJsonMissingPath('data.candidates.0.raw_payload');
    }

    public function test_valid_detail_exposes_verified_address_snapshot_and_verifier_provenance(): void
    {
        $operator = User::factory()->create([
            'role' => 'operator',
            'name' => 'Petugas Verifikasi',
        ]);
        $business = Business::create([
            'original_name' => 'Usaha Alamat Terverifikasi',
            'validation_status' => ValidationStatus::Valid,
            'verified_address' => 'Jalan Kimaja, Gang Melati, Kota Palu',
            'verified_street' => 'Jalan Kimaja',
            'verified_lane' => 'Gang Melati',
            'verified_address_source' => 'manual',
            'verified_address_verified_at' => '2026-08-29 10:00:00',
            'verified_address_verified_by' => $operator->id,
        ]);

        $this->actingAs($operator)->getJson("/api/v1/businesses/{$business->id}")
            ->assertOk()
            ->assertJsonPath('data.verified_address', 'Jalan Kimaja, Gang Melati, Kota Palu')
            ->assertJsonPath('data.verified_street', 'Jalan Kimaja')
            ->assertJsonPath('data.verified_lane', 'Gang Melati')
            ->assertJsonPath('data.verified_address_provenance.source', 'manual')
            ->assertJsonPath('data.verified_address_provenance.verified_by.id', $operator->id)
            ->assertJsonPath('data.verified_address_provenance.verified_by.name', 'Petugas Verifikasi')
            ->assertJsonPath('data.address_verification_prefill.address', 'Jalan Kimaja, Gang Melati, Kota Palu');
    }

    public function test_null_confidence_remains_null_in_list_and_detail(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $business = Business::create(['original_name' => 'Belum Dinilai']);

        $listResponse = $this->actingAs($user)->getJson('/api/v1/businesses?per_page=20');
        $detailResponse = $this->actingAs($user)->getJson("/api/v1/businesses/{$business->id}");

        $listResponse
            ->assertOk()
            ->assertJsonPath('data.0.location_confidence', null)
            ->assertJsonPath('data.0.confidence_explanation', null);
        $detailResponse
            ->assertOk()
            ->assertJsonPath('data.location_confidence', null)
            ->assertJsonPath('data.confidence_explanation', null)
            ->assertJsonPath('data.location_provenance', null);
    }

    public function test_mapped_only_excludes_stale_coordinates_without_found_status(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        Business::create([
            'original_name' => 'Koordinat Stale',
            'location_status' => LocationStatus::NotFound,
            'latitude' => -0.89,
            'longitude' => 119.86,
        ]);
        Business::create([
            'original_name' => 'Lokasi Sah',
            'location_status' => LocationStatus::Found,
            'latitude' => -0.90,
            'longitude' => 119.87,
        ]);

        $this->actingAs($user)->getJson('/api/v1/businesses?mapped_only=true&all=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'Lokasi Sah');
    }

    public function test_for_map_supports_lightweight_payload_and_validation_status_filter(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        Business::create([
            'original_name' => 'Usaha Valid 1',
            'location_status' => LocationStatus::Found,
            'validation_status' => ValidationStatus::Valid,
            'latitude' => -0.891,
            'longitude' => 119.861,
        ]);

        Business::create([
            'original_name' => 'Usaha Draft 1',
            'location_status' => LocationStatus::Found,
            'validation_status' => ValidationStatus::Draft,
            'latitude' => -0.892,
            'longitude' => 119.862,
        ]);

        // 1. Filter VALID only (Default Map Explorer)
        $resValid = $this->actingAs($user)->getJson('/api/v1/businesses?for_map=true&validation_status=VALID');
        $resValid->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'Usaha Valid 1')
            ->assertJsonPath('data.0.validation_status', 'VALID');

        // 2. Filter ALL (Semua Titik Terpetakan)
        $resAll = $this->actingAs($user)->getJson('/api/v1/businesses?for_map=true');
        $resAll->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_no_coord_attempts_filter(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        Business::create([
            'original_name' => 'Usaha Zero Attempts',
            'scraping_no_coord_attempts' => 0,
        ]);
        Business::create([
            'original_name' => 'Usaha Attempt 1',
            'scraping_no_coord_attempts' => 1,
        ]);
        Business::create([
            'original_name' => 'Usaha Attempt 2',
            'scraping_no_coord_attempts' => 2,
        ]);
        Business::create([
            'original_name' => 'Usaha Attempt 3',
            'scraping_no_coord_attempts' => 3,
            'location_status' => LocationStatus::NotFound,
        ]);

        // Filter 1x Gagal
        $res1 = $this->actingAs($user)->getJson('/api/v1/businesses?no_coord_attempts=1');
        $res1->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'Usaha Attempt 1');

        // Filter 2x Gagal
        $res2 = $this->actingAs($user)->getJson('/api/v1/businesses?no_coord_attempts=2');
        $res2->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'Usaha Attempt 2');

        // Filter >=3x Gagal
        $res3 = $this->actingAs($user)->getJson('/api/v1/businesses?no_coord_attempts=gte3');
        $res3->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'Usaha Attempt 3');

        // Filter any failed (>0)
        $resAny = $this->actingAs($user)->getJson('/api/v1/businesses?no_coord_attempts=any_failed');
        $resAny->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_confidence_range_50_60_filter(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        Business::create([
            'original_name' => 'Usaha Akurasi 42%',
            'location_confidence' => 42,
        ]);
        Business::create([
            'original_name' => 'Usaha Akurasi 58%',
            'location_confidence' => 58,
        ]);
        Business::create([
            'original_name' => 'Usaha Akurasi 85%',
            'location_confidence' => 85,
        ]);

        $res = $this->actingAs($user)->getJson('/api/v1/businesses?confidence_range=50-60');
        $res->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'Usaha Akurasi 58%');

        $resUnder = $this->actingAs($user)->getJson('/api/v1/businesses?confidence_range=under50');
        $resUnder->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'Usaha Akurasi 42%');
    }
}
