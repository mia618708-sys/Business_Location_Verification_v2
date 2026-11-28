<?php

declare(strict_types=1);

namespace Tests\Feature\Search;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAttemptContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_issues_attempt_owned_by_worker_and_rejects_another_worker(): void
    {
        $business = Business::create(['original_name' => 'Usaha Attempt']);
        $token = $this->extensionToken();
        $item = $this->withToken($token)
            ->getJson('/api/v1/search-assistant/queue?worker_id=worker-a&limit=1&claim=1')
            ->assertOk()
            ->assertJsonPath('data.items.0.business_id', $business->id)
            ->json('data.items.0');

        $this->assertNotEmpty($item['attempt_id']);
        $this->assertSame('2.0.0', $item['minimum_extension_version']);

        $this->withToken($token)->postJson('/api/v1/search-assistant/ingest', $this->payload(
            $business,
            'worker-b',
            $item['attempt_id'],
        ))->assertUnprocessable()->assertJsonValidationErrors('attempt_id');
    }

    public function test_rejects_observation_from_outdated_extension(): void
    {
        $business = Business::create(['original_name' => 'Usaha Versi']);
        $token = $this->extensionToken();
        $item = $this->withToken($token)
            ->getJson('/api/v1/search-assistant/queue?worker_id=worker-version&limit=1&claim=1')
            ->json('data.items.0');

        $payload = $this->payload($business, 'worker-version', $item['attempt_id']);
        $payload['extension_version'] = '1.4.0';

        $this->withToken($token)->postJson('/api/v1/search-assistant/ingest', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('extension_version');
    }

    /** @return array<string, mixed> */
    private function payload(Business $business, string $workerId, string $attemptId): array
    {
        return [
            'business_id' => $business->id,
            'worker_id' => $workerId,
            'attempt_id' => $attemptId,
            'extension_version' => '2.0.0',
            'observation_state' => 'DIRECT_PLACE',
            'query' => $business->original_name,
            'results' => [[
                'title' => $business->original_name,
                'title_source' => 'google_maps_dom',
                'observation_state' => 'DIRECT_PLACE',
                'address' => 'Kota Palu',
                'latitude' => -0.89,
                'longitude' => 119.86,
                'url' => 'https://www.google.com/maps/place/Usaha/data=!3d-0.89!4d119.86',
                'category' => 'Toko',
            ]],
        ];
    }

    private function extensionToken(): string
    {
        return User::factory()->operator()->create()
            ->createToken('extension_scraper:test-device', ['scraping.run'])
            ->plainTextToken;
    }
}
