<?php

namespace Tests\Feature\UserManagement;

use App\Models\User;
use App\Services\ExtensionPairingService;
use App\Services\UserAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtensionTokenRevocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_removing_scraping_permission_revokes_existing_extension_token(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $pairings = app(ExtensionPairingService::class);
        $pairing = $pairings->create($operator, 'Chrome');
        $pairings->exchange($pairing['code'], '550e8400-e29b-41d4-a716-446655440000', 'Chrome');

        app(UserAccountService::class)->update($admin, $operator, [
            'name' => $operator->name,
            'email' => $operator->email,
            'role' => 'operator',
            'is_active' => true,
            'permission_overrides' => ['scraping.run' => false],
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('extension_pairings', [
            'user_id' => $operator->id,
            'personal_access_token_id' => null,
        ]);
    }
}
