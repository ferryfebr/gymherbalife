<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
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

    public function test_item_search_returns_products_and_menus_with_direct_price_and_stock(): void
    {
        $cashier = $this->cashier();
        Product::factory()->create(['name' => 'PRODUK CARI', 'price' => 100000, 'stock' => 6, 'points' => 15.25]);
        Menu::factory()->create(['name' => 'Menu Cari', 'price' => 20000, 'cost' => 10000, 'stock' => 9]);

        $response = $this->actingAs($cashier)->getJson(
            route('pos.items.search', ['q' => 'Cari'])
        );

        $response->assertOk()
            ->assertJsonFragment(['name' => 'PRODUK CARI', 'points' => '15.25', 'stock' => 6])
            ->assertJsonFragment(['name' => 'Menu Cari', 'price' => 20000, 'stock' => 9])
            ->assertJsonMissingPath('items.1.variants');
    }
}
