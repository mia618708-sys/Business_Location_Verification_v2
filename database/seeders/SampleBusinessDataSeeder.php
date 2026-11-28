<?php

namespace Database\Seeders;

use App\Actions\Import\CommitImportAction;
use App\Actions\Import\PreviewImportAction;
use App\Models\Import;
use App\Models\User;
use App\Services\BusinessLocationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SampleBusinessDataSeeder extends Seeder
{
    /**
     * Seed initial sample data from DRAFT_EXCEL_CONTOH.xlsx.
     */
    public function run(
        PreviewImportAction $previewAction,
        CommitImportAction $commitAction,
        BusinessLocationService $locationService
    ): void {
        $sourcePath = base_path('DOCS/DRAFT_EXCEL_CONTOH.xlsx');
        if (! File::exists($sourcePath)) {
            return;
        }

        $admin = User::first();
        $storedFilename = 'imports/'.Str::uuid().'.xlsx';
        Storage::disk('local')->put($storedFilename, File::get($sourcePath));

        $import = Import::create([
            'original_filename' => 'DRAFT_EXCEL_CONTOH.xlsx',
            'stored_filename' => $storedFilename,
            'file_hash' => hash_file('sha256', $sourcePath),
            'file_size' => File::size($sourcePath),
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'status' => 'PENDING',
            'uploaded_by' => $admin?->id,
        ]);

        $previewAction->handle($import);
        $commitAction->handle($import);
    }
}
