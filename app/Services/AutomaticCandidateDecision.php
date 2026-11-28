<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Business;
use App\Models\ExternalSearchResult;

class AutomaticCandidateDecision
{
    public const AutoAccept = 'AUTO_ACCEPT';

    public const NeedsReview = 'NEEDS_REVIEW';

    public const Reject = 'REJECT';

    public function __construct(
        private CoordinateEvidenceValidator $coordinateEvidenceValidator,
        private SearchSourceRegistry $sourceRegistry,
    ) {}

    /**
     * @return array{decision: string, reasons: list<string>}
     */
    public function evaluate(Business $business, ExternalSearchResult $candidate): array
    {
        $evidence = $this->coordinateEvidenceValidator->validate(
            $candidate->latitude,
            $candidate->longitude,
            $candidate->provider,
            $candidate->url,
            $candidate->external_id,
        );

        if (! $evidence['valid']) {
            return [
                'decision' => self::Reject,
                'reasons' => [$evidence['reason'] ?? 'INVALID_COORDINATE_EVIDENCE'],
            ];
        }

        $source = $this->sourceRegistry->describe($candidate->provider);
        if (app()->isProduction() && ! $source['production_selectable']) {
            return [
                'decision' => self::Reject,
                'reasons' => ['PROVIDER_NOT_SELECTABLE'],
            ];
        }

        $reasons = array_values(array_unique($candidate->reason_codes ?? []));
        $hasAreaConflict = in_array('OUTSIDE_SLS', $reasons, true);
        $requiresIdentityReview = in_array('GENERIC_NAME_PENALTY', $reasons, true)
            || in_array('PERSON_NAME_REVIEW', $reasons, true)
            || in_array('PERSONAL_NAME_REVIEW', $reasons, true);
        $hasStrongNameEvidence = (float) $candidate->name_score >= 44.0
            || in_array('EXACT_NAME', $reasons, true)
            || in_array('HIGH_NAME_SIMILARITY', $reasons, true);

        if ((float) $candidate->score >= config('scraping.automatic_match_threshold')
            && $hasStrongNameEvidence
            && ! $hasAreaConflict
            && ! $requiresIdentityReview) {
            return ['decision' => self::AutoAccept, 'reasons' => $reasons];
        }

        if ((float) $candidate->score >= config('scraping.review_threshold') || $requiresIdentityReview || $hasAreaConflict) {
            $reasons[] = 'MANUAL_REVIEW_REQUIRED';

            return [
                'decision' => self::NeedsReview,
                'reasons' => array_values(array_unique($reasons)),
            ];
        }

        $reasons[] = 'IDENTITY_SCORE_TOO_LOW';

        return [
            'decision' => self::Reject,
            'reasons' => array_values(array_unique($reasons)),
        ];
    }
}
