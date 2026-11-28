<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'errors' => [['code' => 'UNAUTHENTICATED', 'detail' => 'User not logged in.']],
            ], 401);
        }

        // Admin always has access to all roles
        if ($user->isAdmin()) {
            return $next($request);
        }

        $userRoleValue = $user->role->value;

        if (! in_array($userRoleValue, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk tindakan ini.',
                'errors' => [['code' => 'FORBIDDEN', 'detail' => 'Insufficient permissions for this role.']],
            ], 403);
        }

        return $next($request);
    }
}
