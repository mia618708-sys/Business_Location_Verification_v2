<?php

namespace App\Actions\Search;

use App\Models\Business;
use App\Models\DataQualityIssue;
use App\Models\ExternalSearchResult;
use App\Services\AutomaticCandidateDecision;
use App\Services\CoordinateEvidenceValidator;
use Illuminate\Support\Facades\DB;
use stdClass;

class ReconcileLocationDataAction
{
    public function __construct(
        private CoordinateEvidenceValidator $coordinateEvidenceValidator,
        private AutomaticCandidateDecision $automaticCandidateDecision,
    ) {}

    /**
     * @return array{scanned_businesses: int, status_mapped: int, invalid_locations_cleared: int, identity_candidates_downgraded: int, confidence_synced: int, suspicious_coordinates_flagged: int}
     */
    public function handle(bool $dryRun = true): array
    {
        $result = [
            'scanned_businesses' => 0,
            'status_mapped' => $this->legacyStatusCount(),
            'invalid_locations_cleared' => 0,
            'identity_candidates_downgraded' => 0,
            'confidence_synced' => 0,
            'suspicious_coordinates_flagged' => 0,
        ];

        if (! $dryRun) {
            $this->mapLegacyStatuses();
        }

        DB::table('businesses')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->chunkById(200, function ($businesses) use ($dryRun, &$result): void {
                $operation = function () use ($businesses, $dryRun, &$result): void {
                    foreach ($businesses as $business) {
                        $result['scanned_businesses']++;
                        $this->reconcileBusiness($business, $dryRun, $result);
                    }
                };

                if ($dryRun) {
                    $operation();

                    return;
                }

                DB::transaction($operation);
            });

        return $result;
    }

    private function legacyStatusCount(): int
    {
        $legacyVerification = DB::table('businesses')
            ->whereIn('validation_status', [
                'UNVALIDATED',
                'PENDING_REVIEW',
                'RETURNED',
                'VALIDATED',
                'REJECTED',
            ])
            ->count();
        $legacyLocation = DB::table('businesses')
            ->where('location_status', 'MANUAL_OVERRIDE')
            ->count();

        return $legacyVerification + $legacyLocation;
    }

    private function mapLegacyStatuses(): void
    {
        DB::table('businesses')
            ->whereIn('validation_status', ['UNVALIDATED', 'PENDING_REVIEW', 'RETURNED'])
            ->update(['validation_status' => 'DRAFT']);
        DB::table('businesses')
            ->where('validation_status', 'VALIDATED')
            ->update(['validation_status' => 'VALID']);
        DB::table('businesses')
            ->where('validation_status', 'REJECTED')
            ->update(['validation_status' => 'INVALID']);
        DB::table('businesses')
            ->where('location_status', 'MANUAL_OVERRIDE')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->update(['location_status' => 'FOUND']);
        DB::table('businesses')
            ->where('location_status', 'MANUAL_OVERRIDE')
            ->update(['location_status' => 'NOT_FOUND']);
    }

    /**
     * @param  array{scanned_businesses: int, status_mapped: int, invalid_locations_cleared: int, identity_candidates_downgraded: int, confidence_synced: int, suspicious_coordinates_flagged: int}  $result
     */
    private function reconcileBusiness(stdClass $business, bool $dryRun, array &$result): void
    {
        if ($business->validation_status !== 'DRAFT' || $business->location_source === 'manual') {
            return;
        }

        if ($business->location_status === 'NOT_FOUND'
            && ($business->latitude !== null || $business->longitude !== null || $business->primary_candidate_id !== null)) {
            $result['invalid_locations_cleared']++;
            if (! $dryRun) {
                $this->clearLocation($business->id);
            }

            return;
        }

        if ($business->location_status !== 'FOUND') {
            return;
        }

        $candidate = $business->primary_candidate_id === null
            ? null
            : ExternalSearchResult::query()->find($business->primary_candidate_id);
        $evidence = $candidate === null
            ? $this->coordinateEvidenceValidator->validate(
                $business->latitude === null ? null : (float) $business->latitude,
                $business->longitude === null ? null : (float) $business->longitude,
                $business->location_source ?? '',
                $business->maps_url,
                null,
            )
            : $this->coordinateEvidenceValidator->validate(
                $candidate->latitude,
                $candidate->longitude,
                $candidate->provider,
                $candidate->url,
                $candidate->external_id,
            );

        if (! $evidence['valid']) {
            $result['invalid_locations_cleared']++;
            if (! $dryRun) {
                $this->clearLocation($business->id);
                $issue = DataQualityIssue::firstOrCreate(
                    [
                        'business_id' => $business->id,
                        'issue_type' => 'SUSPICIOUS_COORDINATE',
                        'status' => 'OPEN',
                    ],
                    [
                        'severity' => 'ERROR',
                        'message' => 'Lokasi lama dibersihkan karena tidak memiliki bukti koordinat valid: '.($evidence['reason'] ?? 'UNKNOWN').'.',
                    ],
                );
                if ($issue->wasRecentlyCreated) {
                    $result['suspicious_coordinates_flagged']++;
                }
            }

            return;
        }

        if ($candidate !== null) {
            $businessModel = Business::query()->findOrFail($business->id);
            $decision = $this->automaticCandidateDecision->evaluate($businessModel, $candidate);
            if ($decision['decision'] !== AutomaticCandidateDecision::AutoAccept) {
                $result['identity_candidates_downgraded']++;
                if (! $dryRun) {
                    $this->clearLocation($business->id, 'NEEDS_REVIEW');
                }

                return;
            }
        }

        if ($candidate !== null
            && abs((float) $business->location_confidence - (float) $candidate->score) >= 0.00001) {
            $result['confidence_synced']++;
            if (! $dryRun) {
                DB::table('businesses')->where('id', $business->id)->update([
                    'location_confidence' => $candidate->score,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function clearLocation(int $businessId, string $processingStatus = 'SEARCH_PENDING'): void
    {
        DB::table('external_search_results')
            ->where('business_id', $businessId)
            ->update(['is_selected' => false, 'updated_at' => now()]);
        DB::table('businesses')->where('id', $businessId)->update([
            'primary_candidate_id' => null,
            'latitude' => null,
            'longitude' => null,
            'maps_url' => null,
            'location_source' => null,
            'location_confidence' => null,
            'location_status' => 'PENDING',
            'validation_status' => 'DRAFT',
            'processing_status' => $processingStatus,
            'updated_at' => now(),
        ]);
    }
}
