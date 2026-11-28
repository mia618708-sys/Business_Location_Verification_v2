<?php

namespace App\Contracts;

use App\Models\Business;
use App\Models\SearchKeyword;

interface BusinessSearchProvider
{
    /**
     * Unique key identifier for the provider (e.g. 'fake', 'osm_nominatim', 'browser_assistant', 'manual').
     */
    public function key(): string;

    /**
     * Perform search using the given keyword and business context.
     * Returns an array of candidate location items:
     * [
     *   'external_id' => string|null,
     *   'title' => string,
     *   'address' => string|null,
     *   'latitude' => float|null,
     *   'longitude' => float|null,
     *   'url' => string|null,
     *   'category' => string|null,
     *   'raw_payload' => array|null,
     * ]
     */
    public function search(SearchKeyword $keyword, Business $business): array;

    /**
     * Check if provider service is currently operational.
     */
    public function isAvailable(): bool;
}
