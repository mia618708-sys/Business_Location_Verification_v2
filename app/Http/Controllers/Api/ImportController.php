<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Import\CommitImportAction;
use App\Actions\Import\PreviewImportAction;
use App\Http\Controllers\Controller;
use App\Models\Import;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportController extends Controller
{
    /**
     * List all import batches.
     */
    public function index(): JsonResponse
    {
        $imports = Import::with('user:id,name,email')
            ->withCount('businesses')
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $imports->items(),
            'meta' => [
                'current_page' => $imports->currentPage(),
                'last_page' => $imports->lastPage(),
                'per_page' => $imports->perPage(),
                'total' => $imports->total(),
            ],
        ]);
    }

    /**
     * Upload an Excel/CSV file and initialize import batch.
     */
    public function store(Request $request, PreviewImportAction $previewAction): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,xls', 'max:10240'], // Max 10MB
            'mapping' => ['nullable', 'array'],
        ]);

        $file = $request->file('file');
        $originalFilename = $file->getClientOriginalName();
        $fileHash = hash_file('sha256', $file->getRealPath());
        $storedFilename = 'imports/'.Str::uuid().'.'.$file->getClientOriginalExtension();

        Storage::disk('local')->put($storedFilename, file_get_contents($file->getRealPath()));

        $import = Import::create([
            'original_filename' => $originalFilename,
            'stored_filename' => $storedFilename,
            'file_hash' => $fileHash,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'status' => 'PENDING',
            'uploaded_by' => $request->user()?->id,
            'column_mapping' => $request->input('mapping'),
        ]);

        // Auto-run preview
        $previewedImport = $previewAction->handle($import, $request->input('mapping'));

        AuditLogger::log(
            action: 'IMPORT_UPLOADED',
            entityType: 'Import',
            entityId: $import->id,
            after: ['filename' => $originalFilename, 'total_rows' => $previewedImport->total_rows]
        );

        return response()->json([
            'success' => true,
            'message' => 'File berhasil diunggah dan diproses awal.',
            'data' => $previewedImport,
        ], 201);
    }

    /**
     * Get single import details.
     */
    public function show(Import $import): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $import->load('user:id,name,email'),
        ]);
    }

    /**
     * Get previewed rows for an import batch.
     */
    public function rows(Import $import, Request $request): JsonResponse
    {
        $query = $import->rows();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $rows = $query->orderBy('row_number')->paginate(50);

        return response()->json([
            'success' => true,
            'data' => $rows->items(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    /**
     * Commit valid previewed rows into the database.
     */
    public function commit(Import $import, Request $request, CommitImportAction $commitAction): JsonResponse
    {
        $validated = $request->validate([
            'chunk_size' => [
                'sometimes',
                'integer',
                'min:'.CommitImportAction::MIN_CHUNK_SIZE,
                'max:'.CommitImportAction::MAX_CHUNK_SIZE,
            ],
        ]);
        $chunkSize = $validated['chunk_size'] ?? CommitImportAction::DEFAULT_CHUNK_SIZE;

        if ($import->status === 'CANCELLED') {
            return response()->json([
                'success' => false,
                'message' => 'Batch import yang dibatalkan tidak dapat di-commit.',
            ], 422);
        }

        if ($import->status === 'COMMITTED') {
            $committedCount = $import->businesses()->count();

            return response()->json([
                'success' => true,
                'message' => "Batch import sudah tersimpan dengan {$committedCount} record usaha.",
                'data' => [
                    'import_id' => $import->id,
                    'processed_now' => 0,
                    'committed_count' => $committedCount,
                    'remaining_count' => 0,
                    'total_count' => $committedCount,
                    'progress_percentage' => 100,
                    'complete' => true,
                    'already_committed' => true,
                ],
            ]);
        }

        $progress = $commitAction->handle($import, $chunkSize);
        $message = $progress['complete']
            ? "Berhasil mengimpor {$progress['committed_count']} record usaha ke database."
            : "Commit berjalan: {$progress['committed_count']} dari {$progress['total_count']} record sudah tersimpan.";

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'import_id' => $import->id,
                ...$progress,
                'already_committed' => false,
            ],
        ]);
    }

    /**
     * Cancel an import before commit.
     */
    public function cancel(Import $import): JsonResponse
    {
        if ($import->status === 'COMMITTED') {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat membatalkan import yang sudah ter-commit.',
            ], 422);
        }

        $import->update(['status' => 'CANCELLED']);
        $import->rows()->delete();

        AuditLogger::log(
            action: 'IMPORT_CANCELLED',
            entityType: 'Import',
            entityId: $import->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Import berhasil dibatalkan.',
        ]);
    }
}
