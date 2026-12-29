<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Product;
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

class TransactionPageTest extends TestCase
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

    public function test_cashier_can_view_transactions_and_detail_but_cannot_void(): void
    {
        $cashier = User::factory()->cashier()->create();
        $transaction = $this->checkout($cashier, null, 100000, now()->toDateTimeString());

        $this->actingAs($cashier)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee($transaction->invoice_no)
            ->assertSee('belum lunas')
            ->assertDontSee('omzet');

        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('omzet');

        $this->actingAs($cashier)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee($transaction->invoice_no);

        $this->actingAs($cashier)
            ->post(route('admin.transactions.void', $transaction), [
                'void_reason' => 'Coba void',
            ])
            ->assertForbidden();
    }

    public function test_temporary_price_correction_feature_is_removed(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $transaction = $this->checkout($cashier, null, 100000, now()->toDateTimeString());

        $this->actingAs($owner)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertDontSee('Koreksi Harga Invoice')
            ->assertDontSee('Fitur Sementara');

        $this->actingAs($owner)
            ->post('/admin/transactions/'.$transaction->getRouteKey().'/correct-price', [])
            ->assertNotFound();
    }

    public function test_owner_can_void_transaction_via_http(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);
        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'void-http-token',
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                amountPaid: 100000,
            ),
            $cashier
        );

        $this->actingAs($owner)
            ->post(route('admin.transactions.void', $transaction), [
                'void_reason' => 'Salah input',
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $this->assertTrue($transaction->fresh()->isVoid());
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseHas('activity_logs', ['action' => 'transaction.voided']);
    }

    public function test_owner_void_requires_reason(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $transaction = $this->checkout($cashier, null, 100000, now()->toDateTimeString());

        $this->actingAs($owner)
            ->from(route('transactions.show', $transaction))
            ->post(route('admin.transactions.void', $transaction), [])
            ->assertSessionHasErrors('void_reason');

        $this->assertFalse($transaction->fresh()->isVoid());
    }

    public function test_transaction_filters_preset_week_payment_customer_type_and_cashier(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:00', config('app.timezone')));

        $owner = User::factory()->owner()->create();
        $cashierA = User::factory()->cashier()->create(['name' => 'Kasir A']);
        $cashierB = User::factory()->cashier()->create(['name' => 'Kasir B']);
        $tier = MemberTier::create([
            'name' => 'Tier 1',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 22,
            'is_active' => true,
        ]);
        $member = Customer::factory()->create([
            'name' => 'Member Filter',
            'is_member' => true,
            'member_tier_id' => $tier->id,
        ]);

        $monday = $this->checkout($cashierA, $member, 50000, '2026-11-23 10:00', PaymentMethod::Qris);
        $previousSunday = $this->checkout($cashierA, null, 70000, '2026-11-22 10:00');
        $sunday = $this->checkout($cashierB, null, 80000, '2026-11-29 09:00', PaymentMethod::Transfer);
        $voided = $this->checkout($cashierB, null, 90000, '2026-11-29 09:30');
        app(VoidService::class)->void($voided, 'Filter void', $owner);

        $this->actingAs($owner)
            ->get(route('transactions.index', ['preset' => 'week']))
            ->assertOk()
            ->assertSee($monday->invoice_no)
            ->assertSee($sunday->invoice_no)
            ->assertDontSee($previousSunday->invoice_no);

        $this->actingAs($owner)
            ->get(route('transactions.index', ['q' => 'Member Filter']))
            ->assertOk()
            ->assertSee($monday->invoice_no)
            ->assertDontSee($sunday->invoice_no);

        $this->actingAs($owner)
            ->get(route('transactions.index', ['payment_method' => 'qris']))
            ->assertOk()
            ->assertSee($monday->invoice_no)
            ->assertDontSee($sunday->invoice_no);

        $this->actingAs($owner)
            ->get(route('transactions.index', ['customer_type' => 'member']))
            ->assertOk()
            ->assertSee($monday->invoice_no)
            ->assertDontSee($sunday->invoice_no);

        $this->actingAs($owner)
            ->get(route('transactions.index', ['customer_type' => 'general']))
            ->assertOk()
            ->assertSee($sunday->invoice_no)
            ->assertDontSee($monday->invoice_no);

        $this->assertSame($cashierB->id, $sunday->cashier_id);
        $this->assertSame(2, Transaction::query()->where('cashier_id', $cashierB->id)->count());

        $this->actingAs($owner)
            ->get(route('transactions.index', ['cashier_id' => $cashierB->id]))
            ->assertOk()
            ->assertSee($sunday->invoice_no)
            ->assertDontSee($monday->invoice_no);
        $this->actingAs($owner)
            ->get(route('transactions.index', ['status' => 'void']))
            ->assertOk()
            ->assertSee($voided->invoice_no)
            ->assertDontSee($sunday->invoice_no);
    }

    public function test_gym_pass_today_filter_only_returns_active_pass_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:00', config('app.timezone')));

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();

        $today = $this->checkout($cashier, null, 80000, '2026-11-29 09:00');
        $old = $this->checkout($cashier, null, 80000, '2026-11-22 09:00');
        $noPass = $this->checkout($cashier, null, 50000, '2026-11-29 09:30');

        $this->actingAs($owner)
            ->get(route('transactions.index', ['gym_pass_today' => 1]))
            ->assertOk()
            ->assertSee($today->invoice_no)
            ->assertDontSee($old->invoice_no)
            ->assertDontSee($noPass->invoice_no);
    }

    private function checkout(
        User $cashier,
        ?Customer $customer,
        int $price,
        string $paidAt,
        PaymentMethod $method = PaymentMethod::Cash
    ): Transaction {
        $product = Product::factory()->create(['price' => $price, 'stock' => 5]);

        return app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: $method,
                customerId: $customer?->id,
                amountPaid: $method === PaymentMethod::Cash ? $price : null,
                paidAt: Carbon::parse($paidAt, config('app.timezone')),
            ),
            $cashier
        );
    }
}
