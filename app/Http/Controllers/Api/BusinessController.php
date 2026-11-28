<?php

namespace App\Http\Controllers\Api;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\AuditLogger;
use App\Services\BusinessNameNormalizer;
use App\Services\BusinessPresenter;
use App\Services\KeywordGeneratorService;
use App\Services\LocationCandidateSelector;
use App\Services\SlsResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    protected BusinessNameNormalizer $normalizer;

    protected KeywordGeneratorService $keywordGenerator;

    protected SlsResolver $slsResolver;

    public function __construct(
        BusinessNameNormalizer $normalizer,
        KeywordGeneratorService $keywordGenerator,
        SlsResolver $slsResolver,
        private LocationCandidateSelector $candidateSelector,
        private BusinessPresenter $businessPresenter,
    ) {
        $this->normalizer = $normalizer;
        $this->keywordGenerator = $keywordGenerator;
        $this->slsResolver = $slsResolver;
    }

    /**
     * Paginated list of businesses with server-side filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Business::with(['sls', 'primaryCandidate.search.keyword'])
            ->orderBy('id', 'asc');

        // Search query filter (matches original_name, normalized_name, or sls_code)
        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('original_name', 'LIKE', "%{$search}%")
                    ->orWhere('normalized_name', 'LIKE', "%{$search}%")
                    ->orWhere('sls_code', 'LIKE', "%{$search}%")
                    ->orWhere('nib', 'LIKE', "%{$search}%");
            });
        }

        // Status filters
        if ($locStatus = $request->input('location_status')) {
            $query->where('location_status', $locStatus);
        }
        if ($dupStatus = $request->input('duplicate_status')) {
            $query->where('duplicate_status', $dupStatus);
        }
        if ($valStatus = $request->input('validation_status')) {
            $query->where('validation_status', $valStatus);
        }
        if ($procStatus = $request->input('processing_status')) {
            $query->where('processing_status', $procStatus);
        }
        if ($slsCode = $request->input('sls_code')) {
            $query->where('sls_code', $slsCode);
        }

        // Scraping attempts filter
        if ($attempts = $request->input('no_coord_attempts')) {
            match ($attempts) {
                '0' => $query->where('scraping_no_coord_attempts', 0),
                '1' => $query->where('scraping_no_coord_attempts', 1),
                '2' => $query->where('scraping_no_coord_attempts', 2),
                'gte3', '3' => $query->where('scraping_no_coord_attempts', '>=', 3),
                'any_failed' => $query->where('scraping_no_coord_attempts', '>', 0),
                default => null,
            };
        }

        // Accuracy / Location confidence filters
        if ($request->filled('min_confidence') && is_numeric($request->input('min_confidence'))) {
            $query->where('location_confidence', '>=', (float) $request->input('min_confidence'));
        }
        if ($request->filled('max_confidence') && is_numeric($request->input('max_confidence'))) {
            $query->where('location_confidence', '<=', (float) $request->input('max_confidence'));
        }
        if ($confRange = $request->input('confidence_range')) {
            match ($confRange) {
                '100' => $query->where('location_confidence', '>=', 99.5),
                '90-99' => $query->where('location_confidence', '>=', 89.5)->where('location_confidence', '<', 99.5),
                '80-89' => $query->where('location_confidence', '>=', 79.5)->where('location_confidence', '<', 89.5),
                '70-79' => $query->where('location_confidence', '>=', 69.5)->where('location_confidence', '<', 79.5),
                '60-69' => $query->where('location_confidence', '>=', 59.5)->where('location_confidence', '<', 69.5),
                '50-60' => $query->where('location_confidence', '>=', 49.5)->where('location_confidence', '<=', 60.5),
                '50-59' => $query->where('location_confidence', '>=', 49.5)->where('location_confidence', '<', 59.5),
                'under50', 'lt50', '0-49', 'lte49' => $query->where('location_confidence', '<', 49.5)->whereNotNull('location_confidence'),
                '0-59', 'lte59' => $query->where('location_confidence', '<', 59.5)->whereNotNull('location_confidence'),
                'gte80' => $query->where('location_confidence', '>=', 79.5),
                'unrated' => $query->whereNull('location_confidence'),
                default => null,
            };
        }

        if ($request->boolean('for_map')) {
            $mapQuery = Business::query()
                ->select([
                    'id', 'original_name', 'normalized_name', 'address', 'normalized_address',
                    'latitude', 'longitude', 'location_status', 'validation_status',
                    'sls_code', 'category', 'district_code',
                ])
                ->whereNotNull('latitude')
                ->whereNotNull('longitude');

            if ($valStatus = $request->input('validation_status')) {
                $mapQuery->where('validation_status', $valStatus);
            }

            if ($search = $request->input('q')) {
                $mapQuery->where(function ($q) use ($search) {
                    $q->where('original_name', 'LIKE', "%{$search}%")
                        ->orWhere('normalized_name', 'LIKE', "%{$search}%")
                        ->orWhere('address', 'LIKE', "%{$search}%")
                        ->orWhere('sls_code', 'LIKE', "%{$search}%");
                });
            }

            $items = $mapQuery->with('sls:code,district_name,village_name')->limit(5000)->get();

            return response()->json([
                'success' => true,
                'data' => $items,
                'meta' => [
                    'total' => $items->count(),
                ],
            ]);
        }

        if ($request->boolean('mapped_only')) {
            $query->where('location_status', LocationStatus::Found->value)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude');
        }

        if ($request->boolean('all') || $request->input('per_page') == -1) {
            $items = $query->limit(5000)->get()
                ->map(fn (Business $business): array => $this->businessPresenter->summary($business));

            return response()->json([
                'success' => true,
                'data' => $items->values(),
                'meta' => [
                    'total' => count($items),
                ],
            ]);
        }

        $perPage = min(1000, max(5, (int) $request->input('per_page', 20)));
        $businesses = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => collect($businesses->items())
                ->map(fn (Business $business): array => $this->businessPresenter->summary($business))
                ->values(),
            'meta' => [
                'current_page' => $businesses->currentPage(),
                'last_page' => $businesses->lastPage(),
                'per_page' => $businesses->perPage(),
                'total' => $businesses->total(),
            ],
        ]);
    }

    /**
     * Get single business detail with keywords, candidates, and verification logs.
     */
    public function show(Business $business): JsonResponse
    {
        $business->load([
            'sls',
            'keywords' => fn ($q) => $q->orderBy('priority'),
            'candidates' => fn ($q) => $q->with('search.keyword')->orderByDesc('score'),
            'primaryCandidate.search.keyword',
            'verifiedAddressVerifier:id,name',
            'verifications.user:id,name',
            'duplicateCandidatesAsSource.candidateBusiness',
            'duplicateCandidatesAsTarget.sourceBusiness',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->businessPresenter->detail($business),
        ]);
    }

    /**
     * Create a new business manually.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'original_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'sls_code' => ['nullable', 'string', 'max:120'],
            'nib' => ['nullable', 'string', 'max:50'],
            'idsbr' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);

        $normalizedName = $this->normalizer->normalize($validated['original_name']);
        $sls = ! empty($validated['sls_code']) ? $this->slsResolver->resolve($validated['sls_code']) : null;

        $latitude = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $longitude = isset($validated['longitude']) ? (float) $validated['longitude'] : null;
        unset($validated['latitude'], $validated['longitude']);

        $business = Business::create(array_merge($validated, [
            'normalized_name' => $normalizedName,
            'sls_id' => $sls?->id,
            'original_status' => 'tidak_ditemukan',
            'processing_status' => 'NEW',
            'location_status' => LocationStatus::Pending,
            'validation_status' => ValidationStatus::Draft,
            'created_by' => $request->user()?->id,
        ]));

        if ($latitude !== null && $longitude !== null) {
            $this->candidateSelector->applyManual(
                $business,
                $latitude,
                $longitude,
                null,
                $request->user()?->id,
            );
        }

        // Generate initial keywords
        $this->keywordGenerator->generate($business);

        AuditLogger::log(
            action: 'BUSINESS_CREATED_MANUAL',
            entityType: 'Business',
            entityId: $business->id,
            after: ['name' => $business->original_name]
        );

        return response()->json([
            'success' => true,
            'message' => 'Data usaha berhasil ditambahkan.',
            'data' => $business->fresh('keywords'),
        ], 201);
    }

    /**
     * Update business record.
     */
    public function update(Request $request, Business $business): JsonResponse
    {
        $validated = $request->validate([
            'original_name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'sls_code' => ['nullable', 'string', 'max:120'],
            'nib' => ['nullable', 'string', 'max:50'],
            'idsbr' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'required_with:longitude,maps_url', 'numeric', 'between:-90,90', 'not_in:0'],
            'longitude' => ['nullable', 'required_with:latitude,maps_url', 'numeric', 'between:-180,180', 'not_in:0'],
            'maps_url' => ['nullable', 'string', 'max:1000'],
        ]);

        $before = $business->only(['original_name', 'address', 'latitude', 'longitude']);

        if (isset($validated['original_name'])) {
            $validated['normalized_name'] = $this->normalizer->normalize($validated['original_name']);
        }

        $hasCoordinateUpdate = array_key_exists('latitude', $validated)
            || array_key_exists('longitude', $validated)
            || ! empty($validated['maps_url']);
        $latitude = $hasCoordinateUpdate ? (float) $validated['latitude'] : null;
        $longitude = $hasCoordinateUpdate ? (float) $validated['longitude'] : null;
        $mapsUrl = $hasCoordinateUpdate ? ($validated['maps_url'] ?? null) : null;
        unset($validated['latitude'], $validated['longitude'], $validated['maps_url']);

        $business->update(array_merge($validated, [
            'updated_by' => $request->user()?->id,
        ]));

        if ($hasCoordinateUpdate) {
            $this->candidateSelector->applyManual(
                $business,
                $latitude,
                $longitude,
                $mapsUrl,
                $request->user()?->id,
            );
        }

        $business->refresh();

        AuditLogger::log(
            action: 'BUSINESS_UPDATED',
            entityType: 'Business',
            entityId: $business->id,
            before: $before,
            after: $business->only(['original_name', 'address', 'latitude', 'longitude'])
        );

        return response()->json([
            'success' => true,
            'message' => 'Data usaha berhasil diperbarui.',
            'data' => $business,
        ]);
    }

    /**
     * Delete a single business record.
     */
    public function destroy(Business $business): JsonResponse
    {
        $id = $business->id;
        $name = $business->original_name;

        $business->delete();

        AuditLogger::log(
            action: 'BUSINESS_DELETED',
            entityType: 'Business',
            entityId: $id,
            before: ['name' => $name]
        );

        return response()->json([
            'success' => true,
            'message' => "Data usaha '{$name}' berhasil dihapus.",
        ]);
    }

    /**
     * Bulk delete business records.
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required_without:all', 'array'],
            'ids.*' => ['integer', 'exists:businesses,id'],
            'all' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['all'])) {
            $count = Business::count();
            Business::query()->delete();

            AuditLogger::log(
                action: 'BUSINESS_ALL_DELETED',
                entityType: 'Business',
                entityId: 0,
                after: ['deleted_count' => $count]
            );

            return response()->json([
                'success' => true,
                'message' => "Seluruh {$count} data usaha berhasil dihapus.",
            ]);
        }

        $ids = $validated['ids'] ?? [];
        $count = Business::whereIn('id', $ids)->delete();

        AuditLogger::log(
            action: 'BUSINESS_BULK_DELETED',
            entityType: 'Business',
            entityId: 0,
            after: ['deleted_count' => $count, 'ids' => $ids]
        );

        return response()->json([
            'success' => true,
            'message' => "Berhasil menghapus {$count} data usaha terpilih.",
        ]);
    }
}
