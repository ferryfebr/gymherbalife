<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di production.');
        }

        $this->call([
            DemoCashierSeeder::class,
            CatalogSeeder::class,
            DemoCustomerSeeder::class,
            DemoTransactionSeeder::class,
        ]);
    }
}
