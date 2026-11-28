<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private PermissionService $permissions) {}

    /**
     * Authenticate user and issue session / token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang dimasukkan tidak cocok dengan data kami.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
                'errors' => [
                    ['code' => 'ACCOUNT_INACTIVE', 'detail' => 'User account is inactive.'],
                ],
            ], 403);
        }

        // Issue token for the current device without revoking tokens of other active devices
        Auth::login($user);
        $token = $user->createToken('spa_auth_token')->plainTextToken;

        $user->update(['last_login_at' => now()]);

        // Audit login event
        AuditLogger::log(
            action: 'LOGIN',
            entityType: 'User',
            entityId: $user->id,
            after: ['email' => $user->email, 'role' => $user->role->value],
            userId: $user->id,
        );

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => $this->presentUser($user),
                'spa_auth_token' => $token,
                'token' => $token,
            ],
        ]);
    }

    /**
     * Terminate user session on the current device.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            // Revoke ONLY the current device's personal access token
            if (method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
                $user->currentAccessToken()->delete();
            }

            Auth::guard('web')->logout();

            AuditLogger::log(
                action: 'LOGOUT',
                entityType: 'User',
                entityId: $user->id,
                userId: $user->id,
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar dari sistem.',
        ]);
    }

    /**
     * Return authenticated user profile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $this->presentUser($user),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function presentUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'permission_overrides' => $user->permission_overrides ?? [],
            'permissions' => $this->permissions->effective($user),
        ];
    }
}
