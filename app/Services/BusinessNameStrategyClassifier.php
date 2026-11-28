<?php

namespace App\Services;

use App\Enums\NameSearchStrategy;

class BusinessNameStrategyClassifier
{
    /**
     * @return array{strategy: NameSearchStrategy, reason: string}
     */
    public function classify(string $name): array
    {
        $normalized = mb_strtoupper(trim($name), 'UTF-8');
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($this->containsAny($tokens, ['PT', 'CV', 'UD', 'TBK', 'CO', 'LTD'])) {
            return $this->result(NameSearchStrategy::BusinessLike, 'LEGAL_FORM');
        }

        if ($this->containsAny($tokens, [
            'TOKO', 'KEDAI', 'WARUNG', 'KIOS', 'BENGKEL', 'SALON', 'LAUNDRY',
            'CAFE', 'KAFE', 'RESTO', 'DEPO', 'DEPOT', 'MART', 'SHOP', 'STORE',
        ])) {
            return $this->result(NameSearchStrategy::BusinessLike, 'BUSINESS_TOKEN');
        }

        if ($this->containsAny($tokens, [
            'SD', 'SDN', 'SMP', 'SMPN', 'SMA', 'SMAN', 'SMK', 'SMKN', 'TK',
            'PAUD', 'PUSKESMAS', 'KLINIK', 'MASJID', 'GEREJA', 'SEKOLAH',
        ])) {
            return $this->result(NameSearchStrategy::BusinessLike, 'INSTITUTION_TOKEN');
        }

        if (count($tokens) === 1) {
            return $this->result(NameSearchStrategy::Unknown, 'INSUFFICIENT_PERSON_SIGNAL');
        }

        if (count($tokens) < 2 || count($tokens) > 4
            || collect($tokens)->contains(fn (string $token): bool => preg_match('/^\p{L}+(?:[\'’-]\p{L}+)?$/u', $token) !== 1)) {
            return $this->result(NameSearchStrategy::Unknown, 'NON_PERSON_TOKEN');
        }

        return $this->result(NameSearchStrategy::PersonLike, 'PERSON_NAME_PATTERN');
    }

    /**
     * @param  array<int, string>  $tokens
     * @param  array<int, string>  $needles
     */
    private function containsAny(array $tokens, array $needles): bool
    {
        return array_intersect($tokens, $needles) !== [];
    }

    /**
     * @return array{strategy: NameSearchStrategy, reason: string}
     */
    private function result(NameSearchStrategy $strategy, string $reason): array
    {
        return [
            'strategy' => $strategy,
            'reason' => $reason,
        ];
    }
}
