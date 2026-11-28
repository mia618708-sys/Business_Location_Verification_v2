<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Business;
use App\Models\ExternalSearchResult;
use App\Models\Sls;

class ScoringEngine
{
    protected NameSimilarityCalculator $nameCalc;

    protected AddressNormalizer $addressNormalizer;

    protected array $genericTokens = [
        'kios', 'toko', 'warung', 'wr', 'smpn', 'sdn', 'sman', 'tk', 'paud',
    ];

    public function __construct(NameSimilarityCalculator $nameCalc, AddressNormalizer $addressNormalizer)
    {
        $this->nameCalc = $nameCalc;
        $this->addressNormalizer = $addressNormalizer;
    }

    /**
     * Score candidate against business record and SLS context.
     * Returns total score (0-100), component scores, reason codes, and match status.
     */
    public function score(Business $business, ExternalSearchResult $candidate, ?Sls $sls = null): array
    {
        $reasonCodes = [];
        $scoringVersion = config('scraping.scoring_version', 'v2.0');

        $candidateTitle = $candidate->title ?: '';
        $candidateAddress = $candidate->address ?: '';

        $names = array_merge(
            [$business->original_name],
            $business->aliases()->pluck('alias')->all(),
        );
        $rawNameSimilarity = max(array_map(
            fn (string $name): float => $this->nameCalc->calculate($name, $candidateTitle),
            $names,
        ));
        $nameScore = ($rawNameSimilarity / 100.0) * 55.0;

        if ($rawNameSimilarity >= 98.0) {
            $reasonCodes[] = 'EXACT_NAME';
        } elseif ($rawNameSimilarity >= 80.0) {
            $reasonCodes[] = 'HIGH_NAME_SIMILARITY';
        }

        // Administrative evidence contributes at most 15 points.
        $adminScore = 0.0;
        $normCandAddress = $this->addressNormalizer->normalize($candidateAddress) ?: '';

        if ($sls) {
            if (! empty($sls->village_name) && str_contains($normCandAddress, mb_strtolower($sls->village_name))) {
                $adminScore = 15.0;
                $reasonCodes[] = 'SAME_VILLAGE';
            } elseif (! empty($sls->district_name) && str_contains($normCandAddress, mb_strtolower($sls->district_name))) {
                $adminScore = 12.0;
                $reasonCodes[] = 'SAME_DISTRICT';
            } elseif (! empty($sls->city_name) && str_contains($normCandAddress, mb_strtolower($sls->city_name))) {
                $adminScore = 10.0;
                $reasonCodes[] = 'SAME_CITY';
            } elseif (str_contains($normCandAddress, 'palu')) {
                $adminScore = 8.0;
                $reasonCodes[] = 'SAME_CITY';
            }
        } elseif (str_contains($normCandAddress, 'palu')) {
            $adminScore = 15.0;
            $reasonCodes[] = 'SAME_CITY';
        }

        // Distance evidence contributes at most 10 points.
        $distanceScore = 0.0;
        $distanceMeters = null;

        if ($candidate->latitude && $candidate->longitude && $sls && $sls->latitude && $sls->longitude) {
            $distanceMeters = GeoHelper::distanceMeters(
                (float) $sls->latitude, (float) $sls->longitude,
                (float) $candidate->latitude, (float) $candidate->longitude
            );

            if ($distanceMeters <= 50) {
                $distanceScore = 10.0;
                $reasonCodes[] = 'NEAR_SLS_REFERENCE';
            } elseif ($distanceMeters <= 250) {
                $distanceScore = 8.0;
                $reasonCodes[] = 'NEAR_SLS_REFERENCE';
            } elseif ($distanceMeters <= 1000) {
                $distanceScore = 5.0;
            } elseif ($distanceMeters <= 3000) {
                $distanceScore = 2.0;
                $reasonCodes[] = 'OUTSIDE_SLS';
            } else {
                $distanceScore = 0.0;
                $reasonCodes[] = 'OUTSIDE_SLS';
            }
        }

        // Address similarity and administrative evidence together contribute 25 points.
        $addressScore = 0.0;
        if (! empty($business->address) && ! empty($candidateAddress)) {
            $normOrig = $this->addressNormalizer->normalize($business->address) ?: '';
            similar_text($normOrig, $normCandAddress, $addrPercent);
            $addressScore = ($addrPercent / 100.0) * 10.0;
        }

        // A category supplied by the observed place is supporting identity evidence.
        $categoryScore = 0.0;
        if (! empty($candidate->category)) {
            $categoryScore = 10.0;
            $reasonCodes[] = 'CATEGORY_MATCH';
        }

        $consensusScore = 0.0;

        // Total
        $totalScore = $nameScore + $adminScore + $distanceScore + $addressScore + $categoryScore + $consensusScore;

        $isGeneric = $this->isGenericName($business->original_name);
        if ($isGeneric && $rawNameSimilarity < 90.0) {
            $totalScore = min(49.0, $totalScore);
            $reasonCodes[] = 'GENERIC_NAME_PENALTY';
        }

        if ($this->looksLikePersonalName($business->original_name) && empty($candidate->category)) {
            $reasonCodes[] = 'PERSON_NAME_REVIEW';
        }

        $totalScore = min(100.0, max(0.0, round($totalScore, 2)));

        // Match status classification
        $matchStatus = 'LOW_CONFIDENCE';
        if ($totalScore >= config('scraping.automatic_match_threshold')) {
            $matchStatus = 'HIGH_CONFIDENCE';
        } elseif ($totalScore >= config('scraping.review_threshold')) {
            $matchStatus = 'NEEDS_REVIEW';
        }

        if (in_array('OUTSIDE_SLS', $reasonCodes, true)) {
            $matchStatus = 'OUTSIDE_SLS';
        }

        return [
            'score' => $totalScore,
            'name_score' => round($nameScore, 2),
            'admin_area_score' => round($adminScore, 2),
            'distance_score' => round($distanceScore, 2),
            'address_score' => round($addressScore, 2),
            'category_score' => round($categoryScore, 2),
            'consensus_score' => round($consensusScore, 2),
            'distance_to_sls_m' => $distanceMeters,
            'reason_codes' => array_values(array_unique($reasonCodes)),
            'match_status' => $matchStatus,
            'scoring_version' => $scoringVersion,
        ];
    }

    protected function isGenericName(string $name): bool
    {
        $clean = mb_strtolower(trim($name), 'UTF-8');
        $words = explode(' ', $clean);

        if (count($words) === 1 && in_array($words[0], $this->genericTokens, true)) {
            return true;
        }

        return false;
    }

    protected function looksLikePersonalName(string $name): bool
    {
        $normalized = mb_strtolower(trim($name), 'UTF-8');
        $businessMarkers = [
            'toko', 'warung', 'kios', 'kedai', 'cuci', 'motor', 'bengkel', 'salon',
            'laundry', 'cv', 'pt', 'ud', 'usaha', 'rumah makan', 'service', 'depot',
        ];

        foreach ($businessMarkers as $marker) {
            if (str_contains($normalized, $marker)) {
                return false;
            }
        }

        $wordCount = count(array_filter(preg_split('/\s+/u', $normalized) ?: []));

        return $wordCount >= 2 && $wordCount <= 4;
    }
}
