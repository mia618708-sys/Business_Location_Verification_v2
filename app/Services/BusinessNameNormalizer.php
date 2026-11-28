<?php

namespace App\Services;

class BusinessNameNormalizer
{
    /**
     * Common legal entity and business type prefixes/suffixes to isolate for normalized matching.
     */
    protected array $legalPrefixes = [
        '/\bpt\.?\b/i',
        '/\bcv\.?\b/i',
        '/\bud\.?\b/i',
        '/\bpd\.?\b/i',
        '/\bfa\.?\b/i',
        '/\bkoperasi\b/i',
        '/\byayasan\b/i',
        '/\bperum\b/i',
        '/\btoko\b/i',
        '/\bkios\b/i',
        '/\bwarung\b/i',
        '/\bwr\b/i',
        '/\btk\b/i',
        '/\btk\.\b/i',
        '/\bra\b/i',
        '/\bpaud\b/i',
        '/\bsdn\b/i',
        '/\bsmpn\b/i',
        '/\bsman\b/i',
        '/\bsmkn\b/i',
        '/\bmts\b/i',
        '/\bma\b/i',
        '/\bmi\b/i',
    ];

    /**
     * Normalize a business name string deterministically.
     * Preserves original_name on record; returns clean lowercased form.
     */
    public function normalize(string $name): string
    {
        if (empty($name)) {
            return '';
        }

        // 1. Unicode normalization (NFC)
        if (function_exists('normalizer_normalize')) {
            $normalized = normalizer_normalize($name, \Normalizer::FORM_C) ?: $name;
        } else {
            $normalized = $name;
        }

        // 2. Lowercase / casefold
        $normalized = mb_strtolower($normalized, 'UTF-8');

        // 3. Normalize standard conjunctions '&' -> 'dan'
        $normalized = str_replace('&', ' dan ', $normalized);

        // 4. Remove punctuation (dots, commas, slashes, dashes, quotes)
        $normalized = preg_replace('/[.,\/#!$%\^&\*;:{}=\-_`~()"\']/', ' ', $normalized);

        // 5. Strip trailing legal notations like ", pt" or "/ person"
        $normalized = preg_replace('/\s+pt\s*$/i', '', $normalized);
        $normalized = preg_replace('/\s+cv\s*$/i', '', $normalized);

        // 6. Collapse multiple whitespaces and trim
        $normalized = preg_replace('/\s+/', ' ', $normalized);

        return trim($normalized);
    }

    /**
     * Return core name with all legal prefixes/suffixes removed.
     */
    public function stripLegalForm(string $name): string
    {
        $normalized = $this->normalize($name);

        foreach ($this->legalPrefixes as $pattern) {
            $normalized = preg_replace($pattern, '', $normalized);
        }

        return trim(preg_replace('/\s+/', ' ', $normalized));
    }
}
