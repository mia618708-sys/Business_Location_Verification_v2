<?php

namespace App\Services;

class AddressNormalizer
{
    /**
     * Standard abbreviations mapping for Indonesian addresses.
     */
    protected array $replacements = [
        '/\bjl\.?\b/i' => 'jalan',
        '/\bjln\.?\b/i' => 'jalan',
        '/\bgg\.?\b/i' => 'gang',
        '/\bkomp\.?\b/i' => 'komplek',
        '/\bkel\.?\b/i' => 'kelurahan',
        '/\bkec\.?\b/i' => 'kecamatan',
        '/\bkab\.?\b/i' => 'kabupaten',
        '/\bprov\.?\b/i' => 'provinsi',
        '/\bds\.?\b/i' => 'desa',
        '/\bno\.?\b/i' => 'nomor',
    ];

    /**
     * Normalize an address string into canonical form.
     */
    public function normalize(?string $address): ?string
    {
        if (empty($address)) {
            return null;
        }

        $normalized = mb_strtolower(trim($address), 'UTF-8');

        // Replace common abbreviations
        foreach ($this->replacements as $pattern => $replacement) {
            $normalized = preg_replace($pattern, $replacement, $normalized);
        }

        // Clean punctuation
        $normalized = preg_replace('/[.,\/#!$%\^&\*;:{}=\-_`~()"\']/', ' ', $normalized);

        // Collapse multiple spaces
        $normalized = preg_replace('/\s+/', ' ', $normalized);

        return trim($normalized);
    }
}
