<?php

namespace App\Console\Commands;

use App\Actions\Search\RepairScrapedCoordinatesAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('scraper:repair-coordinates {--dry-run : Tampilkan jumlah data terdampak tanpa mengubah database}')]
#[Description('Perbaiki koordinat scraper dari koordinat viewport ke pin Google Place')]
class RepairScrapedCoordinatesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(RepairScrapedCoordinatesAction $repairAction): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $repairAction->handle($dryRun);

        $this->table(['Metrik', 'Jumlah'], [
            ['Kandidat dengan koordinat Google Place', $result['scanned_candidates']],
            ['Kandidat berbeda', $result['repaired_candidates']],
            ['Usaha terdampak', $result['updated_businesses']],
        ]);
        $this->info($dryRun
            ? 'Dry-run selesai. Database tidak diubah.'
            : 'Koordinat kandidat dan usaha berhasil diperbaiki.');

        return self::SUCCESS;
    }
}
