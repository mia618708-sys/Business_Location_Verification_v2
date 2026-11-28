<?php

namespace App\Services;

class VerifiedAddressPrefillService
{
    /**
     * @return array{address: ?string, street: ?string, lane: ?string}
     */
    public function fromAddress(?string $address): array
    {
        $trimmedAddress = trim((string) $address);
        if ($trimmedAddress === '') {
            return [
                'address' => null,
                'street' => null,
                'lane' => null,
            ];
        }

        $segments = preg_split('/\s*,\s*/u', $trimmedAddress) ?: [];
        $street = null;
        $lane = null;

        foreach ($segments as $segment) {
            $trimmedSegment = trim($segment);

            if ($street === null && preg_match('/^(?:jalan|jl\.?)\s+.+$/iu', $trimmedSegment) === 1) {
                $street = $trimmedSegment;
            }

            if ($lane === null && preg_match('/^(?:lorong|lrg\.?|gang|gg\.?)\s+.+$/iu', $trimmedSegment) === 1) {
                $lane = $trimmedSegment;
            }
        }

        return [
            'address' => $trimmedAddress,
            'street' => $street,
            'lane' => $lane,
        ];
    }
}
