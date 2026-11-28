<?php

namespace Tests\Feature\UserManagement;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLifecycleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_revokes_tokens_and_generated_password_is_returned_once(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->operator()->create();
        $target->createToken('before-reset');

        $response = $this->actingAs($admin)->postJson("/api/v1/users/{$target->id}/reset-password", [
            'generate_password' => true,
        ])->assertOk();

        $this->assertIsString($response->json('data.generated_password'));
        $this->assertGreaterThanOrEqual(10, strlen($response->json('data.generated_password')));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'USER_PASSWORD_RESET', 'entity_id' => $target->id]);
    }

    public function test_deactivate_delete_restore_and_activate_follow_safe_lifecycle(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->operator()->create();

        $this->actingAs($admin)->postJson("/api/v1/users/{$target->id}/deactivate")->assertOk();
        $this->assertFalse($target->fresh()->is_active);

        $this->actingAs($admin)->deleteJson("/api/v1/users/{$target->id}")->assertOk();
        $this->assertSoftDeleted('users', ['id' => $target->id]);

        $this->actingAs($admin)->postJson("/api/v1/users/{$target->id}/restore")
            ->assertOk()->assertJsonPath('data.is_active', false);

        $this->actingAs($admin)->postJson("/api/v1/users/{$target->id}/activate")
            ->assertOk()->assertJsonPath('data.is_active', true);
    }

    public function test_admin_cannot_deactivate_or_delete_self_and_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson("/api/v1/users/{$admin->id}/deactivate")
            ->assertStatus(409)->assertJsonPath('errors.0.code', 'USER_LIFECYCLE_CONFLICT');

        $this->actingAs($admin)->deleteJson("/api/v1/users/{$admin->id}")
            ->assertStatus(409)->assertJsonPath('errors.0.code', 'USER_LIFECYCLE_CONFLICT');

        $this->actingAs($admin)->putJson("/api/v1/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'supervisor',
            'is_active' => true,
            'permission_overrides' => [],
        ])->assertStatus(409);
    }
}
