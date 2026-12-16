<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\MembershipService;
use Illuminate\Console\Command;

class ResetAnnualPoints extends Command
{
    protected $signature = 'points:reset {--dry-run : Tampilkan jumlah customer tanpa mengubah data}';

    protected $description = 'Reset poin tahunan seluruh customer tanpa mengubah tier';

    public function handle(MembershipService $membership): int
    {
        $year = now()->year;

        if ($this->option('dry-run')) {
            $count = Customer::query()
                ->where(function ($query) use ($year) {
                    $query->whereNull('points_year')->orWhere('points_year', '!=', $year);
                })
                ->count();

            $this->info("{$count} customer akan direset poinnya untuk tahun {$year}.");

            return self::SUCCESS;
        }

        $count = $membership->resetAnnualPoints($year);

        $this->info("Selesai. {$count} customer direset poinnya untuk tahun {$year}. Tier tidak berubah.");

        return self::SUCCESS;
    }
}
