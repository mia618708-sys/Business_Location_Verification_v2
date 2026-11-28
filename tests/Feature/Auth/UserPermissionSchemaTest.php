<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPermissionSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_metadata_is_persisted_with_expected_types(): void
    {
        $resetter = User::factory()->create();
        $user = User::factory()->create([
            'permission_overrides' => ['businesses.update' => false],
            'password_changed_at' => '2026-08-29 10:00:00',
            'password_reset_by' => $resetter->id,
        ]);

        $user->refresh();

        $this->assertSame(['businesses.update' => false], $user->permission_overrides);
        $this->assertSame('2026-08-29 10:00:00', $user->password_changed_at?->format('Y-m-d H:i:s'));
        $this->assertTrue($user->passwordResetter->is($resetter));
    }

    public function test_soft_deleted_user_is_hidden_without_losing_identity(): void
    {
        $user = User::factory()->create();

        $user->delete();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertNull(User::query()->find($user->id));
        $this->assertTrue(User::withTrashed()->findOrFail($user->id)->is($user));
    }

    public function test_audit_history_still_resolves_a_soft_deleted_actor(): void
    {
        $user = User::factory()->create();
        $auditLog = AuditLog::create([
            'user_id' => $user->id,
            'action' => 'TEST',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'created_at' => now(),
        ]);

        $user->delete();

        $this->assertTrue($auditLog->fresh()->user->is($user));
    }

    public function test_verification_history_still_resolves_a_soft_deleted_officer(): void
    {
        $user = User::factory()->fieldOfficer()->create();
        $business = Business::create(['original_name' => 'Usaha Terverifikasi']);
        $verification = Verification::create([
            'business_id' => $business->id,
            'status' => 'VALID',
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        $user->delete();

        $this->assertTrue($verification->fresh()->user->is($user));
    }
}
