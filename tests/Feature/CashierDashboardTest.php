<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use App\Services\VoidService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class CashierDashboardTest extends TestCase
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

    public function test_cashier_dashboard_shows_todays_revenue_payment_methods_and_sold_products(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-17 12:00', config('app.timezone')));

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $productA = Product::factory()->create(['name' => 'Produk A', 'price' => 100000, 'stock' => 20]);
        $productB = Product::factory()->create(['name' => 'Produk B', 'price' => 50000, 'stock' => 20]);

        $cash = $this->checkout($cashier, $productA->id, 1, PaymentStatus::Paid, PaymentMethod::Cash, now());
        $this->checkout($cashier, $productA->id, 1, PaymentStatus::Paid, PaymentMethod::Qris, now());
        $this->checkout($cashier, $productB->id, 2, PaymentStatus::Paid, PaymentMethod::Transfer, now());
        $this->checkout($cashier, $productA->id, 1, PaymentStatus::Unpaid, null, now());
        $this->checkout($cashier, $productB->id, 3, PaymentStatus::Paid, PaymentMethod::Cash, now()->subDay());

        $voided = $this->checkout($cashier, $productA->id, 5, PaymentStatus::Paid, PaymentMethod::Cash, now());
        app(VoidService::class)->void($voided, 'Uji dashboard', $owner);

        $response = $this->actingAs($cashier)->get(route('cashier.dashboard'));

        $response->assertOk()
            ->assertSee('Pendapatan hari ini')
            ->assertSee('Tunai')
            ->assertSee('QRIS')
            ->assertSee('Transfer')
            ->assertSee('Produk A')
            ->assertSee('Produk B')
            ->assertSee('Rp 300.000');

        $this->assertSame(300000, (int) $response->viewData('paidTotal'));
        $this->assertSame(3, (int) $response->viewData('paidCount'));

        $payments = $response->viewData('payments');
        $this->assertSame(100000, $payments['cash']['total']);
        $this->assertSame(1, $payments['cash']['count']);
        $this->assertSame(100000, $payments['qris']['total']);
        $this->assertSame(1, $payments['qris']['count']);
        $this->assertSame(100000, $payments['transfer']['total']);
        $this->assertSame(1, $payments['transfer']['count']);

        $metrics = $response->viewData('metrics');
        $this->assertSame(4, $metrics['transaction_count']);
        $this->assertSame(1, $metrics['unpaid_count']);
        $this->assertSame(100000, $metrics['unpaid_total']);

        $products = collect($response->viewData('products'))->keyBy('name_snapshot');
        $this->assertSame(3, (int) $products['Produk A']->qty);
        $this->assertSame(2, (int) $products['Produk B']->qty);
        $this->assertSame('paid', $cash->fresh()->payment_status->value);
    }

    public function test_cashier_pages_use_sidebar_and_dashboard_is_visible_without_open_shift(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee(route('cashier.dashboard'), false)
            ->assertSee(route('pos.index'), false)
            ->assertSee(route('transactions.index'), false)
            ->assertSee(route('shifts.index'), false)
            ->assertDontSee(route('admin.settings.edit'), false);

        Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee(route('cashier.dashboard'), false)
            ->assertSee('Beranda')
            ->assertDontSee(route('admin.settings.edit'), false);
    }

    private function checkout(
        User $cashier,
        int $productId,
        int $qty,
        PaymentStatus $status,
        ?PaymentMethod $method,
        Carbon $paidAt
    ): Transaction {
        $amountPaid = null;

        if ($status === PaymentStatus::Paid && $method === PaymentMethod::Cash) {
            $product = Product::query()->findOrFail($productId);
            $amountPaid = $product->price * $qty;
        }

        return app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $productId, 'qty' => $qty]],
                paymentStatus: $status,
                paymentMethod: $status === PaymentStatus::Paid ? $method : null,
                amountPaid: $amountPaid,
                paidAt: $paidAt,
            ),
            $cashier
        );
    }
}
