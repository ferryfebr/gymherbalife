<?php

namespace Database\Factories;

use App\Enums\MenuOptionKind;
use App\Models\Menu;
use App\Models\MenuOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuOption>
 */
class MenuOptionFactory extends Factory
{
    protected $model = MenuOption::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'menu_id' => Menu::factory(),
            'kind' => MenuOptionKind::Variant,
            'name' => fake()->words(2, true),
            'price' => fake()->numberBetween(5000, 50000),
            'cost' => fake()->numberBetween(2000, 30000),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function addon(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => MenuOptionKind::Addon,
        ]);
    }
}
