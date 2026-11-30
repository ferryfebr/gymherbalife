<?php

namespace Database\Seeders;

use App\Models\MemberTier;
use Illuminate\Database\Seeder;

class MemberTierSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            [1, 'Tier 1', 600_000, 22],
            [2, 'Tier 2', 3_000_000, 28],
            [3, 'Tier 3', 9_000_000, 35],
            [4, 'Tier 4', 20_000_000, 42],
            [5, 'Tier 5', 40_000_000, 50],
        ];

        foreach ($tiers as [$level, $name, $minSpend, $percent]) {
            MemberTier::firstOrCreate(
                ['level' => $level],
                [
                    'name' => $name,
                    'min_spend' => $minSpend,
                    'discount_percent' => $percent,
                    'is_active' => true,
                ]
            );
        }
    }
}
