<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Business;
use App\Models\DuplicateCandidate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_scan_processes_a_bounded_chunk_and_returns_resumable_progress(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $firstBusiness = Business::create([
            'original_name' => 'Usaha Alfa',
            'normalized_name' => 'usaha alfa',
        ]);
        Business::create([
            'original_name' => 'Warung Beta',
            'normalized_name' => 'warung beta',
        ]);
        $lastBusiness = Business::create([
            'original_name' => 'Toko Gamma',
            'normalized_name' => 'toko gamma',
        ]);

        $firstChunk = $this->actingAs($user)->postJson('/api/v1/duplicates/scan', [
            'after_id' => 0,
            'chunk_size' => 1,
        ]);

        $firstChunk
            ->assertOk()
            ->assertJsonPath('data.processed_now', 1)
            ->assertJsonPath('data.next_cursor', $firstBusiness->id)
            ->assertJsonPath('data.scanned_count', 1)
            ->assertJsonPath('data.total_businesses', 3)
            ->assertJsonPath('data.progress_percentage', 33)
            ->assertJsonPath('data.complete', false);

        $secondChunk = $this->actingAs($user)->postJson('/api/v1/duplicates/scan', [
            'after_id' => $firstChunk->json('data.next_cursor'),
            'chunk_size' => 1,
        ]);
        $secondChunk
            ->assertOk()
            ->assertJsonPath('data.processed_now', 1)
            ->assertJsonPath('data.scanned_count', 2)
            ->assertJsonPath('data.progress_percentage', 67)
            ->assertJsonPath('data.complete', false);

        $finalChunk = $this->actingAs($user)->postJson('/api/v1/duplicates/scan', [
            'after_id' => $secondChunk->json('data.next_cursor'),
            'chunk_size' => 1,
        ]);
        $finalChunk
            ->assertOk()
            ->assertJsonPath('data.processed_now', 1)
            ->assertJsonPath('data.next_cursor', $lastBusiness->id)
            ->assertJsonPath('data.scanned_count', 3)
            ->assertJsonPath('data.progress_percentage', 100)
            ->assertJsonPath('data.complete', true);
    }

    public function test_rescan_does_not_reopen_a_pair_that_a_reviewer_marked_not_duplicate(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $source = Business::create([
            'original_name' => 'Toko Amanah',
            'normalized_name' => 'toko amanah',
            'sls_code' => '7271011002000400',
            'nib' => '1234567890',
        ]);
        $candidate = Business::create([
            'original_name' => 'Toko Amanah',
            'normalized_name' => 'toko amanah',
            'sls_code' => '7271011002000400',
            'nib' => '1234567890',
        ]);
        $duplicate = DuplicateCandidate::create([
            'source_business_id' => $source->id,
            'candidate_business_id' => $candidate->id,
            'status' => 'NOT_DUPLICATE',
            'total_score' => 60,
        ]);

        $this->actingAs($user)->postJson('/api/v1/duplicates/scan', [
            'after_id' => 0,
            'chunk_size' => 1,
        ])->assertOk();

        $this->assertSame('NOT_DUPLICATE', $duplicate->fresh()->status);
    }
}
