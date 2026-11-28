<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'errors' => [['code' => 'UNAUTHENTICATED', 'detail' => 'User not logged in.']],
            ], 401);
        }

        if (! $user->is_active || $user->trashed()) {
            $user->tokens()->delete();

            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
                'errors' => [['code' => 'ACCOUNT_INACTIVE', 'detail' => 'User account is inactive.']],
            ], 403);
        }

        return $next($request);
    }
}
