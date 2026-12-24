<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MemberTier;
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

        $this->assertSame(17, Product::query()->count());
        $this->assertSame(13, Menu::query()->count());

        $tier25 = MemberTier::query()->where('discount_percent', 25)->firstOrFail();
        $f1 = Product::query()->where('name', 'F1 SHAKE')->firstOrFail();
        $this->assertSame(625710, $f1->price);
        $this->assertSame(0, $f1->cost);
        $this->assertSame(0, $f1->stock);
        $this->assertSame('23.95', $f1->points);
        $this->assertSame(485764, $f1->tierPrices()->where('member_tier_id', $tier25->id)->value('price'));

        $sharp = Product::query()->where('name', 'SHARPSPEARMINT')->firstOrFail();
        $this->assertSame(191760, $sharp->price);
        $this->assertSame(0, $sharp->cost);
        $this->assertSame(0, $sharp->stock);
        $this->assertSame('15.75', $sharp->points);

        $smoothies = Menu::query()->where('name', 'Smoothies')->firstOrFail();
        $this->assertSame(55000, $smoothies->price);
        $this->assertSame(0, $smoothies->cost);
        $this->assertSame(0, $smoothies->stock);

        $this->seed(DemoSeeder::class);

        $this->assertSame(40, Transaction::query()->count());
        $this->assertSame(2, Transaction::query()->where('status', 'void')->count());
        $this->assertSame(4, Customer::query()->count());
        $this->assertSame(17, Product::query()->count());
        $this->assertSame(13, Menu::query()->count());
        $this->assertDatabaseHas('users', ['username' => 'kasir']);
        $this->assertDatabaseHas('gym_passes', ['status' => 'active']);

        $this->seed(DemoSeeder::class);

        $this->assertSame(40, Transaction::query()->count());
        $this->assertSame(4, Customer::query()->count());
        $this->assertSame(1, User::query()->where('username', 'kasir')->count());
    }
}
