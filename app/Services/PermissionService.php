<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use InvalidArgumentException;

class PermissionService
{
    /** @return array<string, bool> */
    public function preset(UserRole $role): array
    {
        $enabled = match ($role) {
            UserRole::Admin => Permission::cases(),
            UserRole::Supervisor => [
                Permission::BusinessesView,
                Permission::BusinessesUpdate,
                Permission::VerificationSubmit,
                Permission::DuplicatesManage,
                Permission::AuditView,
            ],
            UserRole::Operator => [
                Permission::BusinessesView,
                Permission::BusinessesUpdate,
                Permission::ImportsManage,
                Permission::ScrapingRun,
            ],
            UserRole::FieldOfficer => [
                Permission::BusinessesView,
                Permission::VerificationSubmit,
            ],
        };

        $preset = array_fill_keys(
            array_map(fn (Permission $permission): string => $permission->value, Permission::cases()),
            false,
        );

        foreach ($enabled as $permission) {
            $preset[$permission->value] = true;
        }

        ksort($preset);

        return $preset;
    }

    /** @return list<string> */
    public function effective(User $user): array
    {
        if (! $user->is_active || $user->trashed()) {
            return [];
        }

        $permissions = $this->preset($user->role);

        foreach ($this->sanitizeOverrides($user->role, $user->permission_overrides ?? []) as $key => $enabled) {
            $permissions[$key] = $enabled;
        }

        return array_keys(array_filter($permissions));
    }

    public function has(User $user, Permission $permission): bool
    {
        return in_array($permission->value, $this->effective($user), true);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, bool>
     */
    public function sanitizeOverrides(UserRole $role, array $overrides): array
    {
        $preset = $this->preset($role);
        $sanitized = [];

        foreach ($overrides as $key => $enabled) {
            $permission = Permission::tryFrom($key);

            if ($permission === null) {
                throw new InvalidArgumentException("Unknown permission key: {$key}");
            }

            if (! is_bool($enabled)) {
                throw new InvalidArgumentException("Permission override must be boolean: {$key}");
            }

            if ($permission->isLocked()) {
                continue;
            }

            if ($preset[$key] !== $enabled) {
                $sanitized[$key] = $enabled;
            }
        }

        ksort($sanitized);

        return $sanitized;
    }
}
