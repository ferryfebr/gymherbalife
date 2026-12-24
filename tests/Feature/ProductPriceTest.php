<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Product;
use App\Models\ProductTierPrice;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\MemberTierSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_price_list_page_with_manual_input_columns(): void
    {
        $owner = User::factory()->owner()->create();
        $this->seed(MemberTierSeeder::class);
        $this->seed(CatalogSeeder::class);

        $response = $this->actingAs($owner)->get(route('admin.products.prices'));

        $response->assertOk()
            ->assertSee('Daftar Harga')
            ->assertSee('HPP (Rp)')
            ->assertSee('VP')
            ->assertSee('Retail (Rp)')
            ->assertSee('25%')
            ->assertSee('35%')
            ->assertSee('42%')
            ->assertSee('50%')
            ->assertSee('F1 SHAKE')
            ->assertSee('rows[');
    }

    public function test_owner_can_bulk_update_product_prices_and_manual_discount_prices(): void
    {
        $owner = User::factory()->owner()->create();
        $tier25 = MemberTier::factory()->create(['level' => 1, 'discount_percent' => 25, 'name' => 'Diskon 25%']);
        $tier35 = MemberTier::factory()->create(['level' => 2, 'discount_percent' => 35, 'name' => 'Diskon 35%']);
        $product = Product::factory()->create([
            'name' => 'F1 SHAKE',
            'price' => 625710,
            'cost' => 0,
            'points' => 23.95,
        ]);

        $this->actingAs($owner)->put(route('admin.products.prices.update'), [
            'rows' => [
                $product->id => [
                    'id' => $product->id,
                    'cost' => '120000',
                    'price' => '630000',
                    'points' => '24.10',
                    'tier_prices' => [
                        $tier25->id => '490000',
                        $tier35->id => '435000',
                    ],
                ],
            ],
        ])->assertRedirect(route('admin.products.prices'));

        $product->refresh();
        $this->assertSame(120000, $product->cost);
        $this->assertSame(630000, $product->price);
        $this->assertSame('24.10', $product->points);

        $this->assertDatabaseHas('product_tier_prices', [
            'product_id' => $product->id,
            'member_tier_id' => $tier25->id,
            'price' => 490000,
        ]);
        $this->assertDatabaseHas('product_tier_prices', [
            'product_id' => $product->id,
            'member_tier_id' => $tier35->id,
            'price' => 435000,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product.prices_updated']);
    }

    public function test_product_form_can_save_manual_tier_prices(): void
    {
        $owner = User::factory()->owner()->create();
        $tier25 = MemberTier::factory()->create(['level' => 1, 'discount_percent' => 25, 'name' => 'Diskon 25%']);

        $this->actingAs($owner)->post(route('admin.products.store'), [
            'name' => 'F1 SHAKE',
            'description' => 'VP 23,95',
            'cost' => '0',
            'price' => '625710',
            'points' => '23.95',
            'stock' => '0',
            'is_active' => '1',
            'tier_prices' => [$tier25->id => '485764'],
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('name', 'F1 SHAKE')->firstOrFail();

        $this->assertDatabaseHas('product_tier_prices', [
            'product_id' => $product->id,
            'member_tier_id' => $tier25->id,
            'price' => 485764,
        ]);
    }

    public function test_member_checkout_uses_manual_discount_price_instead_of_percent_calculation(): void
    {
        $this->seed(SettingSeeder::class);

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);
        $tier25 = MemberTier::create([
            'name' => 'Diskon 25%',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 25,
            'is_active' => true,
        ]);
        $member = Customer::factory()->create([
            'created_by' => $owner->id,
            'is_member' => true,
            'member_tier_id' => $tier25->id,
            'opening_spend' => 600000,
            'lifetime_spend' => 600000,
            'member_since' => today(),
        ]);
        $product = Product::factory()->create([
            'name' => 'F1 SHAKE',
            'price' => 625710,
            'cost' => 0,
            'stock' => 5,
        ]);
        $product->tierPrices()->create([
            'member_tier_id' => $tier25->id,
            'price' => 485764,
        ]);

        $nonMember = Customer::factory()->create(['created_by' => $owner->id]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                customerId: $member->id,
                amountPaid: 625710,
            ),
            $cashier
        );

        $this->assertSame(625710, $transaction->subtotal);
        $this->assertSame(139946, $transaction->discount_total);
        $this->assertSame(485764, $transaction->grand_total);
        $this->assertSame(485764, $transaction->spend_amount);
        $this->assertSame(139946, $transaction->change_amount);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'unit_price' => 625710,
            'discount_percent' => 25,
            'discount_amount' => 139946,
            'line_total' => 485764,
        ]);

        $second = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                customerId: $nonMember->id,
                amountPaid: 625710,
            ),
            $cashier
        );

        $this->assertSame(0, $second->discount_total);
        $this->assertSame(625710, $second->grand_total);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(Transaction::query()->count(), 2);
    }

    public function test_changing_discount_name_does_not_delete_product_prices_or_change_fixed_price(): void
    {
        $this->seed(SettingSeeder::class);

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);
        $tier = MemberTier::create([
            'name' => 'Diskon 31%',
            'level' => 2,
            'min_spend' => 3000000,
            'discount_percent' => 31,
            'is_active' => true,
        ]);
        $product = Product::factory()->create([
            'name' => 'F2 MULTIVITAMIN',
            'price' => 669660,
            'stock' => 5,
        ]);
        $product->tierPrices()->create(['member_tier_id' => $tier->id, 'price' => 456182]);
        $member = Customer::factory()->create([
            'created_by' => $owner->id,
            'is_member' => true,
            'member_tier_id' => $tier->id,
            'opening_spend' => 3000000,
            'lifetime_spend' => 3000000,
            'member_since' => today(),
        ]);

        $this->actingAs($owner)->put(route('admin.tiers.update', $tier), [
            'discount_percent' => 35,
            'min_spend' => 3000000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.tiers.index'));

        $tier->refresh();
        $this->assertSame('Diskon 35%', $tier->name);
        $this->assertDatabaseHas('product_tier_prices', [
            'product_id' => $product->id,
            'member_tier_id' => $tier->id,
            'price' => 456182,
        ]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                customerId: $member->id,
                amountPaid: 669660,
            ),
            $cashier
        );

        $this->assertSame(456182, $transaction->grand_total);
        $this->assertSame(213478, $transaction->discount_total);
    }

    public function test_product_without_manual_discount_price_is_not_auto_calculated(): void
    {
        $this->seed(SettingSeeder::class);

        $cashier = User::factory()->cashier()->create();
        Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);
        $tier = MemberTier::create([
            'name' => 'Diskon 25%',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 25,
            'is_active' => true,
        ]);
        $member = Customer::factory()->create([
            'is_member' => true,
            'member_tier_id' => $tier->id,
            'opening_spend' => 600000,
            'lifetime_spend' => 600000,
            'member_since' => today(),
        ]);
        $product = Product::factory()->create(['price' => 625710, 'stock' => 5]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                customerId: $member->id,
                amountPaid: 625710,
            ),
            $cashier
        );

        $this->assertSame(0, $transaction->discount_total);
        $this->assertSame(625710, $transaction->grand_total);
    }

    public function test_backfill_migration_fills_missing_prices_for_typo_tier_and_preserves_existing_prices(): void
    {
        $this->seed(MemberTierSeeder::class);

        $tier31 = MemberTier::query()->where('level', 2)->firstOrFail();
        $tier31->update(['name' => 'Diskon 31%', 'discount_percent' => 31]);

        $product = Product::factory()->create([
            'name' => 'F1 SHAKE',
            'price' => 625710,
            'cost' => 0,
            'stock' => 0,
        ]);
        $tier25 = MemberTier::query()->where('level', 1)->firstOrFail();
        $product->tierPrices()->create(['member_tier_id' => $tier25->id, 'price' => 499999]);

        $migration = require database_path('migrations/2026_12_24_000002_backfill_missing_product_tier_prices.php');
        $migration->up();

        $this->assertDatabaseHas('product_tier_prices', [
            'product_id' => $product->id,
            'member_tier_id' => $tier31->id,
            'price' => 429786,
        ]);
        $this->assertDatabaseHas('product_tier_prices', [
            'product_id' => $product->id,
            'member_tier_id' => $tier25->id,
            'price' => 499999,
        ]);

        $tier31->update(['name' => 'Diskon 35%', 'discount_percent' => 35]);

        $this->assertDatabaseHas('product_tier_prices', [
            'product_id' => $product->id,
            'member_tier_id' => $tier31->id,
            'price' => 429786,
        ]);
    }

    public function test_pos_item_search_returns_manual_tier_prices_for_products(): void
    {
        $this->seed(SettingSeeder::class);

        $cashier = User::factory()->cashier()->create();
        Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);
        $tier25 = MemberTier::factory()->create(['level' => 1, 'discount_percent' => 25]);
        $product = Product::factory()->create([
            'name' => 'F1 SHAKE',
            'price' => 625710,
            'stock' => 5,
        ]);
        $product->tierPrices()->create(['member_tier_id' => $tier25->id, 'price' => 485764]);

        $response = $this->actingAs($cashier)->getJson(route('pos.items.search', ['q' => 'F1']));

        $response->assertOk()
            ->assertJsonPath('items.0.name', 'F1 SHAKE')
            ->assertJsonPath("items.0.tier_prices.{$tier25->id}", 485764);
    }

    public function test_catalog_seeder_populates_all_manual_tier_prices(): void
    {
        $this->seed(MemberTierSeeder::class);
        $this->seed(CatalogSeeder::class);

        $tiers = MemberTier::query()->get()->keyBy(fn (MemberTier $tier) => (int) round((float) $tier->discount_percent));
        $product = Product::query()->where('name', 'F1 SHAKE')->firstOrFail();
        $prices = $product->tierPrices()->pluck('price', 'member_tier_id');

        $this->assertSame(485764, (int) $prices[$tiers[25]->id]);
        $this->assertSame(429786, (int) $prices[$tiers[35]->id]);
        $this->assertSame(390602, (int) $prices[$tiers[42]->id]);
        $this->assertSame(345821, (int) $prices[$tiers[50]->id]);

        $smooth = Product::query()->where('name', 'SHARPSPEARMINT')->firstOrFail();
        $this->assertSame(148110, $smooth->tierPrices()->where('member_tier_id', $tiers[25]->id)->value('price'));
        $this->assertSame(95880, $smooth->tierPrices()->where('member_tier_id', $tiers[50]->id)->value('price'));
        $this->assertSame(17 * 4, ProductTierPrice::query()->count());
    }
}
