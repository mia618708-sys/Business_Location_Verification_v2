<?php

namespace App\Http\Controllers\Api;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\DuplicateCandidate;
use App\Models\Import;
use App\Models\Sls;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->metrics(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function metrics(): array
    {
        $total = Business::count();
        $located = Business::where('location_status', LocationStatus::Found->value)->count();
        $validated = Business::where('validation_status', ValidationStatus::Valid->value)->count();
        $duplicatePending = DuplicateCandidate::where('status', 'PENDING')->count();
        $duplicateConfirmed = DuplicateCandidate::where('status', 'CONFIRMED_DUPLICATE')->count();
        $duplicateProcessed = DuplicateCandidate::whereIn('status', ['CONFIRMED_DUPLICATE', 'NOT_DUPLICATE', 'MERGED'])->count();
        $duplicateTotal = DuplicateCandidate::count();
        $scrapingCompleted = Business::whereIn('location_status', [
            LocationStatus::Found->value,
            LocationStatus::NotFound->value,
        ])->count();

        $pipeline = [
            'ingestion_percent' => $total > 0 ? 100 : 0,
            'deduplication_percent' => $this->percentage($duplicateProcessed, $duplicateTotal),
            'scraping_percent' => $this->percentage($scrapingCompleted, $total),
            'verification_percent' => $this->percentage($validated, $total),
        ];

        $pipeline['overall_percent'] = (int) round(array_sum($pipeline) / count($pipeline));
        $districtProgress = $this->districtProgress();

        return [
            'total_businesses' => $total,
            'location_found' => $located,
            'located_count' => $located,
            'location_pending' => Business::where('location_status', LocationStatus::Pending->value)->count(),
            'location_not_found' => Business::where('location_status', LocationStatus::NotFound->value)->count(),
            'search_pending' => Business::whereIn('processing_status', ['NEW', 'IMPORTED', 'SEARCH_PENDING'])->count(),
            'search_completed' => Business::where('processing_status', 'SEARCH_FOUND')->count(),
            'duplicate_candidates' => $duplicatePending,
            'duplicate_pairs_count' => $duplicatePending,
            'duplicate_confirmed' => $duplicateConfirmed,
            'duplicate_processed' => $duplicateProcessed,
            'duplicate_total' => $duplicateTotal,
            'validated' => $validated,
            'verified_count' => $validated,
            'pending_review' => Business::where('validation_status', ValidationStatus::Draft->value)->count(),
            'draft_verification_count' => Business::where('validation_status', ValidationStatus::Draft->value)->count(),
            'total_imports' => Import::count(),
            'last_import_at' => Import::latest('created_at')->value('created_at')?->toIso8601String(),
            'pipeline' => $pipeline,
            'district_count' => count($districtProgress),
            'district_progress' => $districtProgress,
        ];
    }

    private function percentage(int $completed, int $total): int
    {
        if ($total === 0) {
            return 0;
        }

        return (int) round(($completed / $total) * 100);
    }

    /**
     * @return array<int, array<string, int|string>>
     */
    private function districtProgress(): array
    {
        $businessCounts = Business::query()
            ->leftJoin('sls', 'sls.id', '=', 'businesses.sls_id')
            ->where(function ($query) {
                $query
                    ->whereNotNull('businesses.district_code')
                    ->orWhereNotNull('sls.district_code');
            })
            ->selectRaw('COALESCE(businesses.district_code, sls.district_code) as district_code')
            ->selectRaw('COUNT(businesses.id) as total_businesses')
            ->selectRaw("SUM(CASE WHEN businesses.validation_status = 'VALID' THEN 1 ELSE 0 END) as verified_count")
            ->groupBy(DB::raw('COALESCE(businesses.district_code, sls.district_code)'))
            ->get()
            ->keyBy('district_code');

        return Sls::query()
            ->whereNotNull('district_code')
            ->whereNotNull('district_name')
            ->select(['district_code', 'district_name'])
            ->distinct()
            ->orderBy('district_name')
            ->get()
            ->map(function (Sls $district) use ($businessCounts): array {
                $counts = $businessCounts->get($district->district_code);
                $total = (int) ($counts?->total_businesses ?? 0);
                $verified = (int) ($counts?->verified_count ?? 0);

                return [
                    'district_code' => $district->district_code,
                    'district_name' => $district->district_name,
                    'total_businesses' => $total,
                    'verified_count' => $verified,
                    'progress_percent' => $this->percentage($verified, $total),
                ];
            })
            ->all();
    }
}
