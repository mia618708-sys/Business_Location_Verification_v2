<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SearchBusinessLocationJob;
use App\Models\Business;
use App\Models\ExternalSearchResult;
use App\Services\AuditLogger;
use App\Services\BusinessLocationService;
use App\Services\BusinessPresenter;
use App\Services\CoordinateEvidenceValidator;
use App\Services\GoogleMapsCoordinateParser;
use App\Services\LocationCandidateSelector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LocationController extends Controller
{
    protected BusinessLocationService $locationService;

    public function __construct(
        BusinessLocationService $locationService,
        private LocationCandidateSelector $candidateSelector,
        private CoordinateEvidenceValidator $coordinateEvidenceValidator,
        private GoogleMapsCoordinateParser $googleMapsCoordinateParser,
        private BusinessPresenter $businessPresenter,
    ) {
        $this->locationService = $locationService;
    }

    /**
     * Run immediate search for a single business.
     */
    public function searchSingle(Business $business, Request $request): JsonResponse
    {
        $provider = $request->input('provider');
        $results = $this->locationService->searchBusiness($business, $provider);

        return response()->json([
            'success' => true,
            'message' => 'Pencarian lokasi selesai diproses.',
            'data' => [
                'business' => $this->businessPresenter->detail(
                    $business->fresh(['sls', 'primaryCandidate.search.keyword', 'candidates.search.keyword'])
                ),
                'results_count' => count($results),
            ],
        ]);
    }

    /**
     * Dispatch background queue jobs for batch searching.
     */
    public function batchSearch(Request $request): JsonResponse
    {
        $limit = min(100, max(1, (int) $request->input('limit', 28)));
        $provider = $request->input('provider');

        $businesses = Business::whereIn('location_status', ['PENDING', 'NOT_FOUND'])
            ->limit($limit)
            ->get();

        $dispatched = 0;
        foreach ($businesses as $biz) {
            SearchBusinessLocationJob::dispatch($biz->id, $provider);
            $dispatched++;
        }

        return response()->json([
            'success' => true,
            'message' => "Sebanyak {$dispatched} antrean pencarian lokasi berhasil dikirim ke antrean worker.",
            'data' => [
                'dispatched_count' => $dispatched,
            ],
        ]);
    }

    /**
     * Confirm a specific candidate as the primary verified location.
     */
    public function confirmCandidate(Business $business, ExternalSearchResult $candidate, Request $request): JsonResponse
    {
        if ($candidate->business_id !== $business->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kandidat tidak valid untuk record usaha ini.',
            ], 422);
        }

        $selectedCandidate = $this->candidateSelector->applyCandidate($business, $candidate);
        if ($selectedCandidate === null) {
            return response()->json([
                'success' => false,
                'message' => 'Kandidat tidak memiliki bukti koordinat yang valid.',
            ], 422);
        }

        $business->update(['updated_by' => $request->user()?->id]);

        AuditLogger::log(
            action: 'LOCATION_CANDIDATE_CONFIRMED',
            entityType: 'Business',
            entityId: $business->id,
            after: ['candidate_id' => $candidate->id, 'score' => $candidate->score]
        );

        return response()->json([
            'success' => true,
            'message' => 'Kandidat lokasi berhasil dikonfirmasi.',
            'data' => $this->businessPresenter->summary(
                $business->fresh(['sls', 'primaryCandidate.search.keyword'])
            ),
        ]);
    }

    /**
     * Manually set coordinate or parse pasted Google Maps URL.
     */
    public function setManualLocation(Business $business, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'maps_url' => ['nullable', 'string', 'max:1000'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $lat = $validated['latitude'] ?? null;
        $lng = $validated['longitude'] ?? null;
        $url = $validated['maps_url'] ?? null;

        $placeCoordinates = $this->googleMapsCoordinateParser->parse($url);
        if ($placeCoordinates !== null) {
            $lat = $placeCoordinates['latitude'];
            $lng = $placeCoordinates['longitude'];
        }

        $evidence = $this->coordinateEvidenceValidator->validate(
            $lat === null ? null : (float) $lat,
            $lng === null ? null : (float) $lng,
            'manual',
            $url,
            null,
        );
        if (! $evidence['valid']) {
            throw ValidationException::withMessages([
                'coordinates' => ['Latitude dan longitude lengkap serta valid wajib diberikan.'],
            ]);
        }

        $this->candidateSelector->applyManual(
            $business,
            (float) $lat,
            (float) $lng,
            $url,
            $request->user()?->id,
        );
        if (array_key_exists('address', $validated)) {
            $business->update(['address' => $validated['address']]);
        }

        AuditLogger::log(
            action: 'MANUAL_LOCATION_SET',
            entityType: 'Business',
            entityId: $business->id,
            after: ['lat' => $lat, 'lng' => $lng, 'url' => $url]
        );

        return response()->json([
            'success' => true,
            'message' => 'Lokasi manual berhasil disimpan.',
            'data' => $this->businessPresenter->summary(
                $business->fresh(['sls', 'primaryCandidate.search.keyword'])
            ),
        ]);
    }
}
