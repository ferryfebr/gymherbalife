<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'Owner',
                'password' => 'owner123',
                'role' => Role::Owner,
                'is_active' => true,
                'must_change_password' => app()->isProduction(),
            ]
        );
    }
}
