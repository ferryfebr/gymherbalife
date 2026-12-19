<?php

namespace Database\Factories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->numberBetween(15000, 100000),
            'cost' => fake()->numberBetween(5000, 50000),
            'stock' => fake()->numberBetween(5, 50),
            'is_active' => true,
        ];
    }
}
