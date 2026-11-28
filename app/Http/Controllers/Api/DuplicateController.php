<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Duplicates\BulkMergeDuplicatesRequest;
use App\Models\Business;
use App\Models\BusinessMerge;
use App\Models\DuplicateCandidate;
use App\Services\AuditLogger;
use App\Services\DuplicateBulkMergeService;
use App\Services\DuplicateCandidateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DuplicateController extends Controller
{
    /**
     * Paginated list of duplicate candidates.
     */
    public function index(Request $request): JsonResponse
    {
        $query = DuplicateCandidate::with([
            'sourceBusiness:id,original_name,sls_code,address,latitude,longitude',
            'candidateBusiness:id,original_name,sls_code,address,latitude,longitude',
        ])->orderByDesc('total_score');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($request->has('min_score') && $request->input('min_score') !== null && $request->input('min_score') !== '') {
            $query->where('total_score', '>=', (float) $request->input('min_score'));
        }

        if ($request->has('max_score') && $request->input('max_score') !== null && $request->input('max_score') !== '') {
            $query->where('total_score', '<=', (float) $request->input('max_score'));
        }

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('sourceBusiness', function ($b) use ($search) {
                    $b->where('original_name', 'LIKE', "%{$search}%")
                        ->orWhere('sls_code', 'LIKE', "%{$search}%")
                        ->orWhere('address', 'LIKE', "%{$search}%");
                })->orWhereHas('candidateBusiness', function ($b) use ($search) {
                    $b->where('original_name', 'LIKE', "%{$search}%")
                        ->orWhere('sls_code', 'LIKE', "%{$search}%")
                        ->orWhere('address', 'LIKE', "%{$search}%");
                });
            });
        }

        $perPage = min(100, max(5, (int) $request->input('per_page', 20)));
        $cases = $query->paginate($perPage);

        $pendingCount = DuplicateCandidate::where('status', 'PENDING')->count();
        $processedCount = DuplicateCandidate::whereIn('status', ['CONFIRMED_DUPLICATE', 'NOT_DUPLICATE', 'MERGED'])->count();

        return response()->json([
            'success' => true,
            'data' => $cases->items(),
            'meta' => [
                'current_page' => $cases->currentPage(),
                'last_page' => $cases->lastPage(),
                'per_page' => $cases->perPage(),
                'total' => $cases->total(),
                'pending_count' => $pendingCount,
                'processed_count' => $processedCount,
            ],
        ]);
    }

    /**
     * Show single duplicate case with full evidence breakdown.
     */
    public function show(DuplicateCandidate $duplicate): JsonResponse
    {
        $duplicate->load([
            'sourceBusiness.primaryCandidate',
            'candidateBusiness.primaryCandidate',
            'reviewer:id,name',
        ]);

        return response()->json([
            'success' => true,
            'data' => $duplicate,
        ]);
    }

    /**
     * Mark case as confirmed duplicate (without destructive deletion).
     */
    public function confirm(DuplicateCandidate $duplicate, Request $request): JsonResponse
    {
        $duplicate->update([
            'status' => 'CONFIRMED_DUPLICATE',
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
            'review_note' => $request->input('note', 'Dikonfirmasi sebagai duplikat oleh reviewer.'),
        ]);

        $duplicate->sourceBusiness->update(['duplicate_status' => 'CONFIRMED']);
        $duplicate->candidateBusiness->update(['duplicate_status' => 'CONFIRMED']);

        AuditLogger::log(
            action: 'DUPLICATE_CONFIRMED',
            entityType: 'DuplicateCandidate',
            entityId: $duplicate->id,
            after: ['status' => 'CONFIRMED_DUPLICATE']
        );

        return response()->json([
            'success' => true,
            'message' => 'Kasus duplikat berhasil dikonfirmasi.',
            'data' => $duplicate->fresh(),
        ]);
    }

    /**
     * Mark case as not duplicate.
     */
    public function reject(DuplicateCandidate $duplicate, Request $request): JsonResponse
    {
        $duplicate->update([
            'status' => 'NOT_DUPLICATE',
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
            'review_note' => $request->input('note', 'Ditolak: bukan duplikat.'),
        ]);

        $duplicate->sourceBusiness->update(['duplicate_status' => 'NOT_DUPLICATE']);
        $duplicate->candidateBusiness->update(['duplicate_status' => 'NOT_DUPLICATE']);

        AuditLogger::log(
            action: 'DUPLICATE_REJECTED',
            entityType: 'DuplicateCandidate',
            entityId: $duplicate->id,
            after: ['status' => 'NOT_DUPLICATE']
        );

        return response()->json([
            'success' => true,
            'message' => 'Kasus ditandai sebagai bukan duplikat.',
            'data' => $duplicate->fresh(),
        ]);
    }

    /**
     * Merge duplicate record into canonical record with pre-merge snapshot (Supervisor only).
     */
    public function merge(DuplicateCandidate $duplicate, Request $request): JsonResponse
    {
        $user = $request->user();

        $canonicalId = (int) $request->input('canonical_id', $duplicate->source_business_id);
        $mergedId = ($canonicalId === $duplicate->source_business_id) ? $duplicate->candidate_business_id : $duplicate->source_business_id;

        $canonical = Business::findOrFail($canonicalId);
        $merged = Business::findOrFail($mergedId);

        DB::transaction(function () use ($duplicate, $canonical, $merged, $user, $request) {
            // 1. Take full pre-merge snapshot
            $snapshot = $merged->toArray();

            // 2. Create audit merge record
            BusinessMerge::create([
                'canonical_business_id' => $canonical->id,
                'merged_business_id' => $merged->id,
                'merge_snapshot' => $snapshot,
                'merged_by' => $user->id,
                'merged_at' => now(),
                'reason' => $request->input('reason', 'Penggabungan duplikat manual oleh Supervisor.'),
            ]);

            // 3. Update status on records (soft-deactivate the merged one rather than hard delete)
            $merged->update([
                'duplicate_status' => 'MERGED',
                'processing_status' => 'MERGED',
            ]);
            $merged->delete(); // Soft delete

            $canonical->update([
                'duplicate_status' => 'CONFIRMED',
            ]);

            $duplicate->update([
                'status' => 'MERGED',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_note' => "Digabungkan ke ID {$canonical->id}",
            ]);

            AuditLogger::log(
                action: 'BUSINESS_MERGED',
                entityType: 'Business',
                entityId: $canonical->id,
                after: ['merged_id' => $merged->id, 'canonical_id' => $canonical->id]
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Data usaha berhasil digabungkan dengan snapshot riwayat aman.',
            'data' => $canonical->fresh(),
        ]);
    }

    /**
     * Trigger background/instant scan for duplicate pairs.
     */
    public function scan(Request $request, DuplicateCandidateService $service): JsonResponse
    {
        $validated = $request->validate([
            'after_id' => ['sometimes', 'integer', 'min:0'],
            'chunk_size' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $afterId = (int) ($validated['after_id'] ?? 0);
        $chunkSize = (int) ($validated['chunk_size'] ?? 25);
        $totalBusinesses = Business::query()->count();
        $businesses = Business::query()
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($chunkSize)
            ->get();
        $generated = 0;

        foreach ($businesses as $biz) {
            $cases = $service->scanForDuplicates($biz, 50.0);
            $generated += count($cases);
        }

        $nextCursor = (int) ($businesses->last()?->id ?? $afterId);
        $scannedCount = Business::query()->where('id', '<=', $nextCursor)->count();
        $complete = ! Business::query()->where('id', '>', $nextCursor)->exists();
        $progressPercentage = $totalBusinesses === 0
            ? 100
            : (int) round(($scannedCount / $totalBusinesses) * 100);
        $pendingCount = DuplicateCandidate::where('status', 'PENDING')->count();
        $processedCount = DuplicateCandidate::whereIn('status', ['CONFIRMED_DUPLICATE', 'NOT_DUPLICATE', 'MERGED'])->count();

        return response()->json([
            'success' => true,
            'message' => $complete
                ? "Pemindaian duplikasi selesai. Ditemukan {$pendingCount} potensi duplikat."
                : "Pemindaian duplikasi berjalan: {$scannedCount} dari {$totalBusinesses} usaha sudah diperiksa.",
            'data' => [
                'pending_count' => $pendingCount,
                'processed_count' => $processedCount,
                'generated_now' => $generated,
                'processed_now' => $businesses->count(),
                'next_cursor' => $nextCursor,
                'scanned_count' => $scannedCount,
                'total_businesses' => $totalBusinesses,
                'progress_percentage' => $progressPercentage,
                'complete' => $complete,
            ],
        ]);
    }

    /**
     * Get summary count of eligible duplicate pairs by minimum score.
     */
    public function bulkSummary(BulkMergeDuplicatesRequest $request, DuplicateBulkMergeService $service): JsonResponse
    {
        $minimumScore = (int) $request->input('minimum_score', 80);
        $summary = $service->summary($minimumScore);

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }

    /**
     * Execute stepped chunk bulk merge for eligible duplicate pairs.
     */
    public function bulkMerge(BulkMergeDuplicatesRequest $request, DuplicateBulkMergeService $service): JsonResponse
    {
        $minimumScore = (int) $request->input('minimum_score', 80);
        $afterId = (int) $request->input('after_id', 0);
        $chunkSize = (int) $request->input('chunk_size', 10);
        $user = $request->user();

        $result = $service->mergeChunk($minimumScore, $afterId, $chunkSize, $user);

        return response()->json([
            'success' => true,
            'message' => $result['complete']
                ? 'Penggabungan massal selesai diproses.'
                : "Memproses penggabungan massal: {$result['merged_now']} digabung, {$result['skipped_now']} dilewati.",
            'data' => $result,
        ]);
    }
}
