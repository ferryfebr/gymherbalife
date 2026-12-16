<?php

namespace Database\Seeders;

use App\Models\MemberTier;
use Illuminate\Database\Seeder;

class MemberTierSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            [1, 'Tier 1', 600_000, 25],
            [2, 'Tier 2', 3_000_000, 35],
            [3, 'Tier 3', 9_000_000, 42],
            [4, 'Tier 4', 20_000_000, 50],
        ];

        foreach ($tiers as [$level, $name, $minSpend, $percent]) {
            MemberTier::firstOrCreate(
                ['level' => $level],
                [
                    'name' => $name,
                    'min_spend' => $minSpend,
                    'min_points' => 0,
                    'qualification_basis' => 'spend',
                    'discount_percent' => $percent,
                    'is_active' => true,
                ]
            );
        }
    }
}
