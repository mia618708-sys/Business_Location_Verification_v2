<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_businesses_with_pagination(): void
    {
        $user = User::factory()->admin()->create();

        Business::create(['original_name' => 'Usaha Alpha', 'sls_code' => '720701']);
        Business::create(['original_name' => 'Usaha Beta', 'sls_code' => '720702']);

        $response = $this->actingAs($user)->getJson('/api/v1/businesses?per_page=10');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_delete_single_business(): void
    {
        $user = User::factory()->admin()->create();
        $biz = Business::create(['original_name' => 'Usaha Hapus', 'sls_code' => '720701']);

        $response = $this->actingAs($user)->deleteJson("/api/v1/businesses/{$biz->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('businesses', ['id' => $biz->id]);
    }

    public function test_can_bulk_delete_businesses(): void
    {
        $user = User::factory()->admin()->create();
        $biz1 = Business::create(['original_name' => 'Usaha 1', 'sls_code' => '720701']);
        $biz2 = Business::create(['original_name' => 'Usaha 2', 'sls_code' => '720702']);
        $biz3 = Business::create(['original_name' => 'Usaha 3', 'sls_code' => '720703']);

        $response = $this->actingAs($user)->postJson('/api/v1/businesses/bulk-delete', [
            'ids' => [$biz1->id, $biz2->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('businesses', ['id' => $biz1->id]);
        $this->assertSoftDeleted('businesses', ['id' => $biz2->id]);
        $this->assertNotSoftDeleted('businesses', ['id' => $biz3->id]);
    }
}
