<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class LazyLoadingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Model::preventLazyLoading(false);
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_main_pages_render_without_lazy_loading(): void
    {
        $this->seed(SettingSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-29 10:00', config('app.timezone')));

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $tier = MemberTier::create([
            'name' => 'Diskon 25%',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 25,
            'is_active' => true,
        ]);
        $customer = Customer::factory()->create([
            'name' => 'Member Lazy Load',
            'is_member' => true,
            'member_tier_id' => $tier->id,
            'opening_spend' => 600000,
            'lifetime_spend' => 600000,
            'member_since' => today(),
            'created_by' => $owner->id,
        ]);
        $product = Product::factory()->create(['name' => 'F1 SHAKE', 'price' => 100000, 'cost' => 40000, 'stock' => 10]);
        $product->tierPrices()->create(['member_tier_id' => $tier->id, 'price' => 75000]);
        $menu = Menu::factory()->create(['name' => 'Menu Lazy', 'price' => 50000, 'cost' => 20000, 'stock' => 10, 'is_active' => true]);
        Shift::create([
            'user_id' => $owner->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => 'open',
        ]);
        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [
                    ['type' => 'product', 'id' => $product->id, 'qty' => 1],
                    ['type' => 'menu', 'id' => $menu->id, 'qty' => 1],
                ],
                paymentMethod: PaymentMethod::Cash,
                customerId: $customer->id,
                amountPaid: 200000,
            ),
            $cashier
        );
        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => 'product.updated',
            'description' => 'Produk F1 SHAKE diubah',
            'meta' => ['changes' => ['price' => ['old' => 100000, 'new' => 120000]]],
            'created_at' => now(),
        ]);

        $this->assertNotNull($transaction->fresh()->gymPass);

        Model::preventLazyLoading(true);

        $urls = [
            route('admin.dashboard'),
            route('admin.reports.daily'),
            route('admin.reports.top-products'),
            route('admin.reports.members'),
            route('admin.finance.index'),
            route('admin.logs.index'),
            route('admin.settings.edit'),
            route('admin.products.index'),
            route('admin.products.prices'),
            route('admin.products.edit', $product),
            route('admin.menus.index'),
            route('admin.members.index'),
            route('admin.members.show', $customer),
            route('admin.tiers.index'),
            route('admin.cashiers.index'),
            route('transactions.index'),
            route('transactions.show', $transaction),
            route('shifts.index'),
            route('pos.index'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }
}
