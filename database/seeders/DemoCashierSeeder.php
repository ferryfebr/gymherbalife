<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoCashierSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'kasir1'],
            [
                'name' => 'Kasir Sari',
                'password' => 'password-demo-123',
                'role' => Role::Cashier,
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
    }
}
