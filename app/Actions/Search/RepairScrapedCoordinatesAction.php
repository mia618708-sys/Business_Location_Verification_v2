<?php

namespace App\Actions\Search;

use App\Models\Business;
use App\Models\ExternalSearchResult;
use App\Services\GoogleMapsCoordinateParser;
use App\Services\LocationCandidateSelector;
use App\Services\ScoringEngine;
use Illuminate\Support\Facades\DB;

class RepairScrapedCoordinatesAction
{
    public function __construct(
        private GoogleMapsCoordinateParser $coordinateParser,
        private ScoringEngine $scoringEngine,
        private LocationCandidateSelector $candidateSelector,
    ) {}

    /**
     * @return array{scanned_candidates: int, repaired_candidates: int, updated_businesses: int}
     */
    public function handle(bool $dryRun = false): array
    {
        if ($dryRun) {
            return $this->repair(dryRun: true);
        }

        return DB::transaction(fn (): array => $this->repair(dryRun: false));
    }

    /**
     * @return array{scanned_candidates: int, repaired_candidates: int, updated_businesses: int}
     */
    private function repair(bool $dryRun): array
    {
        $scannedCandidates = 0;
        $repairedCandidates = 0;
        $affectedBusinessIds = [];

        ExternalSearchResult::query()
            ->where('provider', 'browser_assistant')
            ->whereNotNull('url')
            ->with(['business.sls'])
            ->lazyById(100)
            ->each(function (ExternalSearchResult $candidate) use (
                $dryRun,
                &$scannedCandidates,
                &$repairedCandidates,
                &$affectedBusinessIds,
            ): void {
                $placeCoordinates = $this->coordinateParser->parse($candidate->url);
                if ($placeCoordinates === null) {
                    return;
                }

                $scannedCandidates++;
                if ($this->coordinatesMatch($candidate, $placeCoordinates)) {
                    return;
                }

                $repairedCandidates++;
                if ($candidate->business !== null) {
                    $affectedBusinessIds[$candidate->business_id] = true;
                }

                if ($dryRun) {
                    return;
                }

                $candidate->update([
                    ...$placeCoordinates,
                    'raw_payload' => array_replace($candidate->raw_payload ?? [], $placeCoordinates),
                ]);

                if ($candidate->business === null) {
                    return;
                }

                $candidate->update($this->scoringEngine->score(
                    $candidate->business,
                    $candidate,
                    $candidate->business->sls,
                ));
            });

        if (! $dryRun && $affectedBusinessIds !== []) {
            Business::query()
                ->whereKey(array_keys($affectedBusinessIds))
                ->with('candidates')
                ->get()
                ->each(function (Business $business): void {
                    $this->candidateSelector->applyBestCandidate($business, 'coordinate_repair');
                });
        }

        return [
            'scanned_candidates' => $scannedCandidates,
            'repaired_candidates' => $repairedCandidates,
            'updated_businesses' => count($affectedBusinessIds),
        ];
    }

    /**
     * @param  array{latitude: float, longitude: float}  $coordinates
     */
    private function coordinatesMatch(ExternalSearchResult $candidate, array $coordinates): bool
    {
        return abs((float) $candidate->latitude - $coordinates['latitude']) < 0.0000001
            && abs((float) $candidate->longitude - $coordinates['longitude']) < 0.0000001;
    }
}
