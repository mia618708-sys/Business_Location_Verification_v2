<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLoggerRedactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_values_are_recursively_redacted_before_storage(): void
    {
        $actor = User::factory()->admin()->create();

        AuditLogger::log('USER_PASSWORD_RESET', User::class, $actor->id, null, [
            'email' => $actor->email,
            'password' => 'secret',
            'nested' => [
                'password_confirmation' => 'secret',
                'token' => 'token-value',
                'spa_auth_token' => 'spa-token',
                'remember_token' => 'remember-me',
            ],
        ], userId: $actor->id);

        $stored = AuditLog::query()->sole()->after_json;

        $this->assertSame($actor->email, $stored['email']);
        $this->assertSame('[REDACTED]', $stored['password']);
        $this->assertSame('[REDACTED]', $stored['nested']['password_confirmation']);
        $this->assertSame('[REDACTED]', $stored['nested']['token']);
        $this->assertSame('[REDACTED]', $stored['nested']['spa_auth_token']);
        $this->assertSame('[REDACTED]', $stored['nested']['remember_token']);
    }
}
