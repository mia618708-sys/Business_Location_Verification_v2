<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Business;
use App\Models\ExternalSearchResult;
use App\Services\AutomaticCandidateDecision;
use Tests\TestCase;

class AutomaticCandidateDecisionTest extends TestCase
{
    public function test_auto_accepts_only_high_score_with_strong_name_evidence(): void
    {
        $business = new Business(['original_name' => 'Cuci Motor Komplit Depi']);
        $candidate = $this->candidate(score: 80, nameScore: 44, reasons: ['HIGH_NAME_SIMILARITY']);

        $result = app(AutomaticCandidateDecision::class)->evaluate($business, $candidate);

        $this->assertSame(AutomaticCandidateDecision::AutoAccept, $result['decision']);
    }

    public function test_routes_uncertain_and_generic_identity_to_review(): void
    {
        $business = new Business(['original_name' => 'Muhamad Amin']);

        $uncertain = app(AutomaticCandidateDecision::class)->evaluate(
            $business,
            $this->candidate(score: 65, nameScore: 35, reasons: []),
        );
        $generic = app(AutomaticCandidateDecision::class)->evaluate(
            $business,
            $this->candidate(score: 82, nameScore: 55, reasons: ['PERSONAL_NAME_REVIEW']),
        );

        $this->assertSame(AutomaticCandidateDecision::NeedsReview, $uncertain['decision']);
        $this->assertSame(AutomaticCandidateDecision::NeedsReview, $generic['decision']);
    }

    public function test_rejects_unrelated_identity_even_with_valid_coordinate(): void
    {
        $business = new Business(['original_name' => 'BGR Logistik Indonesia']);
        $candidate = $this->candidate(score: 23.03, nameScore: 8.03, reasons: []);

        $result = app(AutomaticCandidateDecision::class)->evaluate($business, $candidate);

        $this->assertSame(AutomaticCandidateDecision::Reject, $result['decision']);
        $this->assertContains('IDENTITY_SCORE_TOO_LOW', $result['reasons']);
    }

    /**
     * @param  list<string>  $reasons
     */
    private function candidate(float $score, float $nameScore, array $reasons): ExternalSearchResult
    {
        return new ExternalSearchResult([
            'provider' => 'browser_assistant',
            'external_id' => 'google-place-id',
            'title' => 'Observed Google Place',
            'latitude' => -0.8901185,
            'longitude' => 119.8642892,
            'url' => 'https://www.google.com/maps/place/Observed/data=!3d-0.8901185!4d119.8642892',
            'score' => $score,
            'name_score' => $nameScore,
            'reason_codes' => $reasons,
        ]);
    }
}
