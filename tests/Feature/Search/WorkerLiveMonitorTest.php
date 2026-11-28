<?php

namespace Tests\Feature\Search;

use App\Models\Business;
use App\Models\SystemHeartbeat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerLiveMonitorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $extensionToken;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();

        // Create paired extension token for extension requests using an operator
        $this->operator = User::factory()->operator()->create([
            'name' => 'Operator Scraper',
            'email' => 'scraper@example.test',
        ]);
        $created = $this->actingAs($this->operator)->postJson('/api/v1/search-assistant/pairings', ['device_name' => 'Test Chrome'])->json('data.code');
        $this->extensionToken = $this->postJson('/api/v1/search-assistant/pairings/exchange', [
            'code' => $created,
            'device_id' => '550e8400-e29b-41d4-a716-446655440001',
            'device_name' => 'Test Chrome',
        ])->json('data.token');

        $this->app['auth']->forgetGuards();
    }

    public function test_workers_list_returns_live_workers_with_operator_and_device(): void
    {
        Business::create([
            'original_name' => 'USAHA 1',
            'scraping_locked_by' => 'worker_alpha',
            'scraping_locked_at' => now()->subMinutes(5),
            'location_status' => 'PENDING',
        ]);
        Business::create([
            'original_name' => 'USAHA 2',
            'scraping_locked_by' => 'worker_alpha',
            'scraping_locked_at' => now()->subMinutes(5),
            'location_status' => 'PENDING',
        ]);
        Business::create([
            'original_name' => 'USAHA 3',
            'scraping_locked_by' => 'worker_beta',
            'scraping_locked_at' => now()->subMinutes(10),
            'location_status' => 'PENDING',
        ]);

        $this->app['auth']->forgetGuards();
        $this->withToken($this->extensionToken)
            ->getJson('/api/v1/search-assistant/poll-command?worker_id=worker_alpha&state=running')
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($this->extensionToken)
            ->getJson('/api/v1/search-assistant/poll-command?worker_id=worker_beta&state=paused')
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $response = $this->actingAs($this->admin)->getJson('/api/v1/search-assistant/workers');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');

        $alpha = collect($response->json('data'))->firstWhere('worker_id', 'worker_alpha');
        $this->assertNotNull($alpha);
        $this->assertSame(2, $alpha['batch_size']);
        $this->assertSame('running', $alpha['worker_state']);
        $this->assertSame('Operator Scraper', $alpha['operator_name']);
        $this->assertSame('scraper@example.test', $alpha['operator_email']);
        $this->assertSame('Test Chrome', $alpha['device_name']);
    }

    public function test_synced_ready_worker_is_reported_as_active(): void
    {
        Business::create([
            'original_name' => 'USAHA SIAP DISCRAPING',
            'scraping_locked_by' => 'worker_ready',
            'scraping_locked_at' => now(),
            'location_status' => 'PENDING',
        ]);

        $this->withToken($this->extensionToken)
            ->getJson('/api/v1/search-assistant/poll-command?worker_id=worker_ready&state=ready')
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $response = $this->actingAs($this->admin)->getJson('/api/v1/search-assistant/workers');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.worker_id', 'worker_ready')
            ->assertJsonPath('data.0.worker_state', 'ready')
            ->assertJsonPath('data.0.batch_size', 1);
    }

    public function test_live_heartbeat_keeps_old_locked_batch_visible(): void
    {
        Business::create([
            'original_name' => 'USAHA LAMA',
            'scraping_locked_by' => 'worker_long_running',
            'scraping_locked_at' => now()->subMinutes(45),
            'location_status' => 'PENDING',
        ]);

        $this->withToken($this->extensionToken)
            ->getJson('/api/v1/search-assistant/poll-command?worker_id=worker_long_running&state=running')
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $response = $this->actingAs($this->admin)->getJson('/api/v1/search-assistant/workers');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.worker_id', 'worker_long_running')
            ->assertJsonPath('data.0.batch_size', 1);
    }

    public function test_recent_lock_without_live_heartbeat_is_not_reported_as_active(): void
    {
        Business::create([
            'original_name' => 'USAHA TANPA HEARTBEAT',
            'scraping_locked_by' => 'worker_silent',
            'scraping_locked_at' => now(),
            'location_status' => 'PENDING',
        ]);

        $response = $this->actingAs($this->admin)->getJson('/api/v1/search-assistant/workers');

        $response->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_live_worker_old_locks_are_not_reclaimed_by_another_worker(): void
    {
        $business = Business::create([
            'original_name' => 'USAHA MASIH DIKERJAKAN',
            'scraping_locked_by' => 'worker_original',
            'scraping_locked_at' => now()->subMinutes(45),
            'location_status' => 'PENDING',
        ]);

        $this->withToken($this->extensionToken)
            ->getJson('/api/v1/search-assistant/poll-command?worker_id=worker_original&state=running')
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $response = $this->withToken($this->extensionToken)
            ->getJson('/api/v1/search-assistant/queue?worker_id=worker_competitor&claim=1&limit=1&mode=all');

        $response->assertOk()
            ->assertJsonPath('data.total_queue', 0);
        $this->assertSame('worker_original', $business->fresh()->scraping_locked_by);
    }

    public function test_offline_worker_old_locks_can_be_reclaimed(): void
    {
        $business = Business::create([
            'original_name' => 'USAHA DITINGGALKAN',
            'scraping_locked_by' => 'worker_offline',
            'scraping_locked_at' => now()->subMinutes(45),
            'location_status' => 'PENDING',
        ]);

        $response = $this->withToken($this->extensionToken)
            ->getJson('/api/v1/search-assistant/queue?worker_id=worker_replacement&claim=1&limit=1&mode=all');

        $response->assertOk()
            ->assertJsonPath('data.total_queue', 1);
        $this->assertSame('worker_replacement', $business->fresh()->scraping_locked_by);
    }

    public function test_poll_command_persists_global_heartbeat_metadata(): void
    {
        $this->withToken($this->extensionToken)
            ->getJson('/api/v1/search-assistant/poll-command?worker_id=worker_metadata&state=running')
            ->assertOk();

        $heartbeat = SystemHeartbeat::where('key', 'scraper_worker:worker_metadata')->first();

        $this->assertNotNull($heartbeat);
        $this->assertSame($this->operator->id, $heartbeat->metadata['user_id']);
        $this->assertSame('scraper@example.test', $heartbeat->metadata['operator_email']);
        $this->assertSame('Test Chrome', $heartbeat->metadata['device_name']);
        $this->assertSame('running', $heartbeat->metadata['state']);
    }

    public function test_worker_batch_returns_businesses_for_worker(): void
    {
        Business::create([
            'original_name' => 'TOKO SEJAHTERA',
            'scraping_locked_by' => 'worker_gamma',
            'scraping_locked_at' => now(),
            'location_status' => 'PENDING',
        ]);

        $response = $this->actingAs($this->admin)->getJson('/api/v1/search-assistant/workers/worker_gamma/batch');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.worker_id', 'worker_gamma')
            ->assertJsonPath('data.total_claimed', 1)
            ->assertJsonPath('data.items.0.name', 'TOKO SEJAHTERA');
    }

    public function test_send_worker_command_and_poll_flow(): void
    {
        // 1. Admin sends pause command to worker_delta
        $sendRes = $this->actingAs($this->admin)->postJson('/api/v1/search-assistant/workers/worker_delta/command', [
            'command' => 'pause',
        ]);
        $sendRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.command', 'pause');

        // 2. Extension polls command with extension token
        $this->app['auth']->forgetGuards();
        $pollRes = $this->withToken($this->extensionToken)->getJson('/api/v1/search-assistant/poll-command?worker_id=worker_delta');
        $pollRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.command', 'pause');

        // 3. Second poll should be empty (one-shot command delivery)
        $this->app['auth']->forgetGuards();
        $pollRes2 = $this->withToken($this->extensionToken)->getJson('/api/v1/search-assistant/poll-command?worker_id=worker_delta');
        $pollRes2->assertOk()
            ->assertJsonPath('data.command', null);
    }

    public function test_cut_command_immediately_releases_database_locks(): void
    {
        Business::create([
            'original_name' => 'USAHA A',
            'scraping_locked_by' => 'worker_cut_target',
            'scraping_locked_at' => now(),
        ]);
        Business::create([
            'original_name' => 'USAHA B',
            'scraping_locked_by' => 'worker_cut_target',
            'scraping_locked_at' => now(),
        ]);

        $this->assertEquals(2, Business::where('scraping_locked_by', 'worker_cut_target')->count());

        $response = $this->actingAs($this->admin)->postJson('/api/v1/search-assistant/workers/worker_cut_target/command', [
            'command' => 'cut',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.released_locks', 2);

        $this->assertEquals(0, Business::where('scraping_locked_by', 'worker_cut_target')->count());
    }
}
