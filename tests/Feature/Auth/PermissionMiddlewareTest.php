<?php

namespace Tests\Feature\Auth;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_403_when_authenticated_user_lacks_route_permission(): void
    {
        $user = User::factory()->fieldOfficer()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/imports')
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.0.code', 'PERMISSION_DENIED')
            ->assertJsonPath('errors.0.detail', Permission::ImportsManage->value);
    }

    public function test_override_can_grant_permission_to_an_active_user(): void
    {
        $user = User::factory()->fieldOfficer()->create([
            'permission_overrides' => [Permission::ImportsManage->value => true],
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/imports')
            ->assertOk();
    }

    public function test_returns_403_when_authenticated_user_is_inactive(): void
    {
        $user = User::factory()->admin()->inactive()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard/summary')
            ->assertForbidden()
            ->assertJsonPath('errors.0.code', 'ACCOUNT_INACTIVE');
    }

    public function test_profile_contains_effective_permissions_without_sensitive_attributes(): void
    {
        $user = User::factory()->operator()->create([
            'permission_overrides' => [Permission::BusinessesUpdate->value => false],
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJsonPath('data.user.permissions', [
                'businesses.view',
                'imports.manage',
                'scraping.run',
            ])
            ->assertJsonPath('data.user.permission_overrides', [
                'businesses.update' => false,
            ])
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token')
            ->assertJsonMissingPath('data.user.tokens')
            ->assertJsonMissingPath('data.user.spa_auth_token');
    }
}
