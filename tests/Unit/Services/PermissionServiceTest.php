<?php

namespace Tests\Unit\Services;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\PermissionService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermissionServiceTest extends TestCase
{
    public static function rolePresets(): array
    {
        return [
            'administrator' => [UserRole::Admin, [
                'audit.view',
                'businesses.delete',
                'businesses.update',
                'businesses.view',
                'duplicates.manage',
                'imports.manage',
                'scraping.run',
                'sls.manage',
                'users.manage',
                'verification.submit',
            ]],
            'supervisor' => [UserRole::Supervisor, [
                'audit.view',
                'businesses.update',
                'businesses.view',
                'duplicates.manage',
                'verification.submit',
            ]],
            'operator' => [UserRole::Operator, [
                'businesses.update',
                'businesses.view',
                'imports.manage',
                'scraping.run',
            ]],
            'field officer' => [UserRole::FieldOfficer, [
                'businesses.view',
                'verification.submit',
            ]],
        ];
    }

    #[DataProvider('rolePresets')]
    public function test_returns_the_approved_permission_preset_for_each_role(
        UserRole $role,
        array $expectedPermissions,
    ): void {
        $user = $this->user($role);

        $permissions = (new PermissionService)->effective($user);

        $this->assertSame($expectedPermissions, $permissions);
    }

    public function test_boolean_overrides_replace_the_role_preset(): void
    {
        $user = $this->user(UserRole::Operator, [
            Permission::BusinessesUpdate->value => false,
            Permission::VerificationSubmit->value => true,
        ]);

        $permissions = (new PermissionService)->effective($user);

        $this->assertSame([
            'businesses.view',
            'imports.manage',
            'scraping.run',
            'verification.submit',
        ], $permissions);
    }

    public function test_sanitized_overrides_only_keep_differences_from_the_selected_role(): void
    {
        $overrides = (new PermissionService)->sanitizeOverrides(UserRole::Operator, [
            Permission::BusinessesUpdate->value => false,
            Permission::ImportsManage->value => true,
            Permission::VerificationSubmit->value => true,
        ]);

        $this->assertSame([
            'businesses.update' => false,
            'verification.submit' => true,
        ], $overrides);
    }

    public function test_locked_user_management_permission_cannot_be_overridden(): void
    {
        $service = new PermissionService;
        $operator = $this->user(UserRole::Operator, [Permission::UsersManage->value => true]);
        $admin = $this->user(UserRole::Admin, [Permission::UsersManage->value => false]);

        $this->assertFalse($service->has($operator, Permission::UsersManage));
        $this->assertTrue($service->has($admin, Permission::UsersManage));
        $this->assertSame([], $service->sanitizeOverrides(UserRole::Operator, [
            Permission::UsersManage->value => true,
        ]));
    }

    public function test_unknown_permission_key_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PermissionService)->sanitizeOverrides(UserRole::Operator, [
            'system.root' => true,
        ]);
    }

    public function test_inactive_and_deleted_users_have_no_effective_permissions(): void
    {
        $service = new PermissionService;
        $inactive = $this->user(UserRole::Admin);
        $inactive->is_active = false;
        $deleted = $this->user(UserRole::Admin);
        $deleted->setRawAttributes([
            ...$deleted->getAttributes(),
            'deleted_at' => '2026-08-29 10:00:00',
        ]);

        $this->assertSame([], $service->effective($inactive));
        $this->assertSame([], $service->effective($deleted));
    }

    private function user(UserRole $role, array $overrides = []): User
    {
        return new User([
            'name' => 'Test User',
            'email' => $role->value.'@example.test',
            'role' => $role,
            'is_active' => true,
            'permission_overrides' => $overrides,
        ]);
    }
}
