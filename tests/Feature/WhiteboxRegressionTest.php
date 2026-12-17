<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use App\Services\ShiftService;
use App\Services\VoidService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhiteboxRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_void_transaction_succeeds_even_if_product_was_soft_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'void-deleted-product-token',
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 2]],
                paymentMethod: PaymentMethod::Cash,
                amountPaid: 200000,
            ),
            $cashier
        );

        $this->assertSame(3, $product->fresh()->stock);

        $product->delete();
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        app(VoidService::class)->void($transaction, 'Koreksi setelah produk dihapus', $owner);

        $this->assertTrue($transaction->fresh()->isVoid());
        $this->assertSame(5, Product::withTrashed()->findOrFail($product->id)->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'void_return',
            'qty' => 2,
            'stock_after' => 5,
        ]);
    }

    public function test_owner_cash_movement_is_attached_to_the_active_shift_used_for_balance_check(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $shift = Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'cash-shift-token',
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                amountPaid: 100000,
                shiftId: $shift->id,
            ),
            $cashier
        );

        $this->assertSame(100000, app(ShiftService::class)->expectedCash($shift));

        $this->actingAs($owner)
            ->post(route('admin.finance.cash.store'), [
                'type' => 'out',
                'amount' => 40000,
                'note' => 'Setor kas',
            ])
            ->assertRedirect(route('admin.finance.index'));

        $this->assertDatabaseHas('cash_movements', [
            'type' => 'out',
            'amount' => 40000,
            'shift_id' => $shift->id,
        ]);
        $this->assertSame(60000, app(ShiftService::class)->expectedCash($shift->fresh()));
    }
}
