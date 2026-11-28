<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchAssistant\IngestSearchObservationRequest;
use App\Models\Business;
use App\Models\ExternalSearch;
use App\Models\ExternalSearchResult;
use App\Services\AuditLogger;
use App\Services\BusinessPresenter;
use App\Services\DuplicateCandidateService;
use App\Services\GoogleMapsCoordinateParser;
use App\Services\LocationCandidateSelector;
use App\Services\ScoringEngine;
use App\Services\ScrapingWorkerHeartbeatService;
use App\Services\SearchAttemptService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class SearchAssistantBridgeController extends Controller
{
    protected ScoringEngine $scoringEngine;

    protected DuplicateCandidateService $duplicateService;

    protected LocationCandidateSelector $candidateSelector;

    public function __construct(
        ScoringEngine $scoringEngine,
        DuplicateCandidateService $duplicateService,
        LocationCandidateSelector $candidateSelector,
        private BusinessPresenter $businessPresenter,
        private SearchAttemptService $searchAttemptService,
        private ScrapingWorkerHeartbeatService $workerHeartbeats,
    ) {
        $this->scoringEngine = $scoringEngine;
        $this->duplicateService = $duplicateService;
        $this->candidateSelector = $candidateSelector;
    }

    /**
     * Get search queue for the Browser Extension / Scraper Helper.
     */
    /** Lock duration in minutes before an item is considered abandoned and re-claimable. */
    private const LOCK_EXPIRE_MINUTES = 30;

    /** Number of "no coordinate found" failures before permanently labelling a business NOT_FOUND. */
    private const NO_COORD_THRESHOLD = 3;

    /**
     * Preview unmapped search queue for the Web Dashboard (read-only, no claim).
     */
    public function previewQueue(Request $request): JsonResponse
    {
        $limit = min(100, max(1, (int) $request->input('limit', 20)));

        $query = Business::where(function ($q) {
            $q->whereIn('location_status', ['PENDING', 'NOT_FOUND'])
                ->orWhereNull('latitude')
                ->orWhereNull('longitude');
        });

        $totalUnmapped = (clone $query)->count();

        $businesses = $query->orderBy('id')
            ->limit($limit)
            ->get(['id', 'original_name', 'normalized_name', 'sls_code', 'address', 'latitude', 'longitude', 'location_status']);

        $activeWorkers = $this->workerHeartbeats->activeWorkerIds()->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_queue' => $totalUnmapped,
                'total_unmapped_database' => $totalUnmapped,
                'active_workers' => $activeWorkers,
                'items' => $businesses,
            ],
        ]);
    }

    /**
     * Get (and claim) search queue for the Browser Extension / Scraper Helper.
     *
     * Each worker (identified by worker_id) atomically claims a batch of unclaimed items.
     * Items already claimed by another worker within the lock window are skipped.
     * If claim=false, simply returns the worker's currently active batch (for resume).
     */
    public function getQueue(Request $request): JsonResponse
    {
        $limit = min(5000, max(1, (int) $request->input('limit', 2000)));
        // Mode options:
        //   'pending'      = PENDING with 0 coord failures (never scraped)
        //   'no_coord_x1'  = PENDING with exactly 1 coord failure
        //   'no_coord_x2'  = PENDING with exactly 2 coord failures
        //   'no_coord_any' = PENDING with ≥1 coord failures (all partially-tried)
        //   'not_found'    = location_status = NOT_FOUND
        //   'all'          = everything not yet located
        $mode = $request->input('mode', 'all');
        $workerId = (string) $request->input('worker_id', '');
        $claim = $request->boolean('claim', true);

        if (empty($workerId)) {
            return response()->json(['success' => false, 'message' => 'worker_id wajib diisi.'], 422);
        }

        // If the worker is just resuming (claim=false), return their existing active batch
        if (! $claim) {
            return $this->buildQueueResponse($workerId, $limit, false, null, $mode);
        }

        // Atomically claim a batch of unclaimed / expired-lock items
        $expiredCutoff = now()->subMinutes(self::LOCK_EXPIRE_MINUTES);

        $activeWorkerIds = $this->workerHeartbeats->activeWorkerIds()->all();

        $claimedIds = DB::transaction(function () use ($workerId, $limit, $mode, $expiredCutoff, $activeWorkerIds) {
            // Step 1: Release ALL existing locks for this worker so we get a clean,
            // mode-specific batch. Without this, the old batch would bleed through.
            Business::where('scraping_locked_by', $workerId)->update([
                'scraping_locked_by' => null,
                'scraping_locked_at' => null,
                'scraping_attempt_id' => null,
                'scraping_attempt_expires_at' => null,
            ]);

            // Step 2: Claim new items matching the requested mode
            $ids = Business::lockForUpdate()
                ->when($mode === 'pending', fn ($q) => $q
                    ->where('location_status', 'PENDING')
                    ->where('scraping_no_coord_attempts', 0))
                ->when($mode === 'no_coord_x1', fn ($q) => $q
                    ->where('location_status', 'PENDING')
                    ->where('scraping_no_coord_attempts', 1))
                ->when($mode === 'no_coord_x2', fn ($q) => $q
                    ->where('location_status', 'PENDING')
                    ->where('scraping_no_coord_attempts', 2))
                ->when($mode === 'no_coord_any', fn ($q) => $q
                    ->where('location_status', 'PENDING')
                    ->where('scraping_no_coord_attempts', '>=', 1))
                ->when($mode === 'not_found', fn ($q) => $q->where('location_status', 'NOT_FOUND'))
                ->when($mode === 'all', fn ($q) => $q->where(function ($q) {
                    $q->whereIn('location_status', ['PENDING', 'NOT_FOUND'])
                        ->orWhereNull('latitude')
                        ->orWhereNull('longitude');
                }))
                ->where(function ($q) use ($expiredCutoff, $activeWorkerIds) {
                    // Only truly unclaimed or stale-locked items
                    // (this worker's locks were just released above)
                    $q->whereNull('scraping_locked_by')
                        ->orWhere(function ($staleQuery) use ($expiredCutoff, $activeWorkerIds) {
                            $staleQuery->where('scraping_locked_at', '<', $expiredCutoff);

                            if ($activeWorkerIds !== []) {
                                $staleQuery->whereNotIn('scraping_locked_by', $activeWorkerIds);
                            }
                        });
                })
                ->orderBy('id')
                ->limit($limit)
                ->pluck('id');

            if ($ids->isEmpty()) {
                return collect();
            }

            Business::whereIn('id', $ids)->get()->each(
                fn (Business $business) => $this->searchAttemptService->issue($business, $workerId),
            );

            return $ids;
        });

        // Pass the explicit claimed array (even if empty) and mode so buildQueueResponse
        // knows this was a fresh claim — empty array ≠ resume mode (null).
        return $this->buildQueueResponse($workerId, $limit, true, $claimedIds->toArray(), $mode);
    }

    /**
     * Return the currently active (claimed) batch for a given worker without re-claiming.
     * Used by the extension to resume after a crash/reconnect.
     */
    public function myBatch(Request $request): JsonResponse
    {
        $workerId = (string) $request->input('worker_id', '');

        if (empty($workerId)) {
            return response()->json(['success' => false, 'message' => 'worker_id wajib diisi.'], 422);
        }

        return $this->buildQueueResponse($workerId, 5000, false);
    }

    /**
     * Release the scraping lock on specific items (called when user presses Stop).
     * Released items become immediately available for other workers to claim.
     */
    public function releaseLock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'worker_id' => ['required', 'string'],
            'business_ids' => ['sometimes', 'array'],
            'business_ids.*' => ['integer'],
        ]);

        $workerId = $validated['worker_id'];

        $query = Business::where('scraping_locked_by', $workerId);

        if (! empty($validated['business_ids'])) {
            $query->whereIn('id', $validated['business_ids']);
        }

        $released = $query->update([
            'scraping_attempt_id' => null,
            'scraping_attempt_expires_at' => null,
            'scraping_locked_by' => null,
            'scraping_locked_at' => null,
        ]);

        $this->workerHeartbeats->markStopped($workerId);

        return response()->json([
            'success' => true,
            'message' => "Lock dilepas untuk {$released} item.",
            'data' => ['released_count' => $released],
        ]);
    }

    /**
     * Report that a coordinate pin was not found on Google Maps for a given business.
     *
     * Increments scraping_no_coord_attempts. When the threshold (3) is reached the business
     * is automatically labelled NOT_FOUND and its scraping lock is released.
     */
    public function reportNoCoord(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'worker_id' => ['required', 'string'],
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'attempt_id' => ['required', 'uuid'],
            'extension_version' => ['required', 'string'],
        ]);

        /** @var Business $business */
        $business = Business::findOrFail($validated['business_id']);
        $this->searchAttemptService->assertCurrent(
            $business,
            $validated['worker_id'],
            $validated['attempt_id'],
            $validated['extension_version'],
        );

        $newAttempts = $business->scraping_no_coord_attempts + 1;
        $threshold = config('scraping.no_coordinate_threshold');
        $thresholdReached = $newAttempts >= $threshold;

        $updateData = [
            'scraping_no_coord_attempts' => $newAttempts,
            // Always release lock so this item can be re-tried by other workers
            'scraping_locked_by' => null,
            'scraping_locked_at' => null,
            'scraping_attempt_id' => null,
            'scraping_attempt_expires_at' => null,
        ];

        if ($thresholdReached) {
            // Permanently label as NOT_FOUND after hitting the threshold
            $updateData['location_status'] = 'NOT_FOUND';
            $updateData['processing_status'] = 'SEARCH_NOT_FOUND';
        }

        $business->update($updateData);

        AuditLogger::log(
            action: 'SCRAPER_NO_COORD_REPORTED',
            entityType: 'Business',
            entityId: $business->id,
            after: [
                'attempts' => $newAttempts,
                'threshold_reached' => $thresholdReached,
                'worker_id' => $validated['worker_id'],
            ]
        );

        return response()->json([
            'success' => true,
            'data' => [
                'business_id' => $business->id,
                'attempts' => $newAttempts,
                'threshold' => $threshold,
                'threshold_reached' => $thresholdReached,
                'message' => $thresholdReached
                    ? "Usaha #{$business->id} dilabeli NOT_FOUND setelah {$newAttempts}x percobaan tanpa koordinat."
                    : "Percobaan ke-{$newAttempts}: koordinat tidak ditemukan. Masih bisa diulang.",
            ],
        ]);
    }

    /**
     * List all active scraping workers with their lock stats and pending commands.
     */
    public function workers(Request $request): JsonResponse
    {
        $heartbeats = $this->workerHeartbeats->active();
        $workerIds = $heartbeats
            ->pluck('metadata')
            ->map(fn (array $metadata): ?string => $metadata['worker_id'] ?? null)
            ->filter()
            ->values();

        $workerStats = Business::whereIn('scraping_locked_by', $workerIds)
            ->selectRaw('scraping_locked_by, count(*) as batch_size, min(scraping_locked_at) as first_locked_at, max(scraping_locked_at) as last_locked_at')
            ->groupBy('scraping_locked_by')
            ->get()
            ->keyBy('scraping_locked_by');

        $data = $heartbeats->map(function ($heartbeat) use ($workerStats) {
            $metadata = $heartbeat->metadata ?? [];
            $workerId = (string) $metadata['worker_id'];
            $stats = $workerStats->get($workerId);
            $firstLocked = $stats?->first_locked_at !== null
                ? Carbon::parse($stats->first_locked_at)
                : Carbon::parse($metadata['started_at'] ?? $heartbeat->last_run_at);
            $heartbeatExpiresAt = $heartbeat->last_run_at->copy()->addSeconds($this->workerHeartbeats->liveWindowSeconds());
            $pendingCommand = Cache::get("worker_cmd_{$workerId}");

            return [
                'worker_id' => $workerId,
                'batch_size' => (int) ($stats?->batch_size ?? 0),
                'locked_at' => $firstLocked->toIso8601String(),
                'heartbeat_at' => $heartbeat->last_run_at->toIso8601String(),
                'heartbeat_expires_at' => $heartbeatExpiresAt->toIso8601String(),
                'heartbeat_expires_in_seconds' => max(0, (int) now()->diffInSeconds($heartbeatExpiresAt, false)),
                'pending_command' => $pendingCommand,
                'worker_state' => $metadata['state'] ?? 'unknown',
                'operator_name' => $metadata['operator_name'] ?? null,
                'operator_email' => $metadata['operator_email'] ?? null,
                'device_id' => $metadata['device_id'] ?? null,
                'device_name' => $metadata['device_name'] ?? null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Inspect list of businesses currently claimed by a specific worker.
     */
    public function workerBatch(Request $request, ?string $workerId = null): JsonResponse
    {
        $targetWorkerId = $workerId ?: (string) ($request->route('workerId') ?? $request->input('worker_id', ''));

        if (empty($targetWorkerId)) {
            return response()->json(['success' => false, 'message' => 'worker_id wajib diisi.'], 422);
        }

        $limit = min(500, max(1, (int) $request->input('limit', 100)));

        $businesses = Business::where('scraping_locked_by', $targetWorkerId)
            ->with(['keywords' => fn ($q) => $q->where('is_active', true)->orderBy('priority')])
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'original_name', 'normalized_name', 'sls_code', 'address', 'latitude', 'longitude', 'location_status', 'scraping_no_coord_attempts', 'scraping_locked_at']);

        $totalCount = Business::where('scraping_locked_by', $targetWorkerId)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'worker_id' => $targetWorkerId,
                'total_claimed' => $totalCount,
                'items' => $businesses->map(fn ($b) => [
                    'id' => $b->id,
                    'name' => $b->original_name,
                    'address' => $b->address,
                    'sls_code' => $b->sls_code,
                    'location_status' => $b->location_status?->value ?? $b->location_status,
                    'no_coord_attempts' => $b->scraping_no_coord_attempts ?? 0,
                    'locked_at' => $b->scraping_locked_at ? Carbon::parse($b->scraping_locked_at)->toIso8601String() : null,
                    'queries' => $b->keywords->pluck('keyword')->all() ?: [$b->original_name],
                ]),
            ],
        ]);
    }

    /**
     * Send remote control command to a worker (pause, resume, stop, cut).
     */
    public function sendWorkerCommand(Request $request, ?string $workerId = null): JsonResponse
    {
        $targetWorkerId = $workerId ?: (string) ($request->route('workerId') ?? $request->input('worker_id', ''));

        if (empty($targetWorkerId)) {
            return response()->json(['success' => false, 'message' => 'worker_id wajib diisi.'], 422);
        }

        $validated = $request->validate([
            'command' => ['required', 'string', 'in:pause,resume,stop,cut'],
        ]);

        $command = $validated['command'];

        // Store command in cache for the extension to pick up (valid for 5 minutes)
        Cache::put("worker_cmd_{$targetWorkerId}", $command, now()->addMinutes(5));

        // If 'cut' command, immediately release all locks in database as well
        $releasedCount = 0;
        if ($command === 'cut') {
            $releasedCount = Business::where('scraping_locked_by', $targetWorkerId)->update([
                'scraping_locked_by' => null,
                'scraping_locked_at' => null,
            ]);
            $this->workerHeartbeats->markStopped($targetWorkerId);
        }

        AuditLogger::log(
            action: 'SCRAPER_WORKER_COMMAND_SENT',
            entityType: 'Worker',
            entityId: 0,
            after: [
                'worker_id' => $targetWorkerId,
                'command' => $command,
                'released_locks' => $releasedCount,
                'admin_id' => $request->user()?->id,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Perintah '{$command}' berhasil dikirim ke {$targetWorkerId}.".($command === 'cut' ? " ({$releasedCount} lock langsung dilepas)" : ''),
            'data' => [
                'worker_id' => $targetWorkerId,
                'command' => $command,
                'released_locks' => $releasedCount,
            ],
        ]);
    }

    /**
     * Extension endpoint to poll for remote commands sent by admin.
     */
    public function pollCommand(Request $request): JsonResponse
    {
        $workerId = (string) $request->input('worker_id', '');

        if (empty($workerId)) {
            return response()->json(['success' => false, 'message' => 'worker_id wajib diisi.'], 422);
        }

        // Extension reports its current live state on every poll.
        $reportedState = $request->input('state');
        if (in_array($reportedState, ['ready', 'running', 'paused', 'stopped'], true)) {
            $accessToken = $request->user()?->currentAccessToken();
            $this->workerHeartbeats->record(
                $workerId,
                $reportedState,
                $request->user(),
                $accessToken instanceof PersonalAccessToken ? $accessToken : null,
            );
        }

        $command = Cache::pull("worker_cmd_{$workerId}");

        return response()->json([
            'success' => true,
            'data' => [
                'worker_id' => $workerId,
                'command' => $command,
            ],
        ]);
    }

    /**
     * Build the standardised queue response from a worker's active batch.
     *
     * @param  array|null  $claimedIds  null = resume mode (return current locked batch);
     *                                  [] (empty array) = fresh claim but nothing matched;
     *                                  [1,2,...] = fresh claim with these specific IDs.
     */
    private function buildQueueResponse(
        string $workerId,
        int $limit,
        bool $justClaimed,
        ?array $claimedIds = null,
        string $mode = 'all',
    ): JsonResponse {
        // Fresh claim that matched zero items — return an empty batch immediately
        // without falling back to the old (now-released) locked batch.
        if ($justClaimed && $claimedIds !== null && empty($claimedIds)) {
            $modeCount = $this->countForMode($mode);

            $activeWorkers = $this->workerHeartbeats->activeWorkerIds()->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'worker_id' => $workerId,
                    'claimed' => true,
                    'total_queue' => 0,
                    'total_mode_available' => $modeCount,
                    'total_unmapped_database' => $modeCount,
                    'active_workers' => $activeWorkers,
                    'lock_expires_minutes' => self::LOCK_EXPIRE_MINUTES,
                    'items' => [],
                ],
            ]);
        }

        $batchQuery = Business::with(['keywords' => fn ($q) => $q->where('is_active', true)->orderBy('priority')])
            ->where('scraping_locked_by', $workerId)
            ->orderBy('id')
            ->limit($limit);

        // Restrict to explicitly claimed IDs when provided
        if ($claimedIds !== null && ! empty($claimedIds)) {
            $batchQuery->whereIn('id', $claimedIds);
        }

        $businesses = $batchQuery->get(['id', 'original_name', 'normalized_name', 'sls_code', 'address', 'latitude', 'longitude', 'location_status', 'scraping_no_coord_attempts', 'scraping_attempt_id', 'scraping_attempt_expires_at']);

        $queue = [];
        foreach ($businesses as $biz) {
            $kwList = $biz->keywords->pluck('keyword')->toArray();
            if (empty($kwList)) {
                $kwList = [$biz->original_name];
            }

            $queue[] = [
                'business_id' => $biz->id,
                'name' => $biz->original_name,
                'sls_code' => $biz->sls_code,
                'location_status' => $biz->location_status?->value ?? $biz->location_status,
                'no_coord_attempts' => $biz->scraping_no_coord_attempts ?? 0,
                'attempt_id' => $biz->scraping_attempt_id,
                'attempt_expires_at' => $biz->scraping_attempt_expires_at?->toIso8601String(),
                'minimum_extension_version' => config('scraping.minimum_extension_version'),
                'queries' => $kwList,
            ];
        }

        $modeCount = $this->countForMode($mode);

        $activeWorkers = $this->workerHeartbeats->activeWorkerIds()->count();

        return response()->json([
            'success' => true,
            'data' => [
                'worker_id' => $workerId,
                'claimed' => $justClaimed,
                'total_queue' => count($queue),
                'total_mode_available' => $modeCount,
                'total_unmapped_database' => $modeCount,
                'active_workers' => $activeWorkers,
                'lock_expires_minutes' => self::LOCK_EXPIRE_MINUTES,
                'items' => $queue,
            ],
        ]);
    }

    /**
     * Count how many businesses are available for a given scraping mode.
     */
    private function countForMode(string $mode): int
    {
        return match ($mode) {
            'pending' => Business::where('location_status', 'PENDING')
                ->where('scraping_no_coord_attempts', 0)->count(),
            'no_coord_x1' => Business::where('location_status', 'PENDING')
                ->where('scraping_no_coord_attempts', 1)->count(),
            'no_coord_x2' => Business::where('location_status', 'PENDING')
                ->where('scraping_no_coord_attempts', 2)->count(),
            'no_coord_any' => Business::where('location_status', 'PENDING')
                ->where('scraping_no_coord_attempts', '>=', 1)->count(),
            'not_found' => Business::where('location_status', 'NOT_FOUND')->count(),
            default => Business::where(function ($q) {
                $q->whereIn('location_status', ['PENDING', 'NOT_FOUND'])
                    ->orWhereNull('latitude')
                    ->orWhereNull('longitude');
            })->count(),
        };
    }

    /**
     * Ingest search results captured from the operator's Google Maps browser session.
     */
    public function ingest(IngestSearchObservationRequest $request, GoogleMapsCoordinateParser $coordinateParser): JsonResponse
    {
        $validated = $request->validated();

        $business = Business::findOrFail($validated['business_id']);
        $requestHash = hash('sha256', implode('|', [
            $business->id,
            $validated['attempt_id'],
            $validated['query'],
            $validated['results'][0]['url'],
        ]));

        $existingSearch = ExternalSearch::with('results')->where('request_hash', $requestHash)->first();
        if ($existingSearch !== null
            && $existingSearch->results->first()?->raw_payload['worker_id'] === $validated['worker_id']
            && $existingSearch->results->first()?->raw_payload['attempt_id'] === $validated['attempt_id']) {
            return response()->json([
                'success' => true,
                'message' => 'Hasil attempt ini sudah pernah disimpan.',
                'data' => [
                    'business' => $this->businessPresenter->scraperResult($business->fresh(['primaryCandidate.search.keyword'])),
                    'ingested_count' => 0,
                    'idempotent_replay' => true,
                ],
            ]);
        }

        $this->searchAttemptService->assertCurrent(
            $business,
            $validated['worker_id'],
            $validated['attempt_id'],
            $validated['extension_version'],
        );
        $sls = $business->sls;

        $createdCandidates = [];

        DB::transaction(function () use ($business, $validated, $sls, $coordinateParser, $requestHash, &$createdCandidates) {
            $searchRecord = ExternalSearch::create([
                'business_id' => $business->id,
                'provider' => 'browser_assistant',
                'query' => $validated['query'],
                'request_hash' => $requestHash,
                'status' => 'COMPLETED',
                'result_count' => count($validated['results']),
                'started_at' => now(),
                'finished_at' => now(),
            ]);

            foreach ($validated['results'] as $item) {
                $placeCoordinates = $coordinateParser->parse($item['url'] ?? null);
                if ($placeCoordinates !== null) {
                    $item = array_replace($item, $placeCoordinates);
                }

                $candidate = ExternalSearchResult::create([
                    'external_search_id' => $searchRecord->id,
                    'business_id' => $business->id,
                    'provider' => 'browser_assistant',
                    'external_id' => $item['external_id'] ?? 'gmaps_'.md5($item['title'].($item['latitude'] ?? '')),
                    'title' => $item['title'],
                    'address' => $item['address'] ?? null,
                    'latitude' => $item['latitude'] ?? null,
                    'longitude' => $item['longitude'] ?? null,
                    'url' => $item['url'] ?? null,
                    'category' => $item['category'] ?? null,
                    'raw_payload' => array_merge($item, [
                        'attempt_id' => $validated['attempt_id'],
                        'worker_id' => $validated['worker_id'],
                        'extension_version' => $validated['extension_version'],
                        'observation_state' => $validated['observation_state'],
                    ]),
                ]);

                // Run scoring engine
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

                $createdCandidates[] = $candidate;
            }

            $selectedCandidate = $this->candidateSelector->applyBestCandidate($business);
            $business->refresh();
            if ($selectedCandidate !== null) {
                $business->update(['processing_status' => 'SEARCH_FOUND']);
            }
            $this->searchAttemptService->release($business);
        });

        // Scan duplicate candidate cases
        $this->duplicateService->scanForDuplicates($business);

        AuditLogger::log(
            action: 'SCRAPER_INGEST_RECEIVED',
            entityType: 'Business',
            entityId: $business->id,
            after: ['ingested_results' => count($validated['results'])]
        );

        return response()->json([
            'success' => true,
            'message' => 'Hasil pencarian browser berhasil disimpan dan dihitung skornya.',
            'data' => [
                'business' => $this->businessPresenter->scraperResult(
                    $business->fresh(['primaryCandidate.search.keyword'])
                ),
                'ingested_count' => count($createdCandidates),
            ],
        ]);
    }

    /**
     * Return userscript for Tampermonkey / Console helper.
     */
    public function downloadUserscript(Request $request): Response
    {
        $filePath = base_path('extension/palu-maps-extension/content.js');
        $scriptContent = file_exists($filePath) ? file_get_contents($filePath) : '';
        $serverUrl = rtrim($request->getSchemeAndHttpHost(), '/');
        $scriptContent = str_replace('__API_SERVER_URL__', $serverUrl, $scriptContent);

        return response($scriptContent, 200, [
            'Content-Type' => 'application/javascript',
            'Content-Disposition' => 'attachment; filename="palu-maps-scraper.js"',
        ]);
    }

    /**
     * Download Chrome Extension as ZIP package.
     */
    public function downloadExtensionZip(Request $request): BinaryFileResponse|JsonResponse
    {
        $extensionDir = base_path('extension/palu-maps-extension');
        $zipFile = storage_path('app/palu-maps-extension.zip');

        if (! file_exists(dirname($zipFile))) {
            mkdir(dirname($zipFile), 0755, true);
        }

        $serverUrl = rtrim($request->getSchemeAndHttpHost(), '/');

        $zip = new ZipArchive;
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $files = ['manifest.json', 'content.js', 'popup.html', 'popup.js'];
            foreach ($files as $file) {
                $full = $extensionDir.DIRECTORY_SEPARATOR.$file;
                if (file_exists($full)) {
                    $content = file_get_contents($full);
                    $content = str_replace('__API_SERVER_URL__', $serverUrl, $content);
                    $zip->addFromString($file, $content);
                }
            }
            $zip->close();
        }

        return response()->download($zipFile, 'palu-maps-extension.zip', [
            'Content-Type' => 'application/zip',
        ]);
    }
}
