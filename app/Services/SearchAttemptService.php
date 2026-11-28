<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SearchAttemptService
{
    public function issue(Business $business, string $workerId): string
    {
        $attemptId = (string) Str::uuid();
        $business->update([
            'scraping_locked_by' => $workerId,
            'scraping_locked_at' => now(),
            'scraping_attempt_id' => $attemptId,
            'scraping_attempt_expires_at' => now()->addMinutes(config('scraping.attempt_ttl_minutes')),
        ]);

        return $attemptId;
    }

    public function assertCurrent(
        Business $business,
        string $workerId,
        string $attemptId,
        string $extensionVersion,
    ): void {
        if (version_compare($extensionVersion, config('scraping.minimum_extension_version'), '<')) {
            throw ValidationException::withMessages([
                'extension_version' => 'Versi extension sudah kedaluwarsa. Unduh extension terbaru.',
            ]);
        }

        if ($business->scraping_locked_by !== $workerId
            || $business->scraping_attempt_id !== $attemptId
            || $business->scraping_attempt_expires_at === null
            || $business->scraping_attempt_expires_at->isPast()) {
            throw ValidationException::withMessages([
                'attempt_id' => 'Attempt scraping tidak aktif, kedaluwarsa, atau bukan milik worker ini.',
            ]);
        }
    }

    public function release(Business $business): void
    {
        $business->update([
            'scraping_locked_by' => null,
            'scraping_locked_at' => null,
            'scraping_attempt_id' => null,
            'scraping_attempt_expires_at' => null,
        ]);
    }
}
