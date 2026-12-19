<?php

namespace Database\Seeders;

use App\Models\MemberTier;
use Illuminate\Database\Seeder;

class MemberTierSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            [1, 'Diskon 25%', 600_000, 25],
            [2, 'Diskon 35%', 3_000_000, 35],
            [3, 'Diskon 42%', 9_000_000, 42],
            [4, 'Diskon 50%', 20_000_000, 50],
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
