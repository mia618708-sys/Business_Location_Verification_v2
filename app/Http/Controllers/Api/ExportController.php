<?php

namespace App\Http\Controllers\Api;

use App\Exports\BusinessesExport;
use App\Http\Controllers\Controller;
use App\Models\Export;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    /**
     * Trigger export generation.
     */
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        $filters = $request->input('filters', []);
        $filename = 'export_businesses_'.date('Ymd_His').'.xlsx';
        $path = 'exports/'.Str::uuid().'_'.$filename;

        // Perform export
        Excel::store(new BusinessesExport($filters), $path, 'local');

        $exportRecord = Export::create([
            'user_id' => $request->user()?->id ?? 1,
            'filename' => $filename,
            'file_path' => $path,
            'status' => 'COMPLETED',
            'filters' => $filters,
            'completed_at' => now(),
        ]);

        AuditLogger::log(
            action: 'EXPORT_GENERATED',
            entityType: 'Export',
            entityId: $exportRecord->id,
            after: ['filename' => $filename]
        );

        $fullPath = Storage::disk('local')->path($path);

        return response()->download($fullPath, $filename);
    }
}
