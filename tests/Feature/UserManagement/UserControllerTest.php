<?php

namespace Tests\Feature\UserManagement;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_with_user_management_permission_can_list_users(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_admin_can_create_list_show_and_update_user_without_exposing_credentials(): void
    {
        $admin = User::factory()->admin()->create();

        $created = $this->actingAs($admin)->postJson('/api/v1/users', [
            'name' => 'Operator Baru',
            'email' => 'operator.baru@palu.local',
            'role' => 'operator',
            'password' => 'Password-Aman-123',
            'password_confirmation' => 'Password-Aman-123',
            'permission_overrides' => ['verification.submit' => true],
        ])->assertCreated()
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonPath('data.generated_password', null);

        $userId = $created->json('data.user.id');

        $this->actingAs($admin)->getJson('/api/v1/users?q=operator.baru&role=operator&status=active')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonMissingPath('data.0.password');

        $this->actingAs($admin)->getJson("/api/v1/users/{$userId}")
            ->assertOk()
            ->assertJsonPath('data.email', 'operator.baru@palu.local')
            ->assertJsonMissingPath('data.password');

        $this->actingAs($admin)->putJson("/api/v1/users/{$userId}", [
            'name' => 'Petugas Baru',
            'email' => 'operator.baru@palu.local',
            'role' => 'field_officer',
            'is_active' => true,
            'permission_overrides' => [],
        ])->assertOk()->assertJsonPath('data.role', 'field_officer');
    }

    public function test_create_validation_rejects_short_password_unknown_permission_and_reused_deleted_email(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'lama@palu.local'])->delete();

        $this->actingAs($admin)->postJson('/api/v1/users', [
            'name' => 'Akun Tidak Valid',
            'email' => 'lama@palu.local',
            'role' => 'operator',
            'password' => 'short',
            'password_confirmation' => 'short',
            'permission_overrides' => ['unknown.permission' => true],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'permission_overrides.unknown.permission']);
    }
}
