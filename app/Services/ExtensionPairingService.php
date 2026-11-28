<?php

namespace App\Services;

use App\Enums\Permission;
use App\Exceptions\PairingCodeInvalid;
use App\Models\ExtensionPairing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExtensionPairingService
{
    public function __construct(private readonly PermissionService $permissions) {}

    /** @return array{pairing: ExtensionPairing, code: string} */
    public function create(User $user, string $deviceName): array
    {
        return DB::transaction(function () use ($user, $deviceName): array {
            ExtensionPairing::query()->whereBelongsTo($user)->whereNull('consumed_at')->delete();
            $raw = Str::upper(Str::random(8));
            $code = substr($raw, 0, 4).'-'.substr($raw, 4);
            $pairing = ExtensionPairing::query()->create([
                'user_id' => $user->id,
                'code_hash' => hash('sha256', $code),
                'device_name' => $deviceName,
                'expires_at' => now()->addMinutes(5),
            ]);
            AuditLogger::log('EXTENSION_PAIRING_CREATED', ExtensionPairing::class, $pairing->id, null, ['device_name' => $deviceName, 'expires_at' => $pairing->expires_at->toIso8601String()], userId: $user->id);

            return ['pairing' => $pairing, 'code' => $code];
        });
    }

    /** @return array{token: string, user: User} */
    public function exchange(string $code, string $deviceId, string $deviceName): array
    {
        return DB::transaction(function () use ($code, $deviceId, $deviceName): array {
            $normalized = Str::upper(trim($code));
            $pairing = ExtensionPairing::query()->where('code_hash', hash('sha256', $normalized))->lockForUpdate()->first();
            if (! $pairing || $pairing->consumed_at || $pairing->expires_at->isPast()) {
                throw new PairingCodeInvalid('Kode pairing tidak valid atau sudah kedaluwarsa.');
            }
            $user = $pairing->user;
            if (! $this->permissions->has($user, Permission::ScrapingRun)) {
                throw new PairingCodeInvalid('Akun tidak memiliki izin scraping aktif.');
            }

            $newToken = $user->createToken('extension_scraper:'.$deviceId, [Permission::ScrapingRun->value]);
            $pairing->update([
                'consumed_at' => now(),
                'device_id' => $deviceId,
                'device_name' => $deviceName,
                'personal_access_token_id' => $newToken->accessToken->id,
            ]);
            AuditLogger::log('EXTENSION_PAIRING_CONSUMED', ExtensionPairing::class, $pairing->id, null, ['device_id' => $deviceId, 'device_name' => $deviceName, 'token_id' => $newToken->accessToken->id], userId: $user->id);

            return ['token' => $newToken->plainTextToken, 'user' => $user];
        });
    }

    public function revokeForUser(User $user): int
    {
        $tokenIds = ExtensionPairing::query()->whereBelongsTo($user)->whereNotNull('personal_access_token_id')->pluck('personal_access_token_id');
        $count = $user->tokens()->whereIn('id', $tokenIds)->delete();
        AuditLogger::log('EXTENSION_TOKENS_REVOKED', User::class, $user->id, null, ['revoked_count' => $count], userId: auth()->id());

        return $count;
    }

    public function revokePairing(User $actor, ExtensionPairing $pairing): void
    {
        abort_unless($pairing->user_id === $actor->id, 404);
        $pairing->token?->delete();
        AuditLogger::log('EXTENSION_PAIRING_REVOKED', ExtensionPairing::class, $pairing->id, null, ['device_name' => $pairing->device_name], userId: $actor->id);
    }
}
