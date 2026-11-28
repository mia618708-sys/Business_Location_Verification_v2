<?php

namespace App\Console\Commands;

use App\Actions\Search\ReconcileLocationDataAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('locations:reconcile {--apply : Terapkan perubahan; tanpa opsi ini command hanya dry-run}')]
#[Description('Rekonsiliasi status, bukti koordinat, dan confidence data lokasi secara idempoten')]
class ReconcileLocationDataCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ReconcileLocationDataAction $reconcileAction): int
    {
        $apply = (bool) $this->option('apply');
        $result = $reconcileAction->handle(dryRun: ! $apply);

        $this->info($apply ? 'Mode: APPLY' : 'Mode: DRY RUN');
        $this->table(['Metrik', 'Jumlah'], [
            ['Usaha dipindai', $result['scanned_businesses']],
            ['Status lama dipetakan', $result['status_mapped']],
            ['Lokasi tidak valid dibersihkan', $result['invalid_locations_cleared']],
            ['Kandidat identitas diturunkan ke review', $result['identity_candidates_downgraded']],
            ['Confidence disinkronkan', $result['confidence_synced']],
            ['Isu koordinat baru', $result['suspicious_coordinates_flagged']],
        ]);
        $this->info($apply
            ? 'Rekonsiliasi berhasil diterapkan.'
            : 'Dry-run selesai. Database tidak diubah.');

        return self::SUCCESS;
    }
}
