<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\GymPass;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class GymPassRuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_buying_monthly_keyword_product_gets_one_month_gym_access(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 20:00', config('app.timezone')));

        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create([
            'name' => 'F1 SHAKE',
            'price' => 80000,
            'stock' => 5,
        ]);

        $transaction = $this->checkout($cashier, $product);

        $this->assertTrue($transaction->gym_pass_issued);
        $pass = $transaction->gymPass;
        $this->assertNotNull($pass);
        $this->assertSame(GymPass::KIND_MONTHLY, $pass->kind);
        $this->assertSame('2026-11-28', $pass->valid_date->toDateString());
        $this->assertSame('2026-12-28 21:00:00', $pass->expires_at->format('Y-m-d H:i:s'));

        Carbon::setTestNow(Carbon::parse('2026-11-29 10:00', config('app.timezone')));
        $this->assertTrue($pass->fresh()->isActiveNow());

        Carbon::setTestNow(Carbon::parse('2026-12-29 10:00', config('app.timezone')));
        $this->assertFalse($pass->fresh()->isActiveNow());
    }

    public function test_aloe_tea_and_ppp_products_also_get_monthly_access(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 20:00', config('app.timezone')));
        $cashier = User::factory()->cashier()->create();

        foreach (['HERBAL ALOE CONT. ORI/MANGO/MANDARIN', 'NRG INSTANT TEA', 'F3 PPP'] as $name) {
            $product = Product::factory()->create(['name' => $name, 'price' => 50000, 'stock' => 5]);
            $transaction = $this->checkout($cashier, $product);

            $this->assertSame(GymPass::KIND_MONTHLY, $transaction->gymPass?->kind, $name);
        }
    }

    public function test_minimum_seventy_thousand_in_one_transaction_gets_one_day_access(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 20:00', config('app.timezone')));
        $cashier = User::factory()->cashier()->create();

        $below = Product::factory()->create(['name' => 'PRODUK BIASA', 'price' => 69999, 'stock' => 5]);
        $belowTransaction = $this->checkout($cashier, $below);
        $this->assertFalse($belowTransaction->gym_pass_issued);
        $this->assertDatabaseCount('gym_passes', 0);

        $exact = Product::factory()->create(['name' => 'PRODUK BIASA DUA', 'price' => 70000, 'stock' => 5]);
        $exactTransaction = $this->checkout($cashier, $exact);
        $pass = $exactTransaction->gymPass;

        $this->assertNotNull($pass);
        $this->assertSame(GymPass::KIND_DAILY, $pass->kind);
        $this->assertSame('2026-11-28 21:00:00', $pass->expires_at->format('Y-m-d H:i:s'));
    }

    public function test_unpaid_transaction_still_receives_gym_pass(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-28 20:00', config('app.timezone')));
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['name' => 'F3 PPP', 'price' => 80000, 'stock' => 5]);

        $transaction = $this->checkout($cashier, $product, PaymentStatus::Unpaid);

        $this->assertNotNull($transaction->gymPass);
        $this->assertSame(GymPass::KIND_MONTHLY, $transaction->gymPass->kind);
    }

    private function checkout(User $cashier, Product $product, PaymentStatus $status = PaymentStatus::Paid)
    {
        return app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentStatus: $status,
                paymentMethod: $status === PaymentStatus::Paid ? PaymentMethod::Cash : null,
                amountPaid: $status === PaymentStatus::Paid ? (int) $product->price : null,
            ),
            $cashier
        );
    }
}
