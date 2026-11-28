<?php

namespace App\Jobs;

use App\Models\Business;
use App\Services\BusinessLocationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SearchBusinessLocationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    protected int $businessId;

    protected ?string $providerKey;

    public function __construct(int $businessId, ?string $providerKey = null)
    {
        $this->businessId = $businessId;
        $this->providerKey = $providerKey;
    }

    public function handle(BusinessLocationService $locationService): void
    {
        $business = Business::find($this->businessId);

        if (! $business) {
            return;
        }

        try {
            $locationService->searchBusiness($business, $this->providerKey);
        } catch (\Throwable $e) {
            Log::error("SearchBusinessLocationJob failed for business #{$this->businessId}: ".$e->getMessage());
            $business->update(['processing_status' => 'ERROR']);
            throw $e;
        }
    }
}
