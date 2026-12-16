<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('62812########'),
            'ktp_photo_path' => null,
            'notes' => null,
            'is_member' => false,
            'member_tier_id' => null,
            'opening_spend' => 0,
            'lifetime_spend' => 0,
            'points' => 0,
            'points_year' => null,
            'member_since' => null,
            'created_by' => User::factory()->owner(),
        ];
    }
}
