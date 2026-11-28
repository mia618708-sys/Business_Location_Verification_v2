<?php

declare(strict_types=1);

namespace App\Actions\Import;

use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\Import;
use App\Models\SearchKeyword;
use App\Services\AuditLogger;
use App\Services\BusinessNameNormalizer;
use App\Services\DuplicateCandidateService;
use App\Services\KeywordGeneratorService;
use App\Services\SlsResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommitImportAction
{
    public const DEFAULT_CHUNK_SIZE = 200;

    public const MIN_CHUNK_SIZE = 200;

    public const MAX_CHUNK_SIZE = 5000;

    private const DATABASE_WRITE_CHUNK_SIZE = 500;

    public function __construct(
        protected BusinessNameNormalizer $normalizer,
        protected SlsResolver $slsResolver,
        protected KeywordGeneratorService $keywordGenerator,
        protected DuplicateCandidateService $duplicateCandidateService
    ) {}

    /**
     * Commit one bounded chunk so a large batch can resume across HTTP requests.
     *
     * @return array{processed_now: int, committed_count: int, remaining_count: int, total_count: int, progress_percentage: int, complete: bool}
     */
    public function handle(Import $import, int $chunkSize = self::DEFAULT_CHUNK_SIZE): array
    {
        return DB::transaction(function () use ($import, $chunkSize): array {
            $lockedImport = Import::query()->whereKey($import->id)->lockForUpdate()->firstOrFail();

            if ($lockedImport->status === 'COMMITTED') {
                return $this->completedProgress($lockedImport);
            }

            if ($lockedImport->status === 'CANCELLED') {
                throw new \LogicException('Batch import yang dibatalkan tidak dapat di-commit.');
            }

            if ($lockedImport->status !== 'COMMITTING') {
                $lockedImport->update(['status' => 'COMMITTING']);
            }

            $timestamp = now();
            $processedNow = 0;

            while ($processedNow < $chunkSize) {
                $rows = $lockedImport->rows()
                    ->whereIn('status', ['VALID', 'WARNING'])
                    ->orderBy('id')
                    ->limit(min(self::DATABASE_WRITE_CHUNK_SIZE, $chunkSize - $processedNow))
                    ->lockForUpdate()
                    ->get();

                if ($rows->isEmpty()) {
                    break;
                }

                $processedInWriteChunk = $this->commitRows($lockedImport, $rows, $timestamp->toDateTimeString());
                $processedNow += $processedInWriteChunk;

                if ($processedInWriteChunk === 0) {
                    break;
                }
            }

            $remainingCount = $lockedImport->rows()->whereIn('status', ['VALID', 'WARNING'])->count();
            $committedCount = $lockedImport->businesses()->count();
            $totalCount = $committedCount + $remainingCount;
            $complete = $remainingCount === 0;

            if ($complete) {
                $lockedImport->update(['status' => 'COMMITTED', 'committed_at' => $timestamp]);
                AuditLogger::log(
                    action: 'IMPORT_COMMITTED',
                    entityType: 'Import',
                    entityId: $lockedImport->id,
                    after: [
                        'filename' => $lockedImport->original_filename,
                        'committed_records' => $committedCount,
                    ],
                    userId: $lockedImport->uploaded_by
                );
            }

            return [
                'processed_now' => $processedNow,
                'committed_count' => $committedCount,
                'remaining_count' => $remainingCount,
                'total_count' => $totalCount,
                'progress_percentage' => $this->progressPercentage($committedCount, $totalCount, $complete),
                'complete' => $complete,
            ];
        });
    }

    private function commitRows(Import $import, iterable $rows, string $timestamp): int
    {
        $businessRows = [];
        $importRowIdsByUuid = [];
        $sourceIdentities = [];

        foreach ($rows as $row) {
            $payload = $row->normalized_payload;
            $originalName = $payload['original_name'] ?? null;

            if (empty($originalName)) {
                continue;
            }

            $slsCode = $payload['sls_code'] ?? null;
            $sourceIdentity = $payload['source_identity'] ?? $slsCode;
            $sls = $this->slsResolver->resolve($slsCode);
            $uuid = (string) Str::uuid();

            $businessRows[] = [
                'uuid' => $uuid,
                'original_name' => $originalName,
                'normalized_name' => $payload['normalized_name'] ?? $this->normalizer->normalize($originalName),
                'sls_code' => $slsCode,
                'sls_id' => $sls?->id,
                'source_identity' => $sourceIdentity,
                'idsbr' => $payload['idsbr'] ?? null,
                'nib' => $payload['nib'] ?? null,
                'original_status' => $payload['original_status'] ?? 'tidak_ditemukan',
                'processing_status' => 'IMPORTED',
                'location_status' => 'PENDING',
                'duplicate_status' => 'NONE',
                'validation_status' => ValidationStatus::Draft,
                'import_id' => $import->id,
                'import_row_number' => $row->row_number,
                'metadata' => $this->encodeJson($payload['metadata'] ?? null),
                'created_by' => $import->uploaded_by,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
            $importRowIdsByUuid[$uuid] = $row->id;

            if ($sourceIdentity) {
                $sourceIdentities[] = $sourceIdentity;
            }
        }

        if ($businessRows === []) {
            return 0;
        }

        Business::insert($businessRows);
        $businesses = Business::query()
            ->with('sls')
            ->whereIn('uuid', array_keys($importRowIdsByUuid))
            ->get()
            ->keyBy('uuid');
        $keywordRows = [];
        $businessIdsByImportRowId = [];

        foreach ($businesses as $uuid => $business) {
            $businessIdsByImportRowId[$importRowIdsByUuid[$uuid]] = $business->id;

            foreach ($this->keywordGenerator->keywordsFor($business) as $keyword) {
                $keywordRows[] = [
                    'business_id' => $business->id,
                    'keyword' => $keyword['keyword'],
                    'keyword_type' => $keyword['keyword_type'],
                    'priority' => $keyword['priority'],
                    'is_active' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }
        }

        foreach (array_chunk($keywordRows, 500) as $keywordChunk) {
            SearchKeyword::insert($keywordChunk);
        }

        $this->markImportRowsCommitted($businessIdsByImportRowId, $timestamp);
        $this->duplicateCandidateService->flagExactSourceIdentityDuplicates($sourceIdentities);

        return count($businessIdsByImportRowId);
    }

    /**
     * @return array{processed_now: int, committed_count: int, remaining_count: int, total_count: int, progress_percentage: int, complete: bool}
     */
    private function completedProgress(Import $import): array
    {
        $committedCount = $import->businesses()->count();

        return [
            'processed_now' => 0,
            'committed_count' => $committedCount,
            'remaining_count' => 0,
            'total_count' => $committedCount,
            'progress_percentage' => 100,
            'complete' => true,
        ];
    }

    private function progressPercentage(int $committedCount, int $totalCount, bool $complete): int
    {
        if ($complete || $totalCount === 0) {
            return 100;
        }

        return (int) floor(($committedCount / $totalCount) * 100);
    }

    private function encodeJson(?array $value): ?string
    {
        return $value === null ? null : json_encode($value, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<int, int>  $businessIdsByImportRowId
     */
    private function markImportRowsCommitted(array $businessIdsByImportRowId, string $timestamp): void
    {
        if ($businessIdsByImportRowId === []) {
            return;
        }

        $caseParts = [];
        $bindings = [];

        foreach ($businessIdsByImportRowId as $importRowId => $businessId) {
            $caseParts[] = 'WHEN ? THEN ?';
            $bindings[] = $importRowId;
            $bindings[] = $businessId;
        }

        $rowIds = array_keys($businessIdsByImportRowId);
        $placeholders = implode(', ', array_fill(0, count($rowIds), '?'));
        $bindings[] = 'COMMITTED';
        $bindings[] = $timestamp;
        array_push($bindings, ...$rowIds);

        DB::update(
            'UPDATE import_rows SET business_id = CASE id '.implode(' ', $caseParts).' END, status = ?, updated_at = ? WHERE id IN ('.$placeholders.')',
            $bindings
        );
    }
}
