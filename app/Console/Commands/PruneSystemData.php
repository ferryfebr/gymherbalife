<?php

namespace App\Console\Commands;

use App\Services\SystemPruneService;
use Illuminate\Console\Command;

class PruneSystemData extends Command
{
    protected $signature = 'system:prune {--dry-run : Tampilkan jumlah data yang akan dibersihkan tanpa menghapus}';

    protected $description = 'Bersihkan cache, sesi kedaluwarsa, log lama, dan data teknis agar database hosting tetap ringan';

    public function handle(SystemPruneService $pruner): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $results = $pruner->prune($dryRun);

        $this->info($dryRun ? 'Simulasi pembersihan data sistem:' : 'Pembersihan data sistem selesai:');

        foreach ($results as $name => $count) {
            $this->line("- {$name}: {$count}");
        }

        return self::SUCCESS;
    }
}
