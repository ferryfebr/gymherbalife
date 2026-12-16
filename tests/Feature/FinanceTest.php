<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_finance_page_shows_revenue_profit_and_payment_channels(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $shift = Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);

        $cashProduct = Product::factory()->create(['price' => 100000, 'cost' => 60000, 'stock' => 5]);
        $qrisProduct = Product::factory()->create(['price' => 200000, 'cost' => 120000, 'stock' => 5]);
        $unpaidProduct = Product::factory()->create(['price' => 50000, 'cost' => 30000, 'stock' => 5]);

        $checkout = app(CheckoutService::class);

        $checkout->complete(new CheckoutData(
            clientToken: Str::uuid()->toString(),
            items: [['type' => 'product', 'id' => $cashProduct->id, 'qty' => 1]],
            paymentStatus: PaymentStatus::Paid,
            paymentMethod: PaymentMethod::Cash,
            amountPaid: 100000,
            shiftId: $shift->id,
        ), $cashier);

        $checkout->complete(new CheckoutData(
            clientToken: Str::uuid()->toString(),
            items: [['type' => 'product', 'id' => $qrisProduct->id, 'qty' => 1]],
            paymentStatus: PaymentStatus::Paid,
            paymentMethod: PaymentMethod::Qris,
            shiftId: $shift->id,
        ), $cashier);

        $checkout->complete(new CheckoutData(
            clientToken: Str::uuid()->toString(),
            items: [['type' => 'product', 'id' => $unpaidProduct->id, 'qty' => 1]],
            paymentStatus: PaymentStatus::Unpaid,
            shiftId: $shift->id,
        ), $cashier);

        $response = $this->actingAs($owner)->get(route('admin.finance.index'));

        $response->assertOk();
        $response->assertSee('Omset kotor');
        $response->assertSee('Laba bersih');
        $metrics = $response->viewData('metrics');

        $this->assertSame(350000, $metrics['omzet']);
        $this->assertSame(210000, $metrics['hpp']);
        $this->assertSame(140000, $metrics['gross_profit']);
        $this->assertSame(100000, $metrics['cash_received']);
        $this->assertSame(200000, $metrics['qris_received']);
        $this->assertSame(50000, $metrics['unpaid_total']);
        $this->assertSame(100000, $metrics['expected_cash']);
    }

    public function test_owner_can_record_cash_out_within_balance(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $shift = Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);
        $product = Product::factory()->create(['price' => 100000, 'cost' => 60000, 'stock' => 5]);

        app(CheckoutService::class)->complete(new CheckoutData(
            clientToken: Str::uuid()->toString(),
            items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
            paymentStatus: PaymentStatus::Paid,
            paymentMethod: PaymentMethod::Cash,
            amountPaid: 100000,
            shiftId: $shift->id,
        ), $cashier);

        $this->actingAs($owner)
            ->post(route('admin.finance.cash.store'), [
                'type' => 'out',
                'amount' => 40000,
                'note' => 'Setor ke bank',
            ])
            ->assertRedirect(route('admin.finance.index'));

        $this->assertDatabaseHas('cash_movements', [
            'type' => 'out',
            'amount' => 40000,
            'note' => 'Setor ke bank',
        ]);

        $this->actingAs($owner)
            ->post(route('admin.finance.cash.store'), [
                'type' => 'out',
                'amount' => 500000,
            ])
            ->assertSessionHasErrors('amount');
    }
}
