<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalesReportTest extends TestCase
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

    public function test_report_shows_totals_and_invoice_breakdown_then_detail_shows_item_margin(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:00', config('app.timezone')));

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create(['name' => 'Pelanggan Laporan']);
        $product = Product::factory()->create([
            'name' => 'PRODUK LAPORAN',
            'price' => 100000,
            'cost' => 40000,
            'stock' => 10,
        ]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 2]],
                paymentMethod: PaymentMethod::Cash,
                customerId: $customer->id,
                amountPaid: 200000,
            ),
            $cashier
        );

        $response = $this->actingAs($owner)->get(route('admin.reports.daily', ['preset' => 'today']));

        $response->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('Total Omset')
            ->assertSee('Total HPP (Modal)')
            ->assertSee('Total Laba')
            ->assertSee('Margin')
            ->assertSee($transaction->invoice_no)
            ->assertSee('Pelanggan Laporan')
            ->assertSee('200.000')
            ->assertSee('80.000')
            ->assertSee('120.000');

        $summary = $response->viewData('summary');
        $this->assertSame(200000, $summary['omzet']);
        $this->assertSame(80000, $summary['hpp']);
        $this->assertSame(120000, $summary['profit']);
        $this->assertSame(60.0, (float) $summary['margin']);

        $detail = $this->actingAs($owner)->get(route('transactions.show', [
            'transaction' => $transaction,
            'from' => 'laporan',
        ]));

        $detail->assertOk()
            ->assertSee('Kembali ke Laporan Penjualan')
            ->assertSee('PRODUK LAPORAN')
            ->assertSee('Modal:')
            ->assertSee('Laba:')
            ->assertSee('Total Modal')
            ->assertSee('Total Laba');

        $cashierDetail = $this->actingAs($cashier)->get(route('transactions.show', $transaction));
        $cashierDetail->assertOk()
            ->assertDontSee('Total Modal')
            ->assertDontSee('Total Laba')
            ->assertDontSee('Koreksi Harga Invoice');
    }

    public function test_unpaid_transaction_is_included_in_report_and_marked_in_notes(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['price' => 120000, 'cost' => 50000, 'stock' => 5]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentStatus: PaymentStatus::Unpaid,
            ),
            $cashier
        );

        $this->assertTrue($transaction->isUnpaid());

        $response = $this->actingAs($owner)->get(route('admin.reports.daily'));
        $response->assertOk()
            ->assertSee($transaction->invoice_no)
            ->assertSee('belum bayar')
            ->assertSee('sudah tercatat di omset dan sudah dihitung dalam laba bersih');

        $summary = $response->viewData('summary');
        $this->assertSame(120000, $summary['omzet']);
        $this->assertSame(50000, $summary['hpp']);
        $this->assertSame(70000, $summary['profit']);
        $this->assertSame(1, $summary['unpaid_count']);

        $this->actingAs($owner)->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Sudah tercatat di omset dan sudah dihitung dalam laba bersih');

        $this->actingAs($owner)->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Belum bayar ini sudah tercatat di omset dan sudah dihitung dalam laba bersih');
    }
}
