<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_cashier_can_create_unpaid_transaction_and_dashboard_shows_outstanding(): void
    {
        $cashier = $this->cashierWithShift();
        $product = Product::factory()->create(['price' => 120000, 'stock' => 5]);

        $response = $this->actingAs($cashier)->postJson(route('pos.checkout'), [
            'client_token' => Str::uuid()->toString(),
            'payment_status' => 'unpaid',
            'items' => [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
        ]);

        $response->assertOk()->assertJsonPath('transaction.payment_status', 'unpaid');

        $transaction = Transaction::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Unpaid, $transaction->payment_status);
        $this->assertNull($transaction->payment_method);
        $this->assertNull($transaction->amount_paid);
        $this->assertSame(4, $product->fresh()->stock);

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum lunas')
            ->assertSee('120.000');
    }

    public function test_cashier_can_settle_unpaid_transaction_with_selected_method(): void
    {
        $cashier = $this->cashierWithShift();
        $transaction = $this->unpaidTransaction($cashier);

        $this->actingAs($cashier)
            ->post(route('transactions.settle', $transaction), [
                'payment_method' => 'qris',
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(PaymentStatus::Paid, $transaction->payment_status);
        $this->assertSame('qris', $transaction->payment_method->value);
        $this->assertSame($cashier->id, $transaction->settled_by);
        $this->assertDatabaseHas('activity_logs', ['action' => 'transaction.settled']);
    }

    public function test_settlement_cannot_repeat_and_requires_enough_cash(): void
    {
        $cashier = $this->cashierWithShift();
        $transaction = $this->unpaidTransaction($cashier);

        $this->actingAs($cashier)
            ->post(route('transactions.settle', $transaction), [
                'payment_method' => 'cash',
                'amount_paid' => 1000,
            ])
            ->assertSessionHasErrors('amount_paid');

        $this->actingAs($cashier)
            ->post(route('transactions.settle', $transaction), [
                'payment_method' => 'cash',
                'amount_paid' => 100000,
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $this->actingAs($cashier)
            ->post(route('transactions.settle', $transaction), [
                'payment_method' => 'transfer',
            ])
            ->assertSessionHasErrors('transaction');
    }

    private function cashierWithShift(): User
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

    private function unpaidTransaction(User $cashier): Transaction
    {
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);

        $this->actingAs($cashier)->postJson(route('pos.checkout'), [
            'client_token' => Str::uuid()->toString(),
            'payment_status' => 'unpaid',
            'items' => [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
        ])->assertOk();

        return Transaction::query()->firstOrFail();
    }
}
