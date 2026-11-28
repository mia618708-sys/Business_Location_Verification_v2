<?php

namespace Tests\Feature\Search;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAssistantAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_rejects_missing_and_non_extension_tokens(): void
    {
        $this->getJson('/api/v1/search-assistant/queue')->assertUnauthorized();

        $operator = User::factory()->operator()->create();
        $spaToken = $operator->createToken('spa-login')->plainTextToken;

        $this->withToken($spaToken)->getJson('/api/v1/search-assistant/queue')->assertForbidden();
    }

    public function test_queue_accepts_paired_extension_token(): void
    {
        $operator = User::factory()->operator()->create();
        $created = $this->actingAs($operator)->postJson('/api/v1/search-assistant/pairings', ['device_name' => 'Chrome'])->json('data.code');
        $token = $this->postJson('/api/v1/search-assistant/pairings/exchange', [
            'code' => $created,
            'device_id' => '550e8400-e29b-41d4-a716-446655440000',
            'device_name' => 'Chrome',
        ])->json('data.token');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/search-assistant/queue?worker_id=worker-test')->assertOk();
    }
}
