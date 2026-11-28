<?php

namespace App\Providers\Search;

use App\Contracts\BusinessSearchProvider;
use App\Models\Business;
use App\Models\SearchKeyword;

class FakeSearchProvider implements BusinessSearchProvider
{
    public function key(): string
    {
        return 'fake';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function search(SearchKeyword $keyword, Business $business): array
    {
        $text = mb_strtolower($keyword->keyword, 'UTF-8');
        $results = [];

        // Fixture 1: TK AL-MISBAH
        if (str_contains($text, 'al-misbah') || str_contains($text, 'al misbah')) {
            $results[] = [
                'external_id' => 'place_fake_tk_al_misbah_01',
                'title' => 'TK Al-Misbah Melati',
                'address' => 'Jl. Melati No. 12, Kel. Siranindi, Kec. Palu Barat, Kota Palu',
                'latitude' => -0.8917234,
                'longitude' => 119.8707123,
                'url' => 'https://maps.google.com/?q=-0.8917234,119.8707123',
                'category' => 'school',
                'raw_payload' => ['mock' => true, 'source' => 'fixture_tk_al_misbah'],
            ];
        }

        // Fixture 2: SMP Negeri 4 Biau / SMPN
        if (str_contains($text, 'biau') || str_contains($text, 'smp')) {
            $results[] = [
                'external_id' => 'place_fake_smpn_4_biau',
                'title' => 'SMP Negeri 4 Biau',
                'address' => 'Kel. Leok II, Kec. Biau, Kab. Buol',
                'latitude' => 1.1738290,
                'longitude' => 121.4312890,
                'url' => 'https://maps.google.com/?q=1.1738290,121.4312890',
                'category' => 'school',
                'raw_payload' => ['mock' => true, 'source' => 'fixture_smpn_4_biau'],
            ];
        }

        // Fixture 3: Generic fallback in Palu for any other keyword
        if (empty($results)) {
            $results[] = [
                'external_id' => 'place_fake_gen_'.md5($keyword->keyword),
                'title' => ucwords($business->original_name),
                'address' => 'Jl. Sam Ratulangi, Besusu Barat, Kec. Palu Timur, Kota Palu',
                'latitude' => -0.8965000,
                'longitude' => 119.8755000,
                'url' => 'https://maps.google.com/?q=-0.8965000,119.8755000',
                'category' => 'establishment',
                'raw_payload' => ['mock' => true],
            ];
        }

        return $results;
    }
}
