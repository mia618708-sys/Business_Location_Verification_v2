<?php

namespace Tests\Feature\Search;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtensionPairingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_create_and_exchange_one_time_pairing_code(): void
    {
        $operator = User::factory()->operator()->create();

        $created = $this->actingAs($operator)->postJson('/api/v1/search-assistant/pairings', [
            'device_name' => 'Chrome Kantor',
        ])->assertCreated();

        $code = $created->json('data.code');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $code);
        $this->assertDatabaseMissing('extension_pairings', ['code_hash' => $code]);

        $exchanged = $this->postJson('/api/v1/search-assistant/pairings/exchange', [
            'code' => $code,
            'device_id' => '550e8400-e29b-41d4-a716-446655440000',
            'device_name' => 'Chrome Kantor',
        ])->assertOk();

        $this->assertIsString($exchanged->json('data.token'));
        $this->assertSame(['scraping.run'], $operator->tokens()->sole()->abilities);

        $this->postJson('/api/v1/search-assistant/pairings/exchange', [
            'code' => $code,
            'device_id' => '550e8400-e29b-41d4-a716-446655440000',
            'device_name' => 'Chrome Kantor',
        ])->assertUnprocessable();
    }

    public function test_user_without_scraping_permission_cannot_create_pairing(): void
    {
        $officer = User::factory()->fieldOfficer()->create();

        $this->actingAs($officer)->postJson('/api/v1/search-assistant/pairings', [
            'device_name' => 'Chrome Lapangan',
        ])->assertForbidden();
    }
}
