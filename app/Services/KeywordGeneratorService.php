<?php

namespace App\Services;

use App\Enums\NameSearchStrategy;
use App\Models\Business;

class KeywordGeneratorService
{
    protected BusinessNameNormalizer $nameNormalizer;

    public function __construct(
        BusinessNameNormalizer $nameNormalizer,
        private BusinessNameStrategyClassifier $nameStrategyClassifier,
    ) {
        $this->nameNormalizer = $nameNormalizer;
    }

    /**
     * Generate 3-5 prioritized search keyword variants for a business record.
     */
    public function generate(Business $business): array
    {
        $keywords = $this->keywordsFor($business);

        // Persist to database if business exists
        if ($business->exists) {
            // Deactivate old generated keywords
            $business->keywords()->where('keyword_type', '!=', 'MANUAL')->delete();

            foreach ($keywords as $kw) {
                $business->keywords()->create([
                    'keyword' => $kw['keyword'],
                    'keyword_type' => $kw['keyword_type'],
                    'priority' => $kw['priority'],
                    'is_active' => true,
                ]);
            }
        }

        return $keywords;
    }

    /**
     * Build keyword variants without writing them to the database.
     */
    public function keywordsFor(Business $business): array
    {
        $originalName = trim($business->original_name);
        $normalizedName = $business->normalized_name ?: $this->nameNormalizer->normalize($originalName);
        $coreName = $this->nameNormalizer->stripLegalForm($originalName);

        $sls = $business->sls;
        $cityName = $sls?->city_name ?: 'Palu';
        $districtName = $sls?->district_name;
        $villageName = $sls?->village_name;

        $keywords = [];
        $priority = 1;

        // Tier 1: Exact Name
        $keywords[] = [
            'keyword' => $originalName,
            'keyword_type' => 'EXACT',
            'priority' => $priority++,
        ];

        $nameStrategy = $this->nameStrategyClassifier->classify($originalName);
        if ($nameStrategy['strategy'] === NameSearchStrategy::PersonLike) {
            $displayName = $this->titleCase($coreName ?: $normalizedName);

            if (! empty($villageName)) {
                $keywords[] = [
                    'keyword' => "{$displayName} {$villageName}",
                    'keyword_type' => 'PERSON_VILLAGE',
                    'priority' => $priority++,
                ];
            }

            if (! empty($districtName)) {
                $keywords[] = [
                    'keyword' => "{$displayName} {$districtName} {$cityName}",
                    'keyword_type' => 'PERSON_DISTRICT_CITY',
                    'priority' => $priority++,
                ];
            }

            $keywords[] = [
                'keyword' => "{$displayName} usaha {$cityName}",
                'keyword_type' => 'PERSON_BUSINESS_CITY',
                'priority' => $priority++,
            ];
            $keywords[] = [
                'keyword' => "{$displayName} toko {$cityName}",
                'keyword_type' => 'PERSON_STORE_CITY',
                'priority' => $priority++,
            ];
        }

        // Tier 2: Core Name (Legal Form Removed)
        if (! empty($coreName) && strcasecmp($coreName, $originalName) !== 0) {
            $keywords[] = [
                'keyword' => ucwords($coreName),
                'keyword_type' => 'CORE',
                'priority' => $priority++,
            ];
        }

        // Tier 3: Core Name + City ("Kota Palu")
        $keywords[] = [
            'keyword' => ucwords($coreName ?: $normalizedName).' '.$cityName,
            'keyword_type' => 'NAME_CITY',
            'priority' => $priority++,
        ];

        // Tier 4: Core Name + Village or District if available
        if (! empty($villageName)) {
            $keywords[] = [
                'keyword' => ucwords($coreName ?: $normalizedName).' '.$villageName,
                'keyword_type' => 'NAME_VILLAGE',
                'priority' => $priority++,
            ];
        } elseif (! empty($districtName)) {
            $keywords[] = [
                'keyword' => ucwords($coreName ?: $normalizedName).' '.$districtName,
                'keyword_type' => 'NAME_DISTRICT',
                'priority' => $priority++,
            ];
        }

        // Tier 5: Abbreviation expansion (e.g. SMPN -> SMP Negeri, SDN -> SD Negeri)
        $expanded = $this->expandKnownAbbreviations($originalName);
        if ($expanded !== $originalName) {
            $keywords[] = [
                'keyword' => $expanded.' '.$cityName,
                'keyword_type' => 'ABBREVIATION_EXPANDED',
                'priority' => $priority++,
            ];
        }

        $uniqueKeywords = [];
        foreach ($keywords as $keyword) {
            $key = mb_strtolower(trim($keyword['keyword']), 'UTF-8');
            if (! isset($uniqueKeywords[$key])) {
                $uniqueKeywords[$key] = $keyword;
            }
        }

        return array_values(array_map(
            static function (array $keyword, int $index): array {
                $keyword['priority'] = $index + 1;

                return $keyword;
            },
            array_values($uniqueKeywords),
            array_keys(array_values($uniqueKeywords)),
        ));
    }

    private function titleCase(string $name): string
    {
        return mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Expand common educational and institution abbreviations safely.
     */
    protected function expandKnownAbbreviations(string $name): string
    {
        $patterns = [
            '/\bsmpn\b/i' => 'SMP Negeri',
            '/\bsdn\b/i' => 'SD Negeri',
            '/\bsman\b/i' => 'SMA Negeri',
            '/\bsmkn\b/i' => 'SMK Negeri',
            '/\btk\b/i' => 'Taman Kanak-Kanak',
            '/\bpaud\b/i' => 'PAUD',
            '/\bpuskesmas\b/i' => 'Pusat Kesehatan Masyarakat',
        ];

        $expanded = $name;
        foreach ($patterns as $pattern => $replacement) {
            $expanded = preg_replace($pattern, $replacement, $expanded);
        }

        return trim($expanded);
    }
}
