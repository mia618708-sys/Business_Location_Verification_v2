<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureExtensionToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        if (! $token instanceof PersonalAccessToken
            || ! str_starts_with($token->name, 'extension_scraper:')
            || ! $request->user()->tokenCan('scraping.run')) {
            return response()->json([
                'success' => false,
                'message' => 'Token extension tidak valid.',
                'errors' => [['code' => 'EXTENSION_TOKEN_REQUIRED']],
            ], 403);
        }

        return $next($request);
    }
}
