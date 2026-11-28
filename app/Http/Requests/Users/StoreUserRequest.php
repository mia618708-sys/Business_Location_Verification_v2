<?php

namespace App\Http\Requests\Users;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (User::withTrashed()->where('email', $value)->exists()) {
                        $fail('Email sudah digunakan oleh akun aktif atau akun yang dihapus.');
                    }
                },
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
            'generate_password' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'permission_overrides' => ['sometimes', 'array'],
            'permission_overrides.*' => ['boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $role = UserRole::tryFrom((string) $this->input('role'));
            foreach ((array) $this->input('permission_overrides', []) as $key => $enabled) {
                $permission = Permission::tryFrom((string) $key);
                if ($permission === null) {
                    $validator->errors()->add("permission_overrides.{$key}", 'Izin tidak dikenal.');
                } elseif ($permission->isLocked() && $role !== UserRole::Admin) {
                    $validator->errors()->add("permission_overrides.{$key}", 'Izin administrasi terkunci.');
                }
            }
        }];
    }
}
