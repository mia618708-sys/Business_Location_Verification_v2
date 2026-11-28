<?php

namespace App\Services;

class SearchSourceRegistry
{
    /**
     * @return array{key: string, label: string, access_mode: string, production_selectable: bool, compliance_note: string}
     */
    public function describe(string $provider): array
    {
        return $this->sources()[$provider] ?? [
            'key' => $provider,
            'label' => 'Sumber Tidak Terdaftar',
            'access_mode' => 'unknown',
            'production_selectable' => false,
            'compliance_note' => 'Sumber harus direview sebelum dapat digunakan di produksi.',
        ];
    }

    /**
     * @return array<string, array{key: string, label: string, access_mode: string, production_selectable: bool, compliance_note: string}>
     */
    private function sources(): array
    {
        return [
            'browser_assistant' => [
                'key' => 'browser_assistant',
                'label' => 'Google Maps — Browser Assistant',
                'access_mode' => 'browser_assisted_capture',
                'production_selectable' => true,
                'compliance_note' => 'Gunakan sesi operator dan patuhi batas serta ketentuan platform.',
            ],
            'osm_nominatim' => [
                'key' => 'osm_nominatim',
                'label' => 'OpenStreetMap — Nominatim',
                'access_mode' => 'open_api',
                'production_selectable' => true,
                'compliance_note' => 'Patuhi kebijakan penggunaan dan rate limit Nominatim.',
            ],
            'manual' => [
                'key' => 'manual',
                'label' => 'Entri Manual Terverifikasi',
                'access_mode' => 'operator_entry',
                'production_selectable' => true,
                'compliance_note' => 'Koordinat harus disertai audit operator.',
            ],
            'fake' => [
                'key' => 'fake',
                'label' => 'Fixture Pengembangan',
                'access_mode' => 'development_fixture',
                'production_selectable' => false,
                'compliance_note' => 'Tidak boleh dipilih sebagai lokasi produksi.',
            ],
        ];
    }
}
