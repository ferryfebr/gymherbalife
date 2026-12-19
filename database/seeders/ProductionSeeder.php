<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            MemberTierSeeder::class,
            OwnerSeeder::class,
            CatalogSeeder::class,
        ]);
    }
}
