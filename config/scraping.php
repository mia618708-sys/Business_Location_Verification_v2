<?php

return [
    'extension_version' => env('SCRAPING_EXTENSION_VERSION', '2.2.0'),
    'minimum_extension_version' => env('SCRAPING_MINIMUM_EXTENSION_VERSION', '2.0.0'),
    'attempt_ttl_minutes' => (int) env('SCRAPING_ATTEMPT_TTL_MINUTES', 30),
    'no_coordinate_threshold' => (int) env('SCRAPING_NO_COORDINATE_THRESHOLD', 3),
    'automatic_match_threshold' => (float) env('SCRAPING_AUTOMATIC_MATCH_THRESHOLD', 80),
    'review_threshold' => (float) env('SCRAPING_REVIEW_THRESHOLD', 50),
    'scoring_version' => 'v2.0',
];
