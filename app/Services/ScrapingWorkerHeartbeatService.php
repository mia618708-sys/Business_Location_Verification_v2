<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ExtensionPairing;
use App\Models\SystemHeartbeat;
use App\Models\User;
use Illuminate\Support\Collection;
use Laravel\Sanctum\PersonalAccessToken;

class ScrapingWorkerHeartbeatService
{
    private const string KEY_PREFIX = 'scraper_worker:';

    private const int LIVE_WINDOW_SECONDS = 35;

    public function record(
        string $workerId,
        string $state,
        User $user,
        ?PersonalAccessToken $accessToken,
    ): SystemHeartbeat {
        $pairing = $accessToken === null
            ? null
            : ExtensionPairing::query()
                ->where('personal_access_token_id', $accessToken->id)
                ->first(['device_id', 'device_name']);

        $heartbeat = SystemHeartbeat::query()->firstOrNew([
            'key' => $this->key($workerId),
        ]);
        $previousMetadata = $heartbeat->metadata ?? [];

        $heartbeat->fill([
            'last_run_at' => now(),
            'metadata' => [
                'worker_id' => $workerId,
                'user_id' => $user->id,
                'operator_name' => $user->name,
                'operator_email' => $user->email,
                'device_id' => $pairing?->device_id,
                'device_name' => $pairing?->device_name,
                'state' => $state,
                'started_at' => $previousMetadata['started_at'] ?? now()->toIso8601String(),
            ],
        ])->save();

        return $heartbeat->refresh();
    }

    /** @return Collection<int, SystemHeartbeat> */
    public function active(): Collection
    {
        return SystemHeartbeat::query()
            ->where('key', 'like', self::KEY_PREFIX.'%')
            ->where('last_run_at', '>=', now()->subSeconds(self::LIVE_WINDOW_SECONDS))
            ->orderByDesc('last_run_at')
            ->get(['id', 'key', 'last_run_at', 'metadata'])
            ->filter(fn (SystemHeartbeat $heartbeat): bool => in_array(
                $heartbeat->metadata['state'] ?? null,
                ['ready', 'running', 'paused'],
                true,
            ))
            ->values();
    }

    /** @return Collection<int, string> */
    public function activeWorkerIds(): Collection
    {
        return $this->active()
            ->map(fn (SystemHeartbeat $heartbeat): string => (string) $heartbeat->metadata['worker_id'])
            ->filter()
            ->values();
    }

    public function markStopped(string $workerId): void
    {
        $heartbeat = SystemHeartbeat::query()->where('key', $this->key($workerId))->first();
        if ($heartbeat === null) {
            return;
        }

        $metadata = $heartbeat->metadata ?? [];
        $metadata['state'] = 'stopped';
        $heartbeat->update([
            'last_run_at' => now(),
            'metadata' => $metadata,
        ]);
    }

    public function liveWindowSeconds(): int
    {
        return self::LIVE_WINDOW_SECONDS;
    }

    private function key(string $workerId): string
    {
        return self::KEY_PREFIX.$workerId;
    }
}
