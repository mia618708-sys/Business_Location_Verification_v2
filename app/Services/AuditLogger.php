<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class AuditLogger
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'password_hash',
        'token',
        'access_token',
        'spa_auth_token',
        'plain_text_token',
        'authorization',
    ];

    /**
     * Record an immutable audit log entry.
     */
    public static function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $correlationId = null,
        ?int $userId = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_json' => self::sanitize($before),
            'after_json' => self::sanitize($after),
            'ip_address' => Request::ip(),
            'user_agent' => Str::limit(Request::userAgent() ?? '', 500),
            'correlation_id' => $correlationId,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<array-key, mixed>|null  $payload
     * @return array<array-key, mixed>|null
     */
    public static function sanitize(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $sanitized = [];

        foreach ($payload as $key => $value) {
            $sanitized[$key] = is_string($key) && in_array(Str::lower($key), self::SENSITIVE_KEYS, true)
                ? '[REDACTED]'
                : (is_array($value) ? self::sanitize($value) : $value);
        }

        return $sanitized;
    }
}
