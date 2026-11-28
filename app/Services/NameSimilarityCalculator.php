<?php

namespace App\Services;

class NameSimilarityCalculator
{
    protected BusinessNameNormalizer $normalizer;

    public function __construct(BusinessNameNormalizer $normalizer)
    {
        $this->normalizer = $normalizer;
    }

    /**
     * Calculate comprehensive similarity percentage (0.0 - 100.0) between two names.
     */
    public function calculate(string $nameA, string $nameB): float
    {
        $normA = $this->normalizer->normalize($nameA);
        $normB = $this->normalizer->normalize($nameB);

        if (empty($normA) || empty($normB)) {
            return 0.0;
        }

        // Exact match
        if ($normA === $normB) {
            return 100.0;
        }

        // 1. similar_text percentage
        similar_text($normA, $normB, $percentSimilar);

        // 2. Levenshtein ratio
        $maxLen = max(strlen($normA), strlen($normB));
        $levDistance = levenshtein($normA, $normB);
        $levScore = $maxLen > 0 ? (1 - ($levDistance / $maxLen)) * 100 : 0;

        // 3. Token Jaccard / Overlap similarity
        $tokensA = array_unique(array_filter(explode(' ', $normA)));
        $tokensB = array_unique(array_filter(explode(' ', $normB)));

        $intersection = array_intersect($tokensA, $tokensB);
        $union = array_unique(array_merge($tokensA, $tokensB));

        $jaccardScore = count($union) > 0 ? (count($intersection) / count($union)) * 100 : 0;

        // 4. Legal-form stripped comparison
        $coreA = $this->normalizer->stripLegalForm($nameA);
        $coreB = $this->normalizer->stripLegalForm($nameB);
        $coreScore = ($coreA === $coreB && ! empty($coreA)) ? 95.0 : 0.0;

        // Weighted combination
        $finalScore = ($percentSimilar * 0.3) + ($levScore * 0.3) + ($jaccardScore * 0.4);

        if ($coreScore > $finalScore) {
            $finalScore = $coreScore;
        }

        return min(100.0, round($finalScore, 2));
    }
}
