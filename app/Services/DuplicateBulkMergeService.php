<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessMerge;
use App\Models\DuplicateCandidate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DuplicateBulkMergeService
{
    /**
     * @return array{minimum_score: int, eligible_count: int}
     */
    public function summary(int $minimumScore): array
    {
        return [
            'minimum_score' => $minimumScore,
            'eligible_count' => $this->eligibleQuery($minimumScore)->count(),
        ];
    }

    /**
     * @return array{merged_now: int, skipped_now: int, processed_now: int, next_cursor: int, remaining_count: int, complete: bool}
     */
    public function mergeChunk(int $minimumScore, int $afterId, int $chunkSize, User $user): array
    {
        $caseIds = $this->eligibleQuery($minimumScore)
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($chunkSize)
            ->pluck('id');
        $mergedNow = 0;
        $skippedNow = 0;

        foreach ($caseIds as $caseId) {
            if ($this->mergeCase((int) $caseId, $minimumScore, $user)) {
                $mergedNow++;
            } else {
                $skippedNow++;
            }
        }

        $nextCursor = (int) ($caseIds->last() ?? $afterId);
        $complete = ! $this->eligibleQuery($minimumScore)
            ->where('id', '>', $nextCursor)
            ->exists();

        return [
            'merged_now' => $mergedNow,
            'skipped_now' => $skippedNow,
            'processed_now' => $caseIds->count(),
            'next_cursor' => $nextCursor,
            'remaining_count' => $this->eligibleQuery($minimumScore)->count(),
            'complete' => $complete,
        ];
    }

    private function eligibleQuery(int $minimumScore): Builder
    {
        return DuplicateCandidate::query()
            ->where('status', 'PENDING')
            ->where('total_score', '>=', $minimumScore);
    }

    private function mergeCase(int $caseId, int $minimumScore, User $user): bool
    {
        return DB::transaction(function () use ($caseId, $minimumScore, $user): bool {
            $duplicate = DuplicateCandidate::query()->whereKey($caseId)->lockForUpdate()->first();

            if (! $duplicate || $duplicate->status !== 'PENDING' || $duplicate->total_score < $minimumScore) {
                return false;
            }

            $businesses = Business::withTrashed()
                ->whereIn('id', [$duplicate->source_business_id, $duplicate->candidate_business_id])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $canonical = $businesses->get($duplicate->source_business_id);
            $merged = $businesses->get($duplicate->candidate_business_id);

            if (! $canonical || ! $merged || $canonical->trashed() || $merged->trashed()) {
                $duplicate->update(['review_note' => 'Dilewati otomatis: salah satu data usaha sudah tidak aktif.']);

                return false;
            }

            if ($this->hasUnsafeOverlap($duplicate, $minimumScore)) {
                $duplicate->update(['review_note' => 'Dilewati otomatis: pasangan bertumpang tindih dan wajib ditinjau manual.']);

                return false;
            }

            BusinessMerge::create([
                'canonical_business_id' => $canonical->id,
                'merged_business_id' => $merged->id,
                'merge_snapshot' => $merged->toArray(),
                'merged_by' => $user->id,
                'merged_at' => now(),
                'reason' => "Penggabungan massal kandidat dengan skor minimal {$minimumScore}%.",
            ]);
            $merged->update(['duplicate_status' => 'MERGED', 'processing_status' => 'MERGED']);
            $merged->delete();
            $canonical->update(['duplicate_status' => 'CONFIRMED']);
            $duplicate->update([
                'status' => 'MERGED',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_note' => "Digabungkan secara massal ke ID {$canonical->id} dengan batas skor {$minimumScore}%.",
            ]);

            AuditLogger::log(
                action: 'BUSINESS_BULK_MERGED',
                entityType: 'Business',
                entityId: $canonical->id,
                after: [
                    'merged_id' => $merged->id,
                    'canonical_id' => $canonical->id,
                    'duplicate_candidate_id' => $duplicate->id,
                    'minimum_score' => $minimumScore,
                ],
                userId: $user->id,
            );

            return true;
        });
    }

    private function hasUnsafeOverlap(DuplicateCandidate $duplicate, int $minimumScore): bool
    {
        return $this->eligibleQuery($minimumScore)
            ->whereKeyNot($duplicate->id)
            ->where(function (Builder $query) use ($duplicate): void {
                $query
                    ->where('candidate_business_id', $duplicate->source_business_id)
                    ->orWhere('source_business_id', $duplicate->candidate_business_id)
                    ->orWhere('candidate_business_id', $duplicate->candidate_business_id);
            })
            ->exists();
    }
}
