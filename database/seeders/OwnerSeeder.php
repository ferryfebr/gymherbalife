<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEED_OWNER_PASSWORD');

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException(
                'Set SEED_OWNER_PASSWORD (minimal 12 karakter) di .env sebelum seeding.'
            );
        }

        User::firstOrCreate(
            ['username' => env('SEED_OWNER_USERNAME', 'owner')],
            [
                'name' => env('SEED_OWNER_NAME', 'Owner'),
                'password' => Hash::make($password),
                'role' => Role::Owner,
                'is_active' => true,
                'must_change_password' => true,
            ]
        );
    }
}
