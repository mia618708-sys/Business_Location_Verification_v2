<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\DuplicateCandidate;
use App\Services\DuplicateCandidateService;
use Illuminate\Console\Command;

class ScanDuplicatesCommand extends Command
{
    protected $signature = 'duplicates:scan {--threshold=40.0 : Minimum duplicate score threshold}';

    protected $description = 'Scan all businesses in the database for potential duplicate pairs';

    public function handle(DuplicateCandidateService $service): int
    {
        $threshold = (float) $this->option('threshold');
        $totalCount = Business::query()->count();
        $this->info("Scanning {$totalCount} businesses with threshold >= {$threshold}...");

        $totalGenerated = 0;
        $bar = $this->output->createProgressBar($totalCount);
        $bar->start();

        foreach (Business::query()->cursor() as $biz) {
            $cases = $service->scanForDuplicates($biz, $threshold);
            $totalGenerated += count($cases);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $pendingCount = DuplicateCandidate::where('status', 'PENDING')->count();
        $this->info("Duplicate scan completed! Found {$pendingCount} pending duplicate candidates.");

        return Command::SUCCESS;
    }
}
