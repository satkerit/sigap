<?php

namespace App\Console\Commands;

use App\Services\Contracts\PortfolioSyncInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cbs:sync')]
#[Description('Menyinkronkan portofolio pembiayaan bermasalah dari sumber CBS.')]
class SyncCbsPortfolioCommand extends Command
{
    /**
     * Menjalankan sinkronisasi portofolio CBS terjadwal.
     */
    public function handle(PortfolioSyncInterface $sync): int
    {
        $stats = $sync->sync();

        $this->info(sprintf(
            'Sinkronisasi CBS selesai — dibuat: %d, diperbarui: %d, dilewati: %d.',
            $stats['created'],
            $stats['updated'],
            $stats['skipped'],
        ));

        return self::SUCCESS;
    }
}
