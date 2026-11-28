<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\DataQualityIssue;
use App\Models\ExternalSearchResult;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LocationCandidateSelector
{
    public function __construct(
        private CoordinateEvidenceValidator $coordinateEvidenceValidator,
        private SearchSourceRegistry $sourceRegistry,
        private AutomaticCandidateDecision $automaticCandidateDecision,
    ) {}

    public function applyBestCandidate(
        Business $business,
        string $selectionMethod = 'automatic',
    ): ?ExternalSearchResult {
        return DB::transaction(function () use ($business, $selectionMethod): ?ExternalSearchResult {
            $business->refresh();
            if ($selectionMethod === 'automatic'
                && ($business->validation_status !== ValidationStatus::Draft || $business->location_source === 'manual')) {
                return $business->primaryCandidate;
            }

            $validCandidates = $business->candidates()
                ->orderByDesc('score')
                ->orderBy('id')
                ->get()
                ->filter(function (ExternalSearchResult $candidate) use ($business): bool {
                    $evidence = $this->coordinateEvidenceValidator->validate(
                        $candidate->latitude,
                        $candidate->longitude,
                        $candidate->provider,
                        $candidate->url,
                        $candidate->external_id,
                    );

                    if (! $evidence['valid']) {
                        $this->recordQualityIssue($business, $evidence['reason']);

                        return false;
                    }

                    $source = $this->sourceRegistry->describe($candidate->provider);

                    return ! app()->isProduction() || $source['production_selectable'];
                });

            $business->candidates()->update(['is_selected' => false]);
            $selectedCandidate = $validCandidates->first(function (ExternalSearchResult $candidate) use ($business): bool {
                return $this->automaticCandidateDecision->evaluate($business, $candidate)['decision']
                    === AutomaticCandidateDecision::AutoAccept;
            });

            if ($selectedCandidate === null) {
                $this->clearAutomaticLocation(
                    $business,
                    $validCandidates->isEmpty() ? 'SEARCH_PENDING' : 'NEEDS_REVIEW',
                );

                return null;
            }

            $this->persistCandidate($business, $selectedCandidate, $selectionMethod);

            return $selectedCandidate->fresh();
        });
    }

    public function applyCandidate(
        Business $business,
        ExternalSearchResult $candidate,
        string $selectionMethod = 'manual_confirmation',
    ): ?ExternalSearchResult {
        if ($candidate->business_id !== $business->id || ! $this->candidateIsSelectable($candidate)) {
            return null;
        }

        return DB::transaction(function () use ($business, $candidate, $selectionMethod): ExternalSearchResult {
            $business->candidates()->update(['is_selected' => false]);
            $this->persistCandidate($business, $candidate, $selectionMethod);

            return $candidate->fresh();
        });
    }

    public function applyManual(
        Business $business,
        float $latitude,
        float $longitude,
        ?string $mapsUrl,
        ?int $actorId,
    ): void {
        $evidence = $this->coordinateEvidenceValidator->validate(
            $latitude,
            $longitude,
            'manual',
            $mapsUrl,
            null,
        );

        if (! $evidence['valid']) {
            throw new InvalidArgumentException($evidence['reason'] ?? 'INVALID_COORDINATE');
        }

        DB::transaction(function () use ($business, $latitude, $longitude, $mapsUrl, $actorId, $evidence): void {
            $business->candidates()->update(['is_selected' => false]);
            $business->update([
                'primary_candidate_id' => null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'maps_url' => $mapsUrl,
                'location_source' => 'manual',
                'location_confidence' => null,
                'location_status' => LocationStatus::Found,
                'validation_status' => ValidationStatus::Draft,
                'updated_by' => $actorId,
                'metadata' => array_merge($business->metadata ?? [], [
                    'location_selection_method' => 'manual',
                    'coordinate_evidence_type' => $evidence['evidence_type'],
                ]),
            ]);
        });
    }

    private function candidateIsSelectable(ExternalSearchResult $candidate): bool
    {
        $evidence = $this->coordinateEvidenceValidator->validate(
            $candidate->latitude,
            $candidate->longitude,
            $candidate->provider,
            $candidate->url,
            $candidate->external_id,
        );
        $source = $this->sourceRegistry->describe($candidate->provider);

        return $evidence['valid']
            && (! app()->isProduction() || $source['production_selectable']);
    }

    private function persistCandidate(
        Business $business,
        ExternalSearchResult $selectedCandidate,
        string $selectionMethod,
    ): void {
        $evidence = $this->coordinateEvidenceValidator->validate(
            $selectedCandidate->latitude,
            $selectedCandidate->longitude,
            $selectedCandidate->provider,
            $selectedCandidate->url,
            $selectedCandidate->external_id,
        );

        $selectedCandidate->update(['is_selected' => true]);
        $business->update([
            'primary_candidate_id' => $selectedCandidate->id,
            'latitude' => $selectedCandidate->latitude,
            'longitude' => $selectedCandidate->longitude,
            'maps_url' => $selectedCandidate->url,
            'location_source' => $selectedCandidate->provider,
            'location_confidence' => $selectedCandidate->score,
            'location_status' => LocationStatus::Found,
            'validation_status' => ValidationStatus::Draft,
            'metadata' => array_merge($business->metadata ?? [], [
                'location_selection_method' => $selectionMethod,
                'coordinate_evidence_type' => $evidence['evidence_type'],
            ]),
        ]);
    }

    private function clearAutomaticLocation(Business $business, string $processingStatus): void
    {
        $business->update([
            'primary_candidate_id' => null,
            'latitude' => null,
            'longitude' => null,
            'maps_url' => null,
            'location_source' => null,
            'location_confidence' => null,
            'location_status' => LocationStatus::Pending,
            'validation_status' => ValidationStatus::Draft,
            'processing_status' => $processingStatus,
            'metadata' => array_merge($business->metadata ?? [], [
                'location_selection_method' => null,
                'coordinate_evidence_type' => null,
            ]),
        ]);
    }

    private function recordQualityIssue(Business $business, ?string $reason): void
    {
        if (! in_array($reason, [
            'DEFAULT_COORDINATE',
            'PLACE_COORDINATE_MISMATCH',
            'UNATTRIBUTED_COORDINATE',
            'UNREGISTERED_PROVIDER',
        ], true)) {
            return;
        }

        DataQualityIssue::firstOrCreate(
            [
                'business_id' => $business->id,
                'issue_type' => 'SUSPICIOUS_COORDINATE',
                'status' => 'OPEN',
            ],
            [
                'severity' => 'ERROR',
                'message' => "Koordinat ditolak oleh aturan integritas: {$reason}.",
            ],
        );
    }
}
