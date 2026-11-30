<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_populates_data_and_is_idempotent(): void
    {
        $this->setEnv('SEED_OWNER_USERNAME', 'owner_demo');
        $this->setEnv('SEED_OWNER_NAME', 'Owner Demo');
        $this->setEnv('SEED_OWNER_PASSWORD', 'owner-password-123');

        try {
            $this->seed(ProductionSeeder::class);
            $this->seed(DemoSeeder::class);

            $this->assertSame(40, Transaction::query()->count());
            $this->assertSame(2, Transaction::query()->where('status', 'void')->count());
            $this->assertSame(4, Customer::query()->count());
            $this->assertSame(6, Product::query()->count());
            $this->assertSame(2, Menu::query()->count());
            $this->assertDatabaseHas('users', ['username' => 'kasir1']);
            $this->assertDatabaseHas('gym_passes', ['status' => 'active']);

            $this->seed(DemoSeeder::class);

            $this->assertSame(40, Transaction::query()->count());
            $this->assertSame(4, Customer::query()->count());
            $this->assertSame(1, User::query()->where('username', 'kasir1')->count());
        } finally {
            $this->unsetEnv('SEED_OWNER_USERNAME');
            $this->unsetEnv('SEED_OWNER_NAME');
            $this->unsetEnv('SEED_OWNER_PASSWORD');
        }
    }

    private function setEnv(string $key, string $value): void
    {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    private function unsetEnv(string $key): void
    {
        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
    }
}
