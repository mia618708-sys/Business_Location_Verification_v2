<?php

namespace Tests\Feature\Dashboard;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\DuplicateCandidate;
use App\Models\Sls;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_zero_pipeline_and_district_progress_when_no_businesses_exist(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        Cache::forget('dashboard_summary_metrics');

        Sls::create([
            'code' => '7271010001',
            'district_code' => '7271010',
            'district_name' => 'PALU BARAT',
        ]);
        Sls::create([
            'code' => '7271020001',
            'district_code' => '7271020',
            'district_name' => 'PALU SELATAN',
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/dashboard/summary');

        $response
            ->assertOk()
            ->assertJsonPath('data.total_businesses', 0)
            ->assertJsonPath('data.pipeline.ingestion_percent', 0)
            ->assertJsonPath('data.pipeline.scraping_percent', 0)
            ->assertJsonPath('data.pipeline.deduplication_percent', 0)
            ->assertJsonPath('data.pipeline.verification_percent', 0)
            ->assertJsonCount(2, 'data.district_progress')
            ->assertJsonPath('data.district_progress.0.district_name', 'PALU BARAT')
            ->assertJsonPath('data.district_progress.0.total_businesses', 0)
            ->assertJsonPath('data.district_progress.0.verified_count', 0)
            ->assertJsonPath('data.district_progress.0.progress_percent', 0)
            ->assertJsonPath('data.district_progress.1.district_name', 'PALU SELATAN')
            ->assertJsonPath('data.district_progress.1.progress_percent', 0);
    }

    public function test_calculates_pipeline_and_district_progress_from_business_statuses(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        Cache::forget('dashboard_summary_metrics');

        $paluBarat = Sls::create([
            'code' => '7271010001',
            'district_code' => '7271010',
            'district_name' => 'PALU BARAT',
        ]);
        $paluSelatan = Sls::create([
            'code' => '7271020001',
            'district_code' => '7271020',
            'district_name' => 'PALU SELATAN',
        ]);

        $baratVerified = Business::create([
            'original_name' => 'Usaha Barat Terverifikasi',
            'sls_id' => $paluBarat->id,
            'location_status' => LocationStatus::Found,
            'validation_status' => ValidationStatus::Valid,
        ]);
        $baratPending = Business::create([
            'original_name' => 'Usaha Barat Menunggu',
            'sls_id' => $paluBarat->id,
            'location_status' => LocationStatus::Pending,
            'validation_status' => ValidationStatus::Draft,
        ]);
        $selatanVerified = Business::create([
            'original_name' => 'Usaha Selatan Terverifikasi',
            'sls_id' => $paluSelatan->id,
            'location_status' => LocationStatus::NotFound,
            'validation_status' => ValidationStatus::Valid,
        ]);
        $selatanPending = Business::create([
            'original_name' => 'Usaha Selatan Menunggu',
            'sls_id' => $paluSelatan->id,
            'location_status' => LocationStatus::Found,
            'validation_status' => ValidationStatus::Draft,
        ]);

        DuplicateCandidate::create([
            'source_business_id' => $baratVerified->id,
            'candidate_business_id' => $baratPending->id,
            'status' => 'PENDING',
        ]);
        DuplicateCandidate::create([
            'source_business_id' => $selatanVerified->id,
            'candidate_business_id' => $selatanPending->id,
            'status' => 'NOT_DUPLICATE',
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/dashboard/summary');

        $response
            ->assertOk()
            ->assertJsonPath('data.total_businesses', 4)
            ->assertJsonPath('data.pipeline.ingestion_percent', 100)
            ->assertJsonPath('data.pipeline.scraping_percent', 75)
            ->assertJsonPath('data.pipeline.deduplication_percent', 50)
            ->assertJsonPath('data.pipeline.verification_percent', 50)
            ->assertJsonPath('data.district_progress.0.district_name', 'PALU BARAT')
            ->assertJsonPath('data.district_progress.0.total_businesses', 2)
            ->assertJsonPath('data.district_progress.0.verified_count', 1)
            ->assertJsonPath('data.district_progress.0.progress_percent', 50)
            ->assertJsonPath('data.district_progress.1.district_name', 'PALU SELATAN')
            ->assertJsonPath('data.district_progress.1.total_businesses', 2)
            ->assertJsonPath('data.district_progress.1.verified_count', 1)
            ->assertJsonPath('data.district_progress.1.progress_percent', 50);
    }

    public function test_refreshes_summary_immediately_after_business_data_changes(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        Cache::forget('dashboard_summary_metrics');

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard/summary')
            ->assertJsonPath('data.total_businesses', 0);

        Business::create([
            'original_name' => 'Usaha Baru',
            'location_status' => LocationStatus::Pending,
            'validation_status' => ValidationStatus::Draft,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard/summary')
            ->assertJsonPath('data.total_businesses', 1)
            ->assertJsonPath('data.pipeline.ingestion_percent', 100);
    }
}
