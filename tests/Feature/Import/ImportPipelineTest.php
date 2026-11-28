<?php

namespace Tests\Feature\Import;

use App\Enums\ValidationStatus;
use App\Models\Business;
use App\Models\DuplicateCandidate;
use App\Models\Import;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_palu_csv_maps_source_fields_into_business_record(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $csv = implode("\n", [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
            '837a4efc-d4f7-4e3c-995f-5cd34e54045d,PALU,7271011002000400,EVARAMZANA,UMK,,27799502,9123456789,Perdagangan,2026-07-14 08:04:35,00,0. Tidak Ditemukan,1,1',
        ]);

        $response = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('usaha-palu.csv', $csv),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.success_rows', 1);

        $importId = $response->json('data.id');

        $this->actingAs($user)
            ->postJson("/api/v1/imports/{$importId}/commit")
            ->assertOk()
            ->assertJsonPath('data.committed_count', 1);

        $business = Business::query()->sole();

        $this->assertSame('EVARAMZANA', $business->original_name);
        $this->assertSame('837a4efc-d4f7-4e3c-995f-5cd34e54045d', $business->source_identity);
        $this->assertSame('7271011002000400', $business->sls_code);
        $this->assertSame('27799502', $business->idsbr);
        $this->assertSame('9123456789', $business->nib);
        $this->assertSame('0. Tidak Ditemukan', $business->original_status);
        $this->assertSame('UMK', $business->metadata['skala_usaha']);
        $this->assertSame('PALU', $business->metadata['level_2_name']);
        $this->assertSame('2026-07-14 08:04:35', $business->metadata['assignment_date_modified']);
        $this->assertSame(ValidationStatus::Draft, $business->validation_status);
    }

    public function test_repeated_assignment_id_in_csv_is_imported_and_flagged_for_duplicate_review(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $csv = implode("\n", [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
            'same-assignment,PALU,7271011002000400,TOKO SATU,UMK,,27799502,,,2026-07-14 08:04:35,00,0. Tidak Ditemukan,1,1',
            'same-assignment,PALU,7271011002000500,TOKO DUA,UMK,,27799503,,,2026-07-15 08:04:35,00,0. Tidak Ditemukan,1,1',
        ]);

        $response = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('duplikat-palu.csv', $csv),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.success_rows', 2)
            ->assertJsonPath('data.warning_rows', 2);

        $importId = $response->json('data.id');

        $this->actingAs($user)
            ->postJson("/api/v1/imports/{$importId}/commit")
            ->assertOk()
            ->assertJsonPath('data.committed_count', 2);

        $businesses = Business::query()
            ->where('source_identity', 'same-assignment')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $businesses);
        $this->assertSame(['CANDIDATE', 'CANDIDATE'], $businesses->pluck('duplicate_status')->all());

        $duplicate = DuplicateCandidate::query()->sole();

        $this->assertSame($businesses[0]->id, $duplicate->source_business_id);
        $this->assertSame($businesses[1]->id, $duplicate->candidate_business_id);
        $this->assertSame(['source_identity'], $duplicate->matched_fields);
        $this->assertSame(['EXACT_SOURCE_IDENTITY_MATCH'], $duplicate->reasons);
    }

    public function test_assignment_id_from_previous_import_is_warned_and_flagged_as_duplicate(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $existingBusiness = Business::create([
            'original_name' => 'TOKO LAMA',
            'source_identity' => 'existing-assignment',
            'processing_status' => 'IMPORTED',
            'location_status' => 'PENDING',
            'duplicate_status' => 'NONE',
            'validation_status' => ValidationStatus::Draft,
        ]);
        $csv = implode("\n", [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
            'existing-assignment,PALU,7271011002000600,TOKO BARU,UMK,,27799504,,,2026-07-16 08:04:35,00,0. Tidak Ditemukan,1,1',
        ]);

        $response = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('duplikat-antar-batch.csv', $csv),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.success_rows', 1)
            ->assertJsonPath('data.warning_rows', 1);

        $importId = $response->json('data.id');

        $this->actingAs($user)
            ->postJson("/api/v1/imports/{$importId}/commit")
            ->assertOk();

        $businesses = Business::query()
            ->where('source_identity', 'existing-assignment')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $businesses);
        $this->assertSame(['CANDIDATE', 'CANDIDATE'], $businesses->pluck('duplicate_status')->all());

        $duplicate = DuplicateCandidate::query()->sole();

        $this->assertSame($existingBusiness->id, $duplicate->source_business_id);
        $this->assertSame($businesses[1]->id, $duplicate->candidate_business_id);
    }

    public function test_blank_business_name_remains_invalid_when_assignment_id_is_duplicated(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $csv = implode("\n", [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
            'duplicate-with-blank,PALU,7271011002000700,TOKO VALID,UMK,,27799505,,,2026-07-17 08:04:35,00,0. Tidak Ditemukan,1,1',
            'duplicate-with-blank,PALU,7271011002000800,,UMK,,27799506,,,2026-07-18 08:04:35,00,0. Tidak Ditemukan,1,1',
        ]);

        $response = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('nama-kosong.csv', $csv),
        ], ['Accept' => 'application/json']);

        $rowStatuses = Import::query()
            ->findOrFail($response->json('data.id'))
            ->rows()
            ->orderBy('row_number')
            ->pluck('status')
            ->all();

        $this->assertSame(['WARNING', 'ERROR'], $rowStatuses);

        $response->assertCreated()
            ->assertJsonPath('data.success_rows', 1)
            ->assertJsonPath('data.failed_rows', 1)
            ->assertJsonPath('data.warning_rows', 1);
    }

    public function test_large_csv_persists_preview_rows_in_bounded_bulk_inserts(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $lines = [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
        ];

        for ($row = 1; $row <= 1200; $row++) {
            $lines[] = "assignment-{$row},PALU,7271011002000400,USAHA {$row},UMK,,{$row},,,,00,0. Tidak Ditemukan,1,{$row}";
        }

        $importRowInsertQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$importRowInsertQueries): void {
            if (str_contains(mb_strtolower($query->sql), 'insert into "import_rows"')) {
                $importRowInsertQueries++;
            }
        });

        $response = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('usaha-palu-besar.csv', implode("\n", $lines)),
        ], ['Accept' => 'application/json']);

        $response
            ->assertCreated()
            ->assertJsonPath('data.total_rows', 1200)
            ->assertJsonPath('data.success_rows', 1200);

        $this->assertDatabaseCount('import_rows', 1200);
        $this->assertLessThanOrEqual(3, $importRowInsertQueries);
    }

    public function test_large_preview_commit_uses_bounded_database_writes(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $lines = [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
        ];

        for ($row = 1; $row <= 120; $row++) {
            $lines[] = "commit-assignment-{$row},PALU,7271011002000400,USAHA COMMIT {$row},UMK,,{$row},,,,00,0. Tidak Ditemukan,1,{$row}";
        }

        $previewResponse = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('usaha-palu-commit.csv', implode("\n", $lines)),
        ], ['Accept' => 'application/json']);

        $totalQueries = 0;
        $writeQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$totalQueries, &$writeQueries): void {
            $totalQueries++;

            if (preg_match('/^(insert|update|delete)\b/i', trim($query->sql)) === 1) {
                $writeQueries++;
            }
        });

        $commitResponse = $this->actingAs($user)->postJson(
            "/api/v1/imports/{$previewResponse->json('data.id')}/commit"
        );

        $commitResponse
            ->assertOk()
            ->assertJsonPath('data.committed_count', 120);

        $this->assertDatabaseCount('businesses', 120);
        $this->assertDatabaseCount('import_rows', 120);
        $this->assertGreaterThanOrEqual(240, DB::table('search_keywords')->count());
        $this->assertLessThanOrEqual(10, $writeQueries);
        $this->assertLessThanOrEqual(20, $totalQueries);
    }

    public function test_large_commit_returns_persisted_progress_and_resumes_until_complete(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $lines = [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
        ];

        for ($row = 1; $row <= 450; $row++) {
            $lines[] = "resumable-assignment-{$row},PALU,7271011002000400,USAHA RESUME {$row},UMK,,{$row},,,,00,0. Tidak Ditemukan,1,{$row}";
        }

        $previewResponse = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('usaha-resumable.csv', implode("\n", $lines)),
        ], ['Accept' => 'application/json']);
        $importId = $previewResponse->json('data.id');

        $firstChunk = $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit");

        $firstChunk
            ->assertOk()
            ->assertJsonPath('data.processed_now', 200)
            ->assertJsonPath('data.committed_count', 200)
            ->assertJsonPath('data.remaining_count', 250)
            ->assertJsonPath('data.progress_percentage', 44)
            ->assertJsonPath('data.complete', false);
        $this->assertSame('COMMITTING', Import::query()->findOrFail($importId)->status);
        $this->assertDatabaseCount('businesses', 200);
        $this->assertSame(200, Import::query()->findOrFail($importId)->rows()->where('status', 'COMMITTED')->count());

        $secondChunk = $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit");

        $secondChunk
            ->assertOk()
            ->assertJsonPath('data.processed_now', 200)
            ->assertJsonPath('data.committed_count', 400)
            ->assertJsonPath('data.remaining_count', 50)
            ->assertJsonPath('data.progress_percentage', 88)
            ->assertJsonPath('data.complete', false);

        $finalChunk = $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit");

        $finalChunk
            ->assertOk()
            ->assertJsonPath('data.processed_now', 50)
            ->assertJsonPath('data.committed_count', 450)
            ->assertJsonPath('data.remaining_count', 0)
            ->assertJsonPath('data.progress_percentage', 100)
            ->assertJsonPath('data.complete', true);
        $this->assertSame('COMMITTED', Import::query()->findOrFail($importId)->status);
        $this->assertDatabaseCount('businesses', 450);
        $this->assertSame(450, Import::query()->findOrFail($importId)->rows()->where('status', 'COMMITTED')->count());
    }

    public function test_commit_accepts_a_custom_chunk_size_up_to_the_safe_configured_limit(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $lines = [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
        ];

        for ($row = 1; $row <= 5001; $row++) {
            $lines[] = "custom-chunk-{$row},PALU,7271011002000400,USAHA CUSTOM {$row},UMK,,{$row},,,,00,0. Tidak Ditemukan,1,{$row}";
        }

        $previewResponse = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('usaha-custom-chunk.csv', implode("\n", $lines)),
        ], ['Accept' => 'application/json']);
        $importId = $previewResponse->json('data.id');

        $response = $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit", [
            'chunk_size' => 5000,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.processed_now', 5000)
            ->assertJsonPath('data.committed_count', 5000)
            ->assertJsonPath('data.remaining_count', 1)
            ->assertJsonPath('data.total_count', 5001)
            ->assertJsonPath('data.progress_percentage', 99)
            ->assertJsonPath('data.complete', false);
        $this->assertSame('COMMITTING', Import::query()->findOrFail($importId)->status);
        $this->assertDatabaseCount('businesses', 5000);
    }

    public function test_commit_rejects_a_chunk_size_above_5000_without_writing_data(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $csv = implode("\n", [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
            'invalid-chunk,PALU,7271011002000400,USAHA INVALID CHUNK,UMK,,1,,,,00,0. Tidak Ditemukan,1,1',
        ]);
        $previewResponse = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('usaha-invalid-chunk.csv', $csv),
        ], ['Accept' => 'application/json']);
        $importId = $previewResponse->json('data.id');

        $response = $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit", [
            'chunk_size' => 5001,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('chunk_size');
        $this->assertSame('PREVIEWED', Import::query()->findOrFail($importId)->status);
        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_repeated_commit_returns_success_without_creating_duplicate_businesses(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        $csv = implode("\n", [
            'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn',
            'idempotent-assignment,PALU,7271011002000400,USAHA IDEMPOTEN,UMK,,27799502,,,2026-08-28 09:00:00,00,0. Tidak Ditemukan,1,1',
        ]);

        $previewResponse = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => UploadedFile::fake()->createWithContent('usaha-idempoten.csv', $csv),
        ], ['Accept' => 'application/json']);
        $importId = $previewResponse->json('data.id');

        $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit")->assertOk();
        $repeatedCommitResponse = $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit");

        $repeatedCommitResponse
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.committed_count', 1)
            ->assertJsonPath('data.already_committed', true);
        $this->assertDatabaseCount('businesses', 1);
        $this->assertDatabaseHas('businesses', [
            'import_id' => $importId,
            'source_identity' => 'idempotent-assignment',
        ]);
    }

    public function test_sample_excel_imports_exactly_28_valid_records_and_ignores_blank_rows(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        $fixturePath = base_path('DOCS/DRAFT_EXCEL_CONTOH.xlsx');
        $this->assertFileExists($fixturePath);

        $uploadedFile = new UploadedFile(
            $fixturePath,
            'DRAFT_EXCEL_CONTOH.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($user)->post('/api/v1/imports', [
            'file' => $uploadedFile,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.success_rows', 28);

        $importId = $response->json('data.id');
        $import = Import::findOrFail($importId);

        $this->assertEquals(28, $import->success_rows);
        $this->assertGreaterThan(0, $import->ignored_rows); // Blank rows filtered

        // Commit import
        $commitResponse = $this->actingAs($user)->postJson("/api/v1/imports/{$importId}/commit");

        $commitResponse->assertStatus(200)
            ->assertJsonPath('data.committed_count', 28);

        // Verify businesses created in database
        $this->assertEquals(28, Business::count());

        // Verify duplicates by name remain as distinct records with distinct SLS
        $misbahRecords = Business::where('original_name', 'TK AL-MISBAH MELATI')->get();
        $this->assertGreaterThanOrEqual(2, $misbahRecords->count());
        $this->assertNotEquals($misbahRecords[0]->sls_code, $misbahRecords[1]->sls_code);

        // Verify generated keywords exist
        $firstBiz = Business::first();
        $this->assertGreaterThan(0, $firstBiz->keywords()->count());
    }
}
