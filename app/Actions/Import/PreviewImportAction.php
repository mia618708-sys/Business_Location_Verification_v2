<?php

namespace App\Actions\Import;

use App\Imports\BusinessRecordSpreadsheetReader;
use App\Models\Business;
use App\Models\Import;
use App\Models\ImportRow;
use App\Services\BusinessNameNormalizer;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class PreviewImportAction
{
    protected BusinessNameNormalizer $normalizer;

    public function __construct(BusinessNameNormalizer $normalizer)
    {
        $this->normalizer = $normalizer;
    }

    /**
     * Preview uploaded file, parse rows, validate required fields, filter blank rows.
     */
    public function handle(Import $import, ?array $customMapping = null): Import
    {
        $mapping = $customMapping ?: $import->column_mapping ?: [
            'nama_usaha' => 'original_name',
            'sls' => 'sls_code',
            'assignment_id' => 'source_identity',
            'idsbr' => 'idsbr',
            'nib' => 'nib',
            'status_keberadaan' => 'original_status',
        ];

        $normalizedMapping = [];
        foreach ($mapping as $sourceColumn => $targetColumn) {
            $normalizedMapping[$this->normalizeHeader((string) $sourceColumn)] = $targetColumn;
        }

        $filePath = Storage::disk('local')->path($import->stored_filename);

        // Read all sheets
        $sheets = Excel::toArray(new BusinessRecordSpreadsheetReader, $filePath);
        $rawRows = $sheets[0] ?? [];
        $sourceIdentityCounts = $this->countSourceIdentities($rawRows);
        $existingSourceIdentities = $this->findExistingSourceIdentities(array_keys($sourceIdentityCounts));

        // Clear previous preview rows if any
        $import->rows()->delete();

        $validCount = 0;
        $errorCount = 0;
        $ignoredCount = 0;
        $warningCount = 0;
        $rowNumber = 1;
        $previewRows = [];
        $timestamp = now();

        foreach ($rawRows as $row) {
            $rowNumber++;

            // 1. Check if row is completely blank (all values null or empty string)
            $nonEmptyValues = array_filter($row, fn ($val) => ! is_null($val) && trim((string) $val) !== '');

            if (empty($nonEmptyValues)) {
                $ignoredCount++;
                $previewRows[] = [
                    'import_id' => $import->id,
                    'row_number' => $rowNumber,
                    'raw_payload' => $this->encodeJson($row),
                    'normalized_payload' => null,
                    'status' => 'IGNORED',
                    'messages' => $this->encodeJson(['Baris kosong terformat diabaikan.']),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];

                $this->insertPreviewRowsWhenFull($previewRows);

                continue;
            }

            // 2. Map fields using precise header lookup
            $mappedData = [];
            foreach ($row as $headerKey => $val) {
                $cleanKey = $this->normalizeHeader((string) $headerKey);
                $stringVal = is_null($val) ? null : trim((string) $val);
                $isMetadataHeader = in_array($cleanKey, [
                    'level2name',
                    'skalausaha',
                    'namakomersial',
                    'kegutama',
                    'assignmentdatemodified',
                    'keb',
                    'jmlusaha',
                    'rn',
                ], true);

                if (isset($normalizedMapping[$cleanKey])) {
                    $mappedData[$normalizedMapping[$cleanKey]] = $stringVal;
                } elseif (! $isMetadataHeader) {
                    if (str_contains($cleanKey, 'petugas')) {
                        $mappedData['officer_name'] = $stringVal;
                    } elseif (str_contains($cleanKey, 'usaha') || $cleanKey === 'nama' || str_contains($cleanKey, 'business')) {
                        $mappedData['original_name'] = $stringVal;
                    } elseif (str_contains($cleanKey, 'code') || str_contains($cleanKey, 'sls') || str_contains($cleanKey, 'identity')) {
                        $mappedData['sls_code'] = $stringVal;
                    } elseif (str_contains($cleanKey, 'status')) {
                        $mappedData['original_status'] = $stringVal;
                    } elseif (str_contains($cleanKey, 'lokasi') || str_contains($cleanKey, 'coordinate') || str_contains($cleanKey, 'gmaps')) {
                        $mappedData['coordinate'] = $stringVal;
                    }
                }

                if ($isMetadataHeader) {
                    $mappedData['metadata'][$cleanKey] = $stringVal;
                }
            }

            // Fallback heuristics
            $nameVal = $mappedData['original_name'] ?? null;
            $codeVal = $mappedData['sls_code'] ?? null;
            $statusVal = $mappedData['original_status'] ?? 'tidak_ditemukan';
            $sourceIdentity = $mappedData['source_identity'] ?? null;

            $messages = [];
            $status = 'VALID';

            if (empty($nameVal)) {
                $status = 'ERROR';
                $messages[] = 'Nama usaha wajib diisi.';
            }

            if (empty($codeVal)) {
                if ($status !== 'ERROR') {
                    $status = 'WARNING';
                }
                $messages[] = 'Code identity / SLS belum terisi.';
            }

            if ($sourceIdentity && (
                ($sourceIdentityCounts[$sourceIdentity] ?? 0) > 1
                || isset($existingSourceIdentities[$sourceIdentity])
            )) {
                if ($status !== 'ERROR') {
                    $status = 'WARNING';
                }
                $messages[] = 'Assignment ID terdeteksi duplikat dan akan masuk antrean review.';
            }

            if ($status === 'VALID') {
                $validCount++;
            } elseif ($status === 'WARNING') {
                $validCount++;
                $warningCount++;
            } else {
                $errorCount++;
            }

            $previewRows[] = [
                'import_id' => $import->id,
                'row_number' => $rowNumber,
                'raw_payload' => $this->encodeJson($row),
                'normalized_payload' => $this->encodeJson([
                    'original_name' => $nameVal,
                    'normalized_name' => $nameVal ? $this->normalizer->normalize($nameVal) : null,
                    'sls_code' => $codeVal,
                    'source_identity' => $sourceIdentity,
                    'idsbr' => $mappedData['idsbr'] ?? null,
                    'nib' => $mappedData['nib'] ?? null,
                    'original_status' => $statusVal,
                    'metadata' => [
                        'level_2_name' => $mappedData['metadata']['level2name'] ?? null,
                        'skala_usaha' => $mappedData['metadata']['skalausaha'] ?? null,
                        'nama_komersial' => $mappedData['metadata']['namakomersial'] ?? null,
                        'keg_utama' => $mappedData['metadata']['kegutama'] ?? null,
                        'assignment_date_modified' => $mappedData['metadata']['assignmentdatemodified'] ?? null,
                        'keb' => $mappedData['metadata']['keb'] ?? null,
                        'jml_usaha' => $mappedData['metadata']['jmlusaha'] ?? null,
                        'rn' => $mappedData['metadata']['rn'] ?? null,
                    ],
                ]),
                'status' => $status,
                'messages' => $this->encodeJson($messages),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            $this->insertPreviewRowsWhenFull($previewRows);
        }

        $this->insertPreviewRows($previewRows);

        $import->update([
            'status' => 'PREVIEWED',
            'column_mapping' => $mapping,
            'total_rows' => count($rawRows),
            'processed_rows' => $validCount + $errorCount + $ignoredCount,
            'success_rows' => $validCount,
            'failed_rows' => $errorCount,
            'ignored_rows' => $ignoredCount,
            'warning_rows' => $warningCount,
        ]);

        return $import->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $previewRows
     */
    private function insertPreviewRowsWhenFull(array &$previewRows): void
    {
        if (count($previewRows) >= 500) {
            $this->insertPreviewRows($previewRows);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $previewRows
     */
    private function insertPreviewRows(array &$previewRows): void
    {
        if ($previewRows === []) {
            return;
        }

        ImportRow::insert($previewRows);
        $previewRows = [];
    }

    /**
     * @param  array<mixed>  $value
     */
    private function encodeJson(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR);
    }

    private function normalizeHeader(string $header): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($header))) ?? '';
    }

    private function countSourceIdentities(array $rows): array
    {
        $counts = [];

        foreach ($rows as $row) {
            foreach ($row as $header => $value) {
                if ($this->normalizeHeader((string) $header) !== 'assignmentid') {
                    continue;
                }

                $sourceIdentity = trim((string) $value);
                if ($sourceIdentity !== '') {
                    $counts[$sourceIdentity] = ($counts[$sourceIdentity] ?? 0) + 1;
                }

                break;
            }
        }

        return $counts;
    }

    private function findExistingSourceIdentities(array $sourceIdentities): array
    {
        $existingSourceIdentities = [];

        foreach (array_chunk($sourceIdentities, 500) as $identityChunk) {
            $matches = Business::query()
                ->whereIn('source_identity', $identityChunk)
                ->pluck('source_identity');

            foreach ($matches as $sourceIdentity) {
                $existingSourceIdentities[$sourceIdentity] = true;
            }
        }

        return $existingSourceIdentities;
    }
}
