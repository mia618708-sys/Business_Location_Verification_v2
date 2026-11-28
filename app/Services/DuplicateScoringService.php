<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Business;

class DuplicateScoringService
{
    protected NameSimilarityCalculator $nameCalc;

    protected AddressNormalizer $addressNormalizer;

    protected BusinessNameNormalizer $businessNameNormalizer;

    public function __construct(
        NameSimilarityCalculator $nameCalc,
        AddressNormalizer $addressNormalizer,
        BusinessNameNormalizer $businessNameNormalizer
    ) {
        $this->nameCalc = $nameCalc;
        $this->addressNormalizer = $addressNormalizer;
        $this->businessNameNormalizer = $businessNameNormalizer;
    }

    /**
     * Calculate multi-evidence duplicate score (0-100) between two business records.
     */
    public function score(Business $a, Business $b): array
    {
        $matchedFields = [];
        $reasons = [];

        // 1. Exact Identifier Match (0 - 40 pts)
        $identifierScore = 0.0;

        if (! empty($a->nib) && ! empty($b->nib) && strcasecmp($a->nib, $b->nib) === 0) {
            $identifierScore = 40.0;
            $matchedFields[] = 'nib';
            $reasons[] = 'EXACT_NIB_MATCH';
        } elseif (! empty($a->idsbr) && ! empty($b->idsbr) && strcasecmp($a->idsbr, $b->idsbr) === 0) {
            $identifierScore = 35.0;
            $matchedFields[] = 'idsbr';
            $reasons[] = 'EXACT_IDSBR_MATCH';
        } elseif (! empty($a->sample_id) && ! empty($b->sample_id) && strcasecmp($a->sample_id, $b->sample_id) === 0) {
            $identifierScore = 30.0;
            $matchedFields[] = 'sample_id';
            $reasons[] = 'EXACT_SAMPLE_ID_MATCH';
        }

        // 2. Name & Core Brand Similarity (0 - 60 pts)
        $rawNameSimilarity = $this->nameCalc->calculate($a->original_name ?? '', $b->original_name ?? '');

        // Core stripped comparison (e.g. "TOKO MEDITA JAYA" vs "KOS MEDITA JAYA")
        $coreA = $this->businessNameNormalizer->stripLegalForm($a->original_name ?? '');
        $coreB = $this->businessNameNormalizer->stripLegalForm($b->original_name ?? '');
        $coreMatch = (! empty($coreA) && ! empty($coreB) && strcasecmp($coreA, $coreB) === 0);

        // Owner/Parentheses matching
        $ownerA = $this->extractParenthesesContent($a->original_name ?? '');
        $ownerB = $this->extractParenthesesContent($b->original_name ?? '');
        $sameOwner = (! empty($ownerA) && ! empty($ownerB) && strcasecmp($ownerA, $ownerB) === 0);

        if ($rawNameSimilarity >= 98.0) {
            $nameScore = 60.0;
            $matchedFields[] = 'original_name';
            $reasons[] = 'EXACT_NAME_MATCH';
        } elseif ($coreMatch) {
            $nameScore = 55.0;
            $matchedFields[] = 'original_name';
            $reasons[] = 'CORE_BRAND_MATCH';
        } elseif ($sameOwner && $rawNameSimilarity >= 70.0) {
            $nameScore = 50.0;
            $matchedFields[] = 'original_name';
            $reasons[] = 'SAME_OWNER_AND_SIMILAR_NAME';
        } elseif ($rawNameSimilarity >= 80.0) {
            $nameScore = ($rawNameSimilarity / 100.0) * 50.0;
            $matchedFields[] = 'original_name';
            $reasons[] = 'HIGH_NAME_SIMILARITY';
        } elseif ($rawNameSimilarity >= 50.0) {
            $nameScore = ($rawNameSimilarity / 100.0) * 35.0;
            $matchedFields[] = 'original_name';
            $reasons[] = 'MODERATE_NAME_SIMILARITY';
        } else {
            $nameScore = ($rawNameSimilarity / 100.0) * 20.0;
        }

        // 3. SLS / Spatial Location Match (0 - 25 pts)
        $locationScore = 0.0;
        $sameSls = (! empty($a->sls_code) && ! empty($b->sls_code) && strcasecmp($a->sls_code, $b->sls_code) === 0);

        if ($sameSls) {
            $locationScore = 25.0;
            $matchedFields[] = 'sls_code';
            $reasons[] = 'SAME_SLS_CODE';
        } elseif ($a->latitude && $a->longitude && $b->latitude && $b->longitude) {
            $dist = GeoHelper::distanceMeters($a->latitude, $a->longitude, $b->latitude, $b->longitude);
            if ($dist <= 50.0) {
                $locationScore = 25.0;
                $matchedFields[] = 'coordinates';
                $reasons[] = 'SAME_COORDINATES_PROXIMITY';
            } elseif ($dist <= 250.0) {
                $locationScore = 15.0;
            }
        } elseif (! empty($a->sls_code) && ! empty($b->sls_code) && strlen($a->sls_code) >= 10 && strlen($b->sls_code) >= 10 && substr($a->sls_code, 0, 10) === substr($b->sls_code, 0, 10)) {
            $locationScore = 10.0;
            $reasons[] = 'SAME_VILLAGE';
        }

        // 4. Address Similarity (0 - 15 pts)
        $addressScore = 0.0;
        if (! empty($a->address) && ! empty($b->address)) {
            $normA = $this->addressNormalizer->normalize($a->address) ?: '';
            $normB = $this->addressNormalizer->normalize($b->address) ?: '';
            if (! empty($normA) && ! empty($normB)) {
                similar_text($normA, $normB, $addrPercent);
                $addressScore = ($addrPercent / 100.0) * 15.0;

                if ($addrPercent >= 80.0) {
                    $matchedFields[] = 'address';
                    $reasons[] = 'SIMILAR_ADDRESS';
                }
            }
        }

        // 5. Contact Similarity (0 - 10 pts)
        $contactScore = 0.0;
        if (! empty($a->phone) && ! empty($b->phone) && strcasecmp($a->phone, $b->phone) === 0) {
            $contactScore += 8.0;
            $matchedFields[] = 'phone';
            $reasons[] = 'SAME_PHONE';
        }
        if (! empty($a->email) && ! empty($b->email) && strcasecmp($a->email, $b->email) === 0) {
            $contactScore += 4.0;
            $matchedFields[] = 'email';
            $reasons[] = 'SAME_EMAIL';
        }

        // 6. High-Confidence Deduplication Boosters
        $totalScore = $identifierScore + $nameScore + $addressScore + $locationScore + $contactScore;

        if ($rawNameSimilarity >= 99.0 && $sameSls) {
            $totalScore = max($totalScore, 100.0);
            $reasons[] = 'IDENTICAL_NAME_AND_SLS';
        } elseif ($coreMatch && $sameSls) {
            $totalScore = max($totalScore, 90.0);
            $reasons[] = 'IDENTICAL_BRAND_AND_SLS';
        } elseif ($identifierScore >= 35.0) {
            $totalScore = max($totalScore, 95.0);
        }

        $totalScore = min(100.0, max(0.0, round($totalScore, 2)));

        return [
            'total_score' => $totalScore,
            'identifier_score' => round($identifierScore, 2),
            'name_score' => round($nameScore, 2),
            'address_score' => round($addressScore, 2),
            'location_score' => round($locationScore, 2),
            'contact_score' => round($contactScore, 2),
            'matched_fields' => array_values(array_unique($matchedFields)),
            'reasons' => array_values(array_unique($reasons)),
        ];
    }

    private function extractParenthesesContent(string $text): ?string
    {
        if (preg_match('/\(([^)]+)\)/', $text, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }
}
