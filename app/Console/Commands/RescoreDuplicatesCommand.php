<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\DuplicateCandidate;
use App\Services\DuplicateScoringService;
use Illuminate\Console\Command;

class RescoreDuplicatesCommand extends Command
{
    protected $signature = 'duplicates:rescore';

    protected $description = 'Recalculate scores for all duplicate candidate pairs in the database';

    public function handle(DuplicateScoringService $scoringService): int
    {
        $total = DuplicateCandidate::query()->count();
        $this->info("Recalculating scores for {$total} duplicate candidate records...");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        DuplicateCandidate::with(['sourceBusiness', 'candidateBusiness'])
            ->chunkById(200, function ($cases) use ($scoringService, $bar): void {
                foreach ($cases as $case) {
                    if ($case->sourceBusiness && $case->candidateBusiness) {
                        $scoreData = $scoringService->score($case->sourceBusiness, $case->candidateBusiness);
                        $case->update([
                            'identifier_score' => $scoreData['identifier_score'],
                            'name_score' => $scoreData['name_score'],
                            'address_score' => $scoreData['address_score'],
                            'location_score' => $scoreData['location_score'],
                            'contact_score' => $scoreData['contact_score'],
                            'total_score' => $scoreData['total_score'],
                            'matched_fields' => $scoreData['matched_fields'],
                            'reasons' => $scoreData['reasons'],
                        ]);
                    }
                    $bar->advance();
                }
            });

        $bar->finish();
        $this->newLine(2);
        $this->info('All duplicate scores updated successfully!');

        return Command::SUCCESS;
    }
}
