<?php

namespace Database\Factories;

use App\Enums\TierQualificationBasis;
use App\Models\MemberTier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberTier>
 */
class MemberTierFactory extends Factory
{
    protected $model = MemberTier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Tier '.fake()->unique()->numberBetween(1, 1000),
            'level' => fake()->unique()->numberBetween(1, 1000),
            'min_spend' => fake()->numberBetween(0, 10000000),
            'min_points' => 0,
            'qualification_basis' => TierQualificationBasis::Spend,
            'discount_percent' => fake()->randomFloat(2, 0, 30),
            'is_active' => true,
        ];
    }
}
