<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'operator@test.local',
            'password' => Hash::make('password123'),
            'role' => UserRole::Operator,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'operator@test.local',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'operator@test.local')
            ->assertJsonPath('data.user.role', 'operator');

        $this->assertAuthenticatedAs($user);

        // Verify audit log recorded
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'LOGIN',
            'entity_type' => 'User',
            'entity_id' => $user->id,
        ]);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'operator@test.local',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'operator@test.local',
            'password' => 'wrong_password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertGuest();
    }

    public function test_inactive_user_is_forbidden_from_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@test.local',
            'password' => Hash::make('password123'),
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@test.local',
            'password' => 'password123',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.0.code', 'ACCOUNT_INACTIVE');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_retrieve_profile_via_me_endpoint(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Supervisor,
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonPath('data.user.role', 'supervisor');
    }

    public function test_unauthenticated_request_to_me_returns_401(): void
    {
        $response = $this->getJson('/api/v1/auth/me');
        $response->assertStatus(401);
    }

    public function test_multiple_devices_can_login_and_operate_concurrently_without_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'shared@test.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Operator,
            'is_active' => true,
        ]);

        // Device 1 logins
        $res1 = $this->postJson('/api/v1/auth/login', [
            'email' => 'shared@test.local',
            'password' => 'secret123',
        ]);
        $res1->assertOk();
        $token1 = $res1->json('data.token');

        // Device 2 logins with the exact same account
        $res2 = $this->postJson('/api/v1/auth/login', [
            'email' => 'shared@test.local',
            'password' => 'secret123',
        ]);
        $res2->assertOk();
        $token2 = $res2->json('data.token');

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // BOTH Device 1 and Device 2 can access protected endpoints concurrently
        $this->withHeader('Authorization', "Bearer {$token1}")
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'shared@test.local');

        $this->withHeader('Authorization', "Bearer {$token2}")
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'shared@test.local');

        // Device 1 logs out
        $this->withHeader('Authorization', "Bearer {$token1}")
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // Device 1 is now logged out
        $this->withHeader('Authorization', "Bearer {$token1}")
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // Device 2 is STILL active and NOT kicked out!
        $this->withHeader('Authorization', "Bearer {$token2}")
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'shared@test.local');
    }
}
