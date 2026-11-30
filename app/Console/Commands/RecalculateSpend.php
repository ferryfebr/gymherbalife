<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\MembershipService;
use Illuminate\Console\Command;

class RecalculateSpend extends Command
{
    protected $signature = 'spend:recalculate {--dry-run : Tampilkan selisih tanpa mengubah data}';

    protected $description = 'Hitung ulang total belanja dan tier seluruh customer';

    public function handle(MembershipService $membership): int
    {
        if ($this->option('dry-run')) {
            $differences = 0;

            Customer::query()->chunkById(100, function ($customers) use ($membership, &$differences) {
                foreach ($customers as $customer) {
                    if ($membership->expectedLifetimeSpend($customer) !== (int) $customer->lifetime_spend) {
                        $differences++;
                    }
                }
            });

            $this->info("Selisih total belanja: {$differences} customer.");

            return self::SUCCESS;
        }

        $changed = $membership->reevaluateAllTiers();

        $this->info("Selesai. {$changed} customer naik tier.");

        return self::SUCCESS;
    }
}
