<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserPresenter
{
    public function __construct(private readonly PermissionService $permissions) {}

    /** @return array<string, mixed> */
    public function detail(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'password_changed_at' => $user->password_changed_at?->toIso8601String(),
            'deleted_at' => $user->deleted_at?->toIso8601String(),
            'permission_preset' => $this->permissions->preset($user->role),
            'permission_overrides' => $user->permission_overrides ?? [],
            'permissions' => $this->permissions->effective($user),
        ];
    }

    /** @return array<string, mixed> */
    public function auditSnapshot(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'is_active' => $user->is_active,
            'permission_overrides' => $user->permission_overrides ?? [],
            'permissions' => $this->permissions->effective($user),
            'deleted_at' => $user->deleted_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    public function summary(Builder $query): array
    {
        $base = clone $query;

        return [
            'active' => (clone $base)->where('is_active', true)->whereNull('deleted_at')->count(),
            'inactive' => (clone $base)->where('is_active', false)->whereNull('deleted_at')->count(),
            'deleted' => (clone $base)->whereNotNull('deleted_at')->count(),
            'roles' => collect(UserRole::cases())->mapWithKeys(
                fn (UserRole $role): array => [
                    $role->value => (clone $base)->where('role', $role->value)->count(),
                ],
            )->all(),
        ];
    }
}
