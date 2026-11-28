<?php

namespace App\Services;

use App\Models\Sls;
use Illuminate\Database\Eloquent\Collection;

class SlsResolver
{
    /**
     * @var Collection<int, Sls>|null
     */
    private ?Collection $slsRecords = null;

    /**
     * Parse 16-digit BPS SLS Code (PP KK KKK DDD SSSS SS)
     * PP (2) = Provinsi (72 = Sulteng)
     * KK (2) = Kota/Kab (71 = Palu)
     * KKK (3) = Kecamatan (e.g. 031 Mantikulore)
     * DDD (3) = Desa/Kelurahan (e.g. 001 Talise)
     * SSSS (4) = SLS
     * SS (2) = SubSLS
     */
    public function parse16DigitCode(string $rawCode): ?array
    {
        $clean = preg_replace('/[^\d]/', '', $rawCode);

        if (strlen($clean) >= 10) {
            return [
                'province_code' => substr($clean, 0, 2),
                'city_code' => substr($clean, 2, 2),
                'district_code' => substr($clean, 4, 3),
                'village_code' => substr($clean, 7, 3),
                'sls_code' => strlen($clean) >= 14 ? substr($clean, 10, 4) : null,
                'subsls_code' => strlen($clean) >= 16 ? substr($clean, 14, 2) : null,
                'district_prefix' => substr($clean, 0, 7),
                'village_prefix' => substr($clean, 0, 10),
                'full_code' => $clean,
            ];
        }

        return null;
    }

    /**
     * Resolve a raw code string to internal SLS model without altering source code.
     */
    public function resolve(?string $rawCode): ?Sls
    {
        if (empty($rawCode)) {
            return null;
        }

        $cleanCode = trim($rawCode);

        // 1. Direct exact match
        $sls = $this->records()->firstWhere('code', $cleanCode);
        if ($sls) {
            return $sls;
        }

        // 2. Parse 16-digit / 10-digit structure (PP KK KKK DDD SSSS SS)
        $parsed = $this->parse16DigitCode($cleanCode);
        if ($parsed) {
            // Find Kelurahan match by 10-digit prefix (e.g. 7271031001)
            $sls = $this->records()->first(function (Sls $record) use ($parsed): bool {
                return $record->code === $parsed['village_prefix']
                    || $record->village_code === $parsed['village_prefix'];
            });

            if ($sls) {
                return $sls;
            }

            // Find District match by 7-digit prefix (e.g. 7271031)
            $sls = $this->records()->firstWhere('district_code', $parsed['district_prefix']);
            if ($sls) {
                return $sls;
            }
        }

        // 3. Extract 4-digit district/regency code e.g. "7207 - SE26..."
        if (preg_match('/^(\d{4})\b/', $cleanCode, $matches)) {
            $regencyCode = $matches[1];
            $provincePrefix = substr($regencyCode, 0, 2);
            $sls = $this->records()->first(function (Sls $record) use ($provincePrefix, $regencyCode): bool {
                return str_starts_with((string) $record->province_code, $provincePrefix)
                    || str_starts_with((string) $record->city_code, $regencyCode);
            });
            if ($sls) {
                return $sls;
            }
        }

        return null;
    }

    /**
     * @return Collection<int, Sls>
     */
    private function records(): Collection
    {
        return $this->slsRecords ??= Sls::query()->get();
    }
}
