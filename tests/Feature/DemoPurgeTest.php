<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoPurgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_purge_removes_demo_data_but_keeps_products_and_real_transactions(): void
    {
        $this->seed(SettingSeeder::class);

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['name' => 'Produk Asli', 'price' => 100000, 'stock' => 10]);

        $demoCustomer = Customer::factory()->create([
            'name' => 'Rina Wijaya',
            'phone' => '6281356712201',
            'created_by' => $owner->id,
        ]);

        $demoMenu = Menu::factory()->create(['name' => 'Shake Vanila', 'price' => 25000, 'cost' => 10000, 'stock' => 5, 'is_active' => true]);
        $realMenu = Menu::factory()->create(['name' => 'Menu Asli', 'price' => 30000, 'cost' => 12000, 'stock' => 5, 'is_active' => true]);

        $checkout = app(CheckoutService::class);

        $demoTransaction = $checkout->complete(
            new CheckoutData(
                clientToken: 'demo-transaction-test-1',
                items: [
                    ['type' => 'product', 'id' => $product->id, 'qty' => 2],
                    ['type' => 'menu', 'id' => $demoMenu->id, 'qty' => 1],
                ],
                paymentMethod: PaymentMethod::Cash,
                customerId: $demoCustomer->id,
                amountPaid: 250000,
            ),
            $cashier
        );

        $realTransaction = $checkout->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [
                    ['type' => 'product', 'id' => $product->id, 'qty' => 1],
                    ['type' => 'menu', 'id' => $realMenu->id, 'qty' => 1],
                ],
                paymentMethod: PaymentMethod::Cash,
                amountPaid: 130000,
            ),
            $cashier
        );

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame(4, $demoMenu->fresh()->stock);
        $this->assertSame(4, $realMenu->fresh()->stock);

        $this->artisan('demo:purge')->assertSuccessful();

        $this->assertDatabaseMissing('transactions', ['id' => $demoTransaction->id]);
        $this->assertDatabaseHas('transactions', ['id' => $realTransaction->id]);
        $this->assertDatabaseMissing('customers', ['id' => $demoCustomer->id]);
        $this->assertDatabaseMissing('menus', ['id' => $demoMenu->id]);
        $this->assertDatabaseHas('menus', ['id' => $realMenu->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertSame(9, $product->fresh()->stock);
        $this->assertSame(4, $realMenu->fresh()->stock);
        $this->assertSame(1, Transaction::query()->count());
        $this->assertDatabaseHas('transaction_items', ['transaction_id' => $realTransaction->id]);
        $this->assertDatabaseMissing('stock_movements', ['reference_id' => $demoTransaction->id]);
        $this->assertDatabaseHas('stock_movements', ['reference_id' => $realTransaction->id]);
        $this->assertDatabaseMissing('menu_stock_movements', ['reference_id' => $demoTransaction->id]);
        $this->assertDatabaseHas('menu_stock_movements', ['reference_id' => $realTransaction->id]);
    }
}
