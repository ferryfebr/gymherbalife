<?php

namespace Tests\Feature;

use App\Enums\MenuOptionKind;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_prd_t1_member_product_and_menu_discount_and_gym_pass(): void
    {
        $cashier = $this->cashier();
        $tier = $this->tier(1, 600000, 22);
        $customer = Customer::factory()->create([
            'is_member' => true,
            'member_tier_id' => $tier->id,
            'opening_spend' => 600000,
            'lifetime_spend' => 600000,
            'member_since' => today(),
        ]);
        $product = Product::factory()->create(['price' => 300000, 'stock' => 10]);
        [$menu, $variant] = $this->menuWithVariant(40000);

        $response = $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
            'customer_id' => $customer->id,
            'items' => [
                ['type' => 'product', 'id' => $product->id, 'qty' => 1],
                ['type' => 'menu', 'id' => $menu->id, 'variant_id' => $variant->id, 'qty' => 1],
            ],
            'amount_paid' => 300000,
        ]));

        $response->assertOk()->assertJsonPath('transaction.grand_total', 274000);

        $transaction = Transaction::query()->firstOrFail();
        $this->assertSame(340000, $transaction->subtotal);
        $this->assertSame(66000, $transaction->discount_total);
        $this->assertSame(274000, $transaction->grand_total);
        $this->assertSame(234000, $transaction->spend_amount);
        $this->assertSame(26000, $transaction->change_amount);
        $this->assertTrue($transaction->gym_pass_issued);
        $this->assertDatabaseHas('gym_passes', [
            'transaction_id' => $transaction->id,
            'status' => 'active',
        ]);
        $this->assertSame(9, $product->fresh()->stock);
        $this->assertSame(834000, $customer->fresh()->lifetime_spend);
    }

    public function test_prd_t2_new_customer_becomes_member_and_t3_next_transaction_gets_discount(): void
    {
        $cashier = $this->cashier();
        $this->tier(1, 600000, 22);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 650000, 'stock' => 5]);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
            'customer_id' => $customer->id,
            'items' => [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
            'amount_paid' => 650000,
        ]))->assertOk()->assertJsonPath('transaction.discount_total', 0);

        $customer->refresh();
        $this->assertTrue($customer->is_member);
        $this->assertSame(1, $customer->memberTier->level);
        $this->assertSame(650000, $customer->lifetime_spend);
        $this->assertDatabaseHas('member_tier_histories', [
            'customer_id' => $customer->id,
            'reason' => 'auto_join',
        ]);

        $cheapProduct = Product::factory()->create(['price' => 100000, 'stock' => 5]);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
            'customer_id' => $customer->id,
            'items' => [['type' => 'product', 'id' => $cheapProduct->id, 'qty' => 1]],
            'amount_paid' => 100000,
        ]))
            ->assertOk()
            ->assertJsonPath('transaction.discount_total', 22000)
            ->assertJsonPath('transaction.grand_total', 78000);
    }

    public function test_prd_t4_menu_only_gets_gym_pass_but_no_spend(): void
    {
        $cashier = $this->cashier();
        [$menu, $variant] = $this->menuWithVariant(70000);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
            'items' => [['type' => 'menu', 'id' => $menu->id, 'variant_id' => $variant->id, 'qty' => 1]],
            'amount_paid' => 70000,
        ]))
            ->assertOk()
            ->assertJsonPath('transaction.subtotal', 70000)
            ->assertJsonPath('transaction.discount_total', 0)
            ->assertJsonPath('transaction.gym_pass_issued', true);

        $this->assertSame(0, Transaction::query()->firstOrFail()->spend_amount);
    }

    public function test_prd_t5_product_below_threshold_gets_no_gym_pass(): void
    {
        $cashier = $this->cashier();
        $product = Product::factory()->create(['price' => 60000, 'stock' => 5]);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
            'items' => [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
            'amount_paid' => 60000,
        ]))
            ->assertOk()
            ->assertJsonPath('transaction.gym_pass_issued', false);

        $this->assertDatabaseCount('gym_passes', 0);
    }

    public function test_spend_can_jump_multiple_tiers_in_one_transaction(): void
    {
        $cashier = $this->cashier();
        $this->tier(1, 600000, 22);
        $this->tier(2, 3000000, 28);
        $this->tier(3, 9000000, 35);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 9500000, 'stock' => 1]);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
            'customer_id' => $customer->id,
            'items' => [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
            'amount_paid' => 10000000,
        ]))->assertOk();

        $this->assertSame(3, $customer->fresh()->memberTier->level);
    }

    public function test_client_supplied_prices_are_ignored(): void
    {
        $cashier = $this->cashier();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
            'items' => [[
                'type' => 'product',
                'id' => $product->id,
                'qty' => 1,
                'price' => 1,
                'line_total' => 1,
            ]],
            'amount_paid' => 100000,
        ]))->assertOk()->assertJsonPath('transaction.grand_total', 100000);
    }

    public function test_checkout_is_idempotent_by_client_token(): void
    {
        $cashier = $this->cashier();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10]);
        $payload = $this->payload([
            'customer_id' => $customer->id,
            'items' => [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
            'amount_paid' => 100000,
            'client_token' => 'fixed-token-123456',
        ]);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), $payload)->assertOk();
        $this->actingAs($cashier)->postJson(route('pos.checkout'), $payload)->assertOk();

        $this->assertDatabaseCount('transactions', 1);
        $this->assertSame(9, $product->fresh()->stock);
        $this->assertSame(100000, $customer->fresh()->lifetime_spend);
    }

    public function test_insufficient_stock_rejects_transaction_without_changes(): void
    {
        $cashier = $this->cashier();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 1]);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
            'customer_id' => $customer->id,
            'items' => [['type' => 'product', 'id' => $product->id, 'qty' => 2]],
            'amount_paid' => 200000,
        ]))->assertStatus(422)->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(0, $customer->fresh()->lifetime_spend);
    }

    public function test_two_checkouts_for_same_customer_accumulate_spend(): void
    {
        $cashier = $this->cashier();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10]);

        foreach ([1, 2] as $round) {
            $this->actingAs($cashier)->postJson(route('pos.checkout'), $this->payload([
                'client_token' => 'sequential-token-'.$round,
                'customer_id' => $customer->id,
                'items' => [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                'amount_paid' => 100000,
            ]))->assertOk();
        }

        $this->assertSame(200000, $customer->fresh()->lifetime_spend);
        $this->assertSame(8, $product->fresh()->stock);
    }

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

    private function tier(int $level, int $minSpend, int $percent): MemberTier
    {
        return MemberTier::create([
            'name' => 'Tier '.$level,
            'level' => $level,
            'min_spend' => $minSpend,
            'discount_percent' => $percent,
            'is_active' => true,
        ]);
    }

    /**
     * @return array{0: Menu, 1: MenuOption}
     */
    private function menuWithVariant(int $price): array
    {
        $menu = Menu::factory()->create(['is_active' => true]);
        $variant = MenuOption::factory()->create([
            'menu_id' => $menu->id,
            'kind' => MenuOptionKind::Variant,
            'name' => 'Varian',
            'price' => $price,
            'is_active' => true,
        ]);

        return [$menu, $variant];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'client_token' => Str::uuid()->toString(),
            'payment_method' => 'cash',
            'amount_paid' => 1000000,
            'items' => [],
        ], $overrides);
    }
}
