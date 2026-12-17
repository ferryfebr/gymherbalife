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
        $this->seed(ProductionSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(40, Transaction::query()->count());
        $this->assertSame(2, Transaction::query()->where('status', 'void')->count());
        $this->assertSame(4, Customer::query()->count());
        $this->assertSame(17, Product::query()->count());
        $this->assertSame(2, Menu::query()->count());
        $this->assertDatabaseHas('users', ['username' => 'kasir']);
        $this->assertDatabaseHas('gym_passes', ['status' => 'active']);

        $f1 = Product::query()->where('name', 'F1 - Shake')->firstOrFail();
        $this->assertSame(625710, $f1->price);
        $this->assertSame(345821, $f1->cost);
        $this->assertSame('23.95', $f1->points);

        $sharp = Product::query()->where('name', 'Sharppearmint')->firstOrFail();
        $this->assertSame(151790, $sharp->price);
        $this->assertSame(81922, $sharp->cost);
        $this->assertSame('15.75', $sharp->points);

        $this->seed(DemoSeeder::class);

        $this->assertSame(40, Transaction::query()->count());
        $this->assertSame(4, Customer::query()->count());
        $this->assertSame(1, User::query()->where('username', 'kasir')->count());
    }
}
