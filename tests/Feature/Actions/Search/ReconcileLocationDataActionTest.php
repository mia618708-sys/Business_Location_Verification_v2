<?php

namespace Tests\Feature\Actions\Search;

use App\Actions\Search\ReconcileLocationDataAction;
use App\Enums\LocationStatus;
use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReconcileLocationDataActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_reports_changes_without_mutating_data(): void
    {
        [$legacyBusiness, $invalidBusiness, $confidenceBusiness] = $this->createInconsistentBusinesses();

        $result = app(ReconcileLocationDataAction::class)->handle(dryRun: true);

        $this->assertSame(1, $result['status_mapped']);
        $this->assertSame(1, $result['invalid_locations_cleared']);
        $this->assertSame(1, $result['confidence_synced']);
        $this->assertSame('VALIDATED', DB::table('businesses')->where('id', $legacyBusiness->id)->value('validation_status'));
        $this->assertSame('FOUND', DB::table('businesses')->where('id', $invalidBusiness->id)->value('location_status'));
        $this->assertSame(80.0, (float) DB::table('businesses')->where('id', $confidenceBusiness->id)->value('location_confidence'));
        $this->assertDatabaseCount('data_quality_issues', 0);
    }

    public function test_apply_reconciles_inconsistent_data_and_is_idempotent(): void
    {
        [$legacyBusiness, $invalidBusiness, $confidenceBusiness] = $this->createInconsistentBusinesses();

        $firstResult = app(ReconcileLocationDataAction::class)->handle(dryRun: false);

        $this->assertSame(1, $firstResult['status_mapped']);
        $this->assertSame(1, $firstResult['invalid_locations_cleared']);
        $this->assertSame(1, $firstResult['confidence_synced']);
        $this->assertSame('VALID', DB::table('businesses')->where('id', $legacyBusiness->id)->value('validation_status'));
        $this->assertSame('PENDING', DB::table('businesses')->where('id', $invalidBusiness->id)->value('location_status'));
        $this->assertNull(DB::table('businesses')->where('id', $invalidBusiness->id)->value('latitude'));
        $this->assertNull(DB::table('businesses')->where('id', $invalidBusiness->id)->value('longitude'));
        $this->assertSame(86.0, (float) DB::table('businesses')->where('id', $confidenceBusiness->id)->value('location_confidence'));
        $this->assertDatabaseHas('data_quality_issues', [
            'business_id' => $invalidBusiness->id,
            'issue_type' => 'SUSPICIOUS_COORDINATE',
            'status' => 'OPEN',
        ]);

        $secondResult = app(ReconcileLocationDataAction::class)->handle(dryRun: false);

        $this->assertSame(0, $secondResult['status_mapped']);
        $this->assertSame(0, $secondResult['invalid_locations_cleared']);
        $this->assertSame(0, $secondResult['confidence_synced']);
        $this->assertSame(0, $secondResult['suspicious_coordinates_flagged']);
        $this->assertDatabaseCount('data_quality_issues', 1);
    }

    public function test_command_defaults_to_dry_run(): void
    {
        [$legacyBusiness] = $this->createInconsistentBusinesses();

        $this->artisan('locations:reconcile')
            ->expectsOutputToContain('DRY RUN')
            ->assertSuccessful();

        $this->assertSame('VALIDATED', DB::table('businesses')->where('id', $legacyBusiness->id)->value('validation_status'));
    }

    /**
     * @return array{Business, Business, Business}
     */
    private function createInconsistentBusinesses(): array
    {
        $legacyBusiness = Business::create(['original_name' => 'Usaha Status Lama']);
        DB::table('businesses')->where('id', $legacyBusiness->id)->update([
            'validation_status' => 'VALIDATED',
        ]);

        $invalidBusiness = Business::create([
            'original_name' => 'Usaha Koordinat Tidak Lengkap',
            'location_status' => LocationStatus::Found,
            'latitude' => -0.8917,
            'longitude' => null,
            'location_source' => 'browser_assistant',
            'location_confidence' => 80,
        ]);

        $confidenceBusiness = Business::create([
            'original_name' => 'Usaha Confidence Tidak Sinkron',
            'location_status' => LocationStatus::Found,
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
            'location_source' => 'browser_assistant',
            'location_confidence' => 80,
        ]);
        $search = ExternalSearch::create([
            'business_id' => $confidenceBusiness->id,
            'provider' => 'browser_assistant',
            'query' => 'Usaha Confidence Tidak Sinkron Palu',
            'status' => 'COMPLETED',
            'result_count' => 1,
        ]);
        $candidate = ExternalSearchResult::create([
            'external_search_id' => $search->id,
            'business_id' => $confidenceBusiness->id,
            'provider' => 'browser_assistant',
            'external_id' => 'valid-confidence-place',
            'title' => 'Usaha Confidence Tidak Sinkron',
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
            'url' => 'https://www.google.com/maps/place/Valid/data=!3d-0.8901185!4d119.8642892',
            'score' => 86,
            'name_score' => 55,
            'reason_codes' => ['EXACT_NAME'],
            'is_selected' => true,
        ]);
        $confidenceBusiness->update(['primary_candidate_id' => $candidate->id]);

        return [$legacyBusiness, $invalidBusiness, $confidenceBusiness];
    }
}
