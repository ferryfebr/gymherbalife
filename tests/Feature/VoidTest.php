<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Menu;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use App\Services\VoidService;
use Database\Seeders\SettingSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoidTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_owner_void_restores_stock_cancels_pass_recalculates_spend_and_keeps_tier(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $tier = MemberTier::create([
            'name' => 'Tier 1',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 22,
            'is_active' => true,
        ]);
        $customer = Customer::factory()->create([
            'created_by' => $owner->id,
            'is_member' => true,
            'member_tier_id' => $tier->id,
            'opening_spend' => 600000,
            'lifetime_spend' => 600000,
            'member_since' => today(),
        ]);
        $product = Product::factory()->create(['price' => 300000, 'stock' => 5, 'points' => 10.25]);
        $product->tierPrices()->create(['member_tier_id' => $tier->id, 'price' => 234000]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'void-test-token',
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                customerId: $customer->id,
                amountPaid: 300000,
            ),
            $cashier
        );

        $this->assertSame(4, $product->fresh()->stock);
        $this->assertTrue($transaction->gym_pass_issued);
        $this->assertSame(834000, $customer->fresh()->lifetime_spend);
        $this->assertSame('10.25', $customer->fresh()->points);

        app(VoidService::class)->void($transaction, 'Salah input', $owner);

        $transaction->refresh();
        $customer->refresh();

        $this->assertTrue($transaction->isVoid());
        $this->assertSame('Salah input', $transaction->void_reason);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('void', $transaction->gymPass->fresh()->status->value);
        $this->assertSame(600000, $customer->lifetime_spend);
        $this->assertSame('0.00', $customer->points);
        $this->assertSame($tier->id, $customer->member_tier_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'transaction.voided']);
    }

    public function test_void_restores_menu_stock(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $menu = Menu::factory()->create([
            'price' => 55000,
            'cost' => 27500,
            'stock' => 5,
            'is_active' => true,
        ]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'void-menu-stock-token',
                items: [['type' => 'menu', 'id' => $menu->id, 'qty' => 2]],
                paymentMethod: PaymentMethod::Cash,
                amountPaid: 110000,
            ),
            $cashier
        );

        $this->assertSame(3, $menu->fresh()->stock);

        app(VoidService::class)->void($transaction, 'Salah input menu', $owner);

        $this->assertSame(5, $menu->fresh()->stock);
        $this->assertDatabaseHas('menu_stock_movements', [
            'menu_id' => $menu->id,
            'type' => 'void_return',
            'qty' => 2,
            'stock_after' => 5,
            'reference_type' => 'transaction',
            'reference_id' => $transaction->id,
        ]);
    }

    public function test_cashier_cannot_void_transaction(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);
        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'void-auth-token',
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                amountPaid: 100000,
            ),
            $cashier
        );

        $this->expectException(AuthorizationException::class);

        app(VoidService::class)->void($transaction, 'Coba void', $cashier);
    }
}
