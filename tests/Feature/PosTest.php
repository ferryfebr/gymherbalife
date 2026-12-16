<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    private function cashier(): User
    {
        $cashier = User::factory()->cashier()->create();

        Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);

        return $cashier;
    }

    public function test_pos_page_renders_for_cashier(): void
    {
        $cashier = $this->cashier();

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Kasir');
    }

    public function test_customer_search_does_not_expose_ktp_path(): void
    {
        $cashier = $this->cashier();
        $customer = Customer::factory()->create([
            'name' => 'Budi Pencarian',
            'phone' => '6281200000001',
            'ktp_photo_path' => 'ktp/rahasia.jpg',
        ]);

        $response = $this->actingAs($cashier)->getJson(
            route('pos.customers.search', ['q' => 'Budi'])
        );

        $response->assertOk()
            ->assertJsonFragment(['name' => 'Budi Pencarian'])
            ->assertJsonMissingPath('customers.0.ktp_photo_path');

        $this->assertSame($customer->id, $response->json('customers.0.id'));
    }

    public function test_cashier_can_quick_create_customer(): void
    {
        $cashier = $this->cashier();

        $response = $this->actingAs($cashier)->postJson(route('pos.customers.store'), [
            'name' => 'Customer Cepat',
            'phone' => '0812-9999-0000',
        ]);

        $response->assertCreated()
            ->assertJsonPath('customer.name', 'Customer Cepat')
            ->assertJsonPath('customer.phone', '6281299990000')
            ->assertJsonMissingPath('customer.ktp_photo_path');

        $this->assertDatabaseHas('customers', [
            'phone' => '6281299990000',
            'created_by' => $cashier->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'customer.created']);
    }

    public function test_item_search_returns_products_and_menus(): void
    {
        $cashier = $this->cashier();
        Product::factory()->create(['name' => 'Produk Cari', 'price' => 100000, 'points' => 15.25]);
        $menu = Menu::factory()->create(['name' => 'Menu Cari']);
        MenuOption::factory()->create([
            'menu_id' => $menu->id,
            'name' => 'Varian Cari',
            'price' => 20000,
        ]);

        $response = $this->actingAs($cashier)->getJson(
            route('pos.items.search', ['q' => 'Cari'])
        );

        $response->assertOk()
            ->assertJsonFragment(['name' => 'Produk Cari', 'points' => '15.25'])
            ->assertJsonFragment(['name' => 'Menu Cari']);
    }
}
