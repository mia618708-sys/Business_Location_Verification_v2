<?php

namespace App\Providers\Search;

use App\Contracts\BusinessSearchProvider;
use App\Models\Business;
use App\Models\SearchKeyword;

class ManualSearchProvider implements BusinessSearchProvider
{
    public function key(): string
    {
        return 'manual';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function search(SearchKeyword $keyword, Business $business): array
    {
        // Helper provider: generates helper Google search URL for manual operator flow
        $encodedQuery = urlencode($keyword->keyword);

        return [
            [
                'external_id' => 'manual_helper_'.md5($keyword->keyword),
                'title' => $keyword->keyword,
                'address' => 'Buka link pencarian eksternal untuk verifikasi manual operator',
                'latitude' => null,
                'longitude' => null,
                'url' => "https://www.google.com/maps/search/{$encodedQuery}",
                'category' => 'manual_helper',
                'raw_payload' => [
                    'google_maps_url' => "https://www.google.com/maps/search/{$encodedQuery}",
                    'google_search_url' => "https://www.google.com/search?q={$encodedQuery}",
                ],
            ],
        ];
    }
}
