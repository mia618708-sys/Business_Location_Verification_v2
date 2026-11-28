<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Exceptions\UserLifecycleConflict;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserAccountService
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly UserPresenter $presenter,
        private readonly ExtensionPairingService $extensionPairings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, generated_password: ?string}
     */
    public function create(User $actor, array $data): array
    {
        return DB::transaction(function () use ($actor, $data): array {
            $hasCustomPassword = ! empty($data['password']);
            $generatedPassword = ! $hasCustomPassword ? Str::password(16) : null;
            $password = $hasCustomPassword ? $data['password'] : $generatedPassword;
            $role = UserRole::from($data['role']);

            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $role,
                'is_active' => $data['is_active'] ?? true,
                'permission_overrides' => $this->permissions->sanitizeOverrides($role, $data['permission_overrides'] ?? []),
                'password' => $password,
                'password_changed_at' => now(),
                'password_reset_by' => $actor->id,
            ]);

            AuditLogger::log('USER_CREATED', User::class, $user->id, null, $this->presenter->auditSnapshot($user), userId: $actor->id);

            return ['user' => $user, 'generated_password' => $generatedPassword];
        });
    }

    /** @param array<string, mixed> $data */
    public function update(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $locked = User::withTrashed()->lockForUpdate()->findOrFail($target->id);
            $hadScrapingPermission = $this->permissions->has($locked, Permission::ScrapingRun);
            $role = UserRole::from($data['role']);
            $this->guardAdminTransition($actor, $locked, $role, (bool) $data['is_active']);
            $before = $this->presenter->auditSnapshot($locked);
            $oldRole = $locked->role;
            $oldOverrides = $locked->permission_overrides ?? [];

            $locked->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $role,
                'is_active' => $data['is_active'],
                'permission_overrides' => $this->permissions->sanitizeOverrides($role, $data['permission_overrides'] ?? []),
            ]);

            $fresh = $locked->fresh();
            if ($hadScrapingPermission && ! $this->permissions->has($fresh, Permission::ScrapingRun)) {
                $this->extensionPairings->revokeForUser($fresh);
            }
            AuditLogger::log('USER_UPDATED', User::class, $fresh->id, $before, $this->presenter->auditSnapshot($fresh), userId: $actor->id);
            if ($oldRole !== $fresh->role) {
                AuditLogger::log('USER_ROLE_CHANGED', User::class, $fresh->id, ['role' => $oldRole->value], ['role' => $fresh->role->value], userId: $actor->id);
            }
            if ($oldOverrides !== ($fresh->permission_overrides ?? [])) {
                AuditLogger::log('USER_PERMISSIONS_CHANGED', User::class, $fresh->id, ['overrides' => $oldOverrides], ['overrides' => $fresh->permission_overrides ?? []], userId: $actor->id);
            }
            if ($locked->wasChanged('is_active') && ! $fresh->is_active) {
                $fresh->tokens()->delete();
            }

            return $fresh;
        });
    }

    /** @return array{user: User, generated_password: ?string} */
    public function resetPassword(User $actor, User $target, ?string $password): array
    {
        return DB::transaction(function () use ($actor, $target, $password): array {
            $locked = User::withTrashed()->lockForUpdate()->findOrFail($target->id);
            $generatedPassword = $password === null ? Str::password(16) : null;
            $locked->update([
                'password' => $generatedPassword ?? $password,
                'password_changed_at' => now(),
                'password_reset_by' => $actor->id,
            ]);
            $locked->tokens()->delete();
            AuditLogger::log('USER_PASSWORD_RESET', User::class, $locked->id, null, ['password_changed_at' => $locked->password_changed_at?->toIso8601String()], userId: $actor->id);

            return ['user' => $locked->fresh(), 'generated_password' => $generatedPassword];
        });
    }

    public function activate(User $actor, User $target): User
    {
        return $this->setActive($actor, $target, true);
    }

    public function deactivate(User $actor, User $target): User
    {
        return $this->setActive($actor, $target, false);
    }

    public function delete(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            $locked = User::query()->lockForUpdate()->findOrFail($target->id);
            if ($actor->is($locked)) {
                throw new UserLifecycleConflict('Administrator tidak dapat menghapus akunnya sendiri.');
            }
            $this->guardLastActiveAdmin($locked);
            $before = $this->presenter->auditSnapshot($locked);
            $locked->tokens()->delete();
            $locked->delete();
            AuditLogger::log('USER_DELETED', User::class, $locked->id, $before, $this->presenter->auditSnapshot($locked), userId: $actor->id);

            return $locked;
        });
    }

    public function restore(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            $locked = User::onlyTrashed()->lockForUpdate()->findOrFail($target->id);
            $locked->restore();
            $locked->forceFill(['is_active' => false])->save();
            AuditLogger::log('USER_RESTORED', User::class, $locked->id, ['deleted_at' => $target->deleted_at?->toIso8601String()], $this->presenter->auditSnapshot($locked), userId: $actor->id);

            return $locked->fresh();
        });
    }

    private function setActive(User $actor, User $target, bool $active): User
    {
        return DB::transaction(function () use ($actor, $target, $active): User {
            $locked = User::query()->lockForUpdate()->findOrFail($target->id);
            if (! $active && $actor->is($locked)) {
                throw new UserLifecycleConflict('Administrator tidak dapat menonaktifkan akunnya sendiri.');
            }
            if (! $active) {
                $this->guardLastActiveAdmin($locked);
            }
            $before = $this->presenter->auditSnapshot($locked);
            $locked->forceFill(['is_active' => $active])->save();
            if (! $active) {
                $locked->tokens()->delete();
            }
            AuditLogger::log($active ? 'USER_ACTIVATED' : 'USER_DEACTIVATED', User::class, $locked->id, $before, $this->presenter->auditSnapshot($locked), userId: $actor->id);

            return $locked->fresh();
        });
    }

    private function guardAdminTransition(User $actor, User $target, UserRole $newRole, bool $newActive): void
    {
        if ($actor->is($target) && ! $newActive) {
            throw new UserLifecycleConflict('Administrator tidak dapat menonaktifkan akunnya sendiri.');
        }
        if ($target->role === UserRole::Admin && $target->is_active && ($newRole !== UserRole::Admin || ! $newActive)) {
            $this->guardLastActiveAdmin($target);
        }
    }

    private function guardLastActiveAdmin(User $target): void
    {
        if ($target->role !== UserRole::Admin || ! $target->is_active) {
            return;
        }

        $activeAdminCount = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->lockForUpdate()
            ->count();

        if ($activeAdminCount <= 1) {
            throw new UserLifecycleConflict('Administrator aktif terakhir tidak dapat diubah atau dihapus.');
        }
    }
}
