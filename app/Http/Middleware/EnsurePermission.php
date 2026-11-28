<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function __construct(private PermissionService $permissions) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $permissionEnum = Permission::tryFrom($permission);

        if ($permissionEnum === null) {
            abort(500, 'Unknown permission middleware key.');
        }

        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'errors' => [['code' => 'UNAUTHENTICATED', 'detail' => 'User not logged in.']],
            ], 401);
        }

        if (! $this->permissions->has($user, $permissionEnum)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk tindakan ini.',
                'errors' => [[
                    'code' => 'PERMISSION_DENIED',
                    'detail' => $permissionEnum->value,
                ]],
            ], 403);
        }

        return $next($request);
    }
}
