<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GymPassTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_pass_is_only_active_on_transaction_date_until_close_time(): void
    {
        $this->seed(SettingSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-11-28 20:00', config('app.timezone')));

        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['price' => 80000, 'stock' => 5]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'gym-pass-token',
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                amountPaid: 80000,
            ),
            $cashier
        );

        $pass = $transaction->gymPass;
        $this->assertNotNull($pass);
        $this->assertTrue($pass->isActiveNow());

        Carbon::setTestNow(Carbon::parse('2026-11-28 22:00', config('app.timezone')));
        $this->assertFalse($pass->fresh()->isActiveNow());

        Carbon::setTestNow(Carbon::parse('2026-11-29 10:00', config('app.timezone')));
        $this->assertFalse($pass->fresh()->isActiveNow());
    }
}
