<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardReportTest extends TestCase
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

    public function test_dashboard_shows_metrics_and_reports_render(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 20:00', config('app.timezone')));

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);
        $transaction = $this->checkout($cashier, null, $product->id, now());

        $response = $this->actingAs($owner)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Omset')
            ->assertSee('Jumlah transaksi');

        $metrics = $response->viewData('metrics');
        $this->assertSame(100000, $metrics['omzet']);
        $this->assertSame(1, $metrics['transaction_count']);
        $this->assertSame(1, $metrics['pass_count']);
        $this->assertSame($transaction->id, Transaction::query()->firstOrFail()->id);

        $this->actingAs($owner)->get(route('admin.reports.daily'))->assertOk()->assertSee('29 Nov 2026');
        $this->actingAs($owner)->get(route('admin.reports.top-products'))->assertOk()->assertSee($product->name);
        $this->actingAs($owner)->get(route('admin.reports.members'))->assertOk();
    }

    public function test_cashier_cannot_open_dashboard_or_export(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.export', ['type' => 'transactions']))->assertForbidden();
    }

    public function test_export_csv_has_bom_and_sanitizes_formula_injection(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create([
            'name' => '=cmd|calc',
            'created_by' => $owner->id,
        ]);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);
        $this->checkout($cashier, $customer, $product->id, now());

        $response = $this->actingAs($owner)->get(route('admin.export', ['type' => 'transactions']));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString("'=cmd|calc", $content);
        $this->assertStringContainsString('Invoice', $content);
    }

    private function checkout(User $cashier, ?Customer $customer, int $productId, Carbon $paidAt): Transaction
    {
        return app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $productId, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                customerId: $customer?->id,
                amountPaid: 100000,
                paidAt: $paidAt,
            ),
            $cashier
        );
    }
}
