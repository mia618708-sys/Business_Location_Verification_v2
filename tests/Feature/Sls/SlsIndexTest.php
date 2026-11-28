<?php

namespace Tests\Feature\Sls;

use App\Models\Sls;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_mode_returns_real_master_rows_without_pagination_truncation(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        foreach (range(1, 30) as $index) {
            Sls::create([
                'code' => sprintf('7271010001%06d', $index),
                'district_name' => 'Palu Barat',
                'village_name' => "Kelurahan {$index}",
                'latitude' => -0.89,
                'longitude' => 119.86,
            ]);
        }

        $this->actingAs($user)->getJson('/api/v1/sls?all=true')
            ->assertOk()
            ->assertJsonCount(30, 'data')
            ->assertJsonPath('meta.total', 30);
    }
}
