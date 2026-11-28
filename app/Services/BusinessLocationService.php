<?php

namespace App\Services;

use App\Contracts\BusinessSearchProvider;
use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use App\Providers\Search\FakeSearchProvider;
use App\Providers\Search\ManualSearchProvider;
use App\Providers\Search\OsmNominatimProvider;
use Illuminate\Support\Facades\DB;

class BusinessLocationService
{
    protected ScoringEngine $scoringEngine;

    protected KeywordGeneratorService $keywordGenerator;

    protected DuplicateCandidateService $duplicateService;

    protected LocationCandidateSelector $candidateSelector;

    /**
     * Map of available providers.
     *
     * @var array<string, BusinessSearchProvider>
     */
    protected array $providers = [];

    public function __construct(
        ScoringEngine $scoringEngine,
        KeywordGeneratorService $keywordGenerator,
        DuplicateCandidateService $duplicateService,
        LocationCandidateSelector $candidateSelector,
    ) {
        $this->scoringEngine = $scoringEngine;
        $this->keywordGenerator = $keywordGenerator;
        $this->duplicateService = $duplicateService;
        $this->candidateSelector = $candidateSelector;

        // Register default providers
        $this->registerProvider(new FakeSearchProvider);
        $this->registerProvider(new OsmNominatimProvider);
        $this->registerProvider(new ManualSearchProvider);
    }

    public function registerProvider(BusinessSearchProvider $provider): void
    {
        $this->providers[$provider->key()] = $provider;
    }

    /**
     * Run full search pipeline for a single business.
     */
    public function searchBusiness(Business $business, ?string $providerKey = null): array
    {
        $selectedProviderKey = $providerKey ?: config('app.search_provider', 'fake');
        $provider = $this->providers[$selectedProviderKey] ?? $this->providers['fake'];

        // 1. Ensure keywords exist
        if ($business->keywords()->where('is_active', true)->count() === 0) {
            $this->keywordGenerator->generate($business);
        }

        $keywords = $business->keywords()->where('is_active', true)->orderBy('priority')->get();
        $sls = $business->sls;

        $createdResults = [];

        DB::transaction(function () use ($business, $keywords, $provider, $sls, &$createdResults) {
            $business->update(['processing_status' => 'SEARCHING']);

            foreach ($keywords as $keyword) {
                // Check idempotency via request hash
                $requestHash = hash('sha256', $provider->key().':'.$keyword->keyword.':'.$business->id);

                $searchRecord = ExternalSearch::firstOrCreate(
                    ['request_hash' => $requestHash],
                    [
                        'business_id' => $business->id,
                        'provider' => $provider->key(),
                        'keyword_id' => $keyword->id,
                        'query' => $keyword->keyword,
                        'status' => 'PROCESSING',
                        'started_at' => now(),
                    ]
                );

                $rawItems = $provider->search($keyword, $business);

                $searchRecord->update([
                    'status' => count($rawItems) > 0 ? 'COMPLETED' : 'NO_RESULT',
                    'result_count' => count($rawItems),
                    'finished_at' => now(),
                ]);

                foreach ($rawItems as $item) {
                    $candidate = ExternalSearchResult::updateOrCreate(
                        [
                            'business_id' => $business->id,
                            'external_id' => $item['external_id'] ?? null,
                            'provider' => $provider->key(),
                        ],
                        [
                            'external_search_id' => $searchRecord->id,
                            'title' => $item['title'],
                            'address' => $item['address'] ?? null,
                            'latitude' => $item['latitude'] ?? null,
                            'longitude' => $item['longitude'] ?? null,
                            'url' => $item['url'] ?? null,
                            'category' => $item['category'] ?? null,
                            'raw_payload' => $item['raw_payload'] ?? null,
                        ]
                    );

                    // Score candidate
                    $scoreData = $this->scoringEngine->score($business, $candidate, $sls);

                    $candidate->update([
                        'score' => $scoreData['score'],
                        'name_score' => $scoreData['name_score'],
                        'admin_area_score' => $scoreData['admin_area_score'],
                        'distance_score' => $scoreData['distance_score'],
                        'address_score' => $scoreData['address_score'],
                        'category_score' => $scoreData['category_score'],
                        'consensus_score' => $scoreData['consensus_score'],
                        'distance_to_sls_m' => $scoreData['distance_to_sls_m'],
                        'reason_codes' => $scoreData['reason_codes'],
                        'match_status' => $scoreData['match_status'],
                        'scoring_version' => $scoreData['scoring_version'],
                    ]);

                    $createdResults[] = $candidate;
                }
            }

            $selectedCandidate = $this->candidateSelector->applyBestCandidate($business);
            $business->update([
                'processing_status' => $selectedCandidate === null ? 'SEARCH_NOT_FOUND' : 'SEARCH_FOUND',
            ]);
        });

        // 2. Run duplicate scan in background/post-search
        $this->duplicateService->scanForDuplicates($business);

        return $createdResults;
    }
}
