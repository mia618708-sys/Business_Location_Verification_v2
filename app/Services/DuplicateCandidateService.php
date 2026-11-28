<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Business;
use App\Models\DuplicateCandidate;

class DuplicateCandidateService
{
    protected DuplicateScoringService $duplicateScoring;

    public function __construct(DuplicateScoringService $duplicateScoring)
    {
        $this->duplicateScoring = $duplicateScoring;
    }

    /**
     * Run duplicate detection for a single business using blocking rules.
     */
    public function scanForDuplicates(Business $business, float $threshold = 60.0): array
    {
        // Blocking Strategy: Only compare with records having similar normalized name or same SLS or same identifier
        $candidates = Business::where('id', '!=', $business->id)
            ->where(function ($query) use ($business) {
                // Block 1: Same SLS code
                if (! empty($business->sls_code)) {
                    $query->orWhere('sls_code', $business->sls_code);
                }

                // Block 2: Matching NIB or IDSBR
                if (! empty($business->nib)) {
                    $query->orWhere('nib', $business->nib);
                }
                if (! empty($business->idsbr)) {
                    $query->orWhere('idsbr', $business->idsbr);
                }

                // Block 3: Normalized name match or like
                if (! empty($business->normalized_name)) {
                    $query->orWhere('normalized_name', $business->normalized_name);
                    $prefix = substr($business->normalized_name, 0, 10);
                    if (strlen($prefix) >= 4) {
                        $query->orWhere('normalized_name', 'LIKE', $prefix.'%');
                    }
                }
            })
            ->limit(50)
            ->get();

        $generatedCases = [];

        foreach ($candidates as $target) {
            $scoreData = $this->duplicateScoring->score($business, $target);

            if ($scoreData['total_score'] >= $threshold) {
                // Ensure ordered pair to avoid duplicate bidirectional cases
                $sourceId = min($business->id, $target->id);
                $targetId = max($business->id, $target->id);

                $case = DuplicateCandidate::firstOrNew([
                    'source_business_id' => $sourceId,
                    'candidate_business_id' => $targetId,
                ]);

                if ($case->exists && $case->status !== 'PENDING') {
                    continue;
                }

                $case->fill([
                    'identifier_score' => $scoreData['identifier_score'],
                    'name_score' => $scoreData['name_score'],
                    'address_score' => $scoreData['address_score'],
                    'location_score' => $scoreData['location_score'],
                    'contact_score' => $scoreData['contact_score'],
                    'total_score' => $scoreData['total_score'],
                    'matched_fields' => $scoreData['matched_fields'],
                    'reasons' => $scoreData['reasons'],
                    'status' => 'PENDING',
                ]);
                $case->save();

                // Update duplicate_status on businesses
                $business->update(['duplicate_status' => 'CANDIDATE']);
                $target->update(['duplicate_status' => 'CANDIDATE']);

                $generatedCases[] = $case;
            }
        }

        return $generatedCases;
    }

    public function flagExactSourceIdentityDuplicates(array $sourceIdentities): int
    {
        $uniqueSourceIdentities = array_values(array_unique(array_filter(
            $sourceIdentities,
            fn ($sourceIdentity): bool => is_string($sourceIdentity) && $sourceIdentity !== ''
        )));

        if ($uniqueSourceIdentities === []) {
            return 0;
        }

        $businesses = collect();
        foreach (array_chunk($uniqueSourceIdentities, 500) as $identityChunk) {
            $businesses->push(...Business::query()
                ->whereIn('source_identity', $identityChunk)
                ->orderBy('id')
                ->get());
        }

        $createdCases = 0;

        foreach ($businesses->groupBy('source_identity') as $duplicateBusinesses) {
            if ($duplicateBusinesses->count() < 2) {
                continue;
            }

            $duplicateBusinesses = $duplicateBusinesses->values();

            Business::query()
                ->whereKey($duplicateBusinesses->pluck('id')->all())
                ->update(['duplicate_status' => 'CANDIDATE']);

            $businessCount = $duplicateBusinesses->count();
            for ($sourceIndex = 0; $sourceIndex < $businessCount - 1; $sourceIndex++) {
                for ($candidateIndex = $sourceIndex + 1; $candidateIndex < $businessCount; $candidateIndex++) {
                    $case = DuplicateCandidate::firstOrCreate(
                        [
                            'source_business_id' => $duplicateBusinesses[$sourceIndex]->id,
                            'candidate_business_id' => $duplicateBusinesses[$candidateIndex]->id,
                        ],
                        [
                            'identifier_score' => 40,
                            'total_score' => 40,
                            'matched_fields' => ['source_identity'],
                            'reasons' => ['EXACT_SOURCE_IDENTITY_MATCH'],
                            'status' => 'PENDING',
                        ]
                    );

                    if ($case->wasRecentlyCreated) {
                        $createdCases++;
                    }
                }
            }
        }

        return $createdCases;
    }
}
