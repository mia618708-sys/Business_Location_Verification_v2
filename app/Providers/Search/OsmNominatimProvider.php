<?php

namespace App\Providers\Search;

use App\Contracts\BusinessSearchProvider;
use App\Models\Business;
use App\Models\SearchKeyword;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OsmNominatimProvider implements BusinessSearchProvider
{
    public function key(): string
    {
        return 'osm_nominatim';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function search(SearchKeyword $keyword, Business $business): array
    {
        $queryText = $keyword->keyword;

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'PaluBusinessLocationRecovery/1.0 (contact@palu.local)',
            ])
                ->timeout(8)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $queryText,
                    'format' => 'json',
                    'addressdetails' => 1,
                    'limit' => 5,
                    'countrycodes' => 'id',
                ]);

            if (! $response->successful()) {
                return [];
            }

            $items = $response->json();
            $results = [];

            foreach ($items as $item) {
                $lat = isset($item['lat']) ? (float) $item['lat'] : null;
                $lon = isset($item['lon']) ? (float) $item['lon'] : null;

                $results[] = [
                    'external_id' => 'osm_'.($item['place_id'] ?? md5($item['display_name'] ?? '')),
                    'title' => $item['name'] ?? $item['display_name'] ?? $queryText,
                    'address' => $item['display_name'] ?? null,
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'url' => $lat && $lon ? "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lon}#map=17/{$lat}/{$lon}" : null,
                    'category' => $item['type'] ?? $item['class'] ?? 'place',
                    'raw_payload' => $item,
                ];
            }

            return $results;
        } catch (\Throwable $e) {
            Log::warning("OSM search failed for query '{$queryText}': ".$e->getMessage());

            return [];
        }
    }
}
