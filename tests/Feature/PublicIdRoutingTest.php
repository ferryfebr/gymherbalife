<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicIdRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_resource_urls_use_public_id(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create();
        $menu = Menu::factory()->create();
        $customer = Customer::factory()->create(['created_by' => $owner->id]);
        $tier = MemberTier::factory()->create();
        $shift = Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);
        $transaction = Transaction::create([
            'invoice_no' => 'INV-PUBLIC-ID-1',
            'client_token' => 'client-token-public-id-1',
            'cashier_id' => $cashier->id,
            'payment_method' => 'cash',
            'paid_at' => now(),
        ]);

        foreach ([$product, $menu, $customer, $tier, $cashier, $shift, $transaction] as $model) {
            $this->assertNotNull($model->public_id);
            $this->assertSame(26, strlen($model->public_id));
        }

        $this->assertSame(
            url('/admin/products/'.$product->public_id.'/edit'),
            route('admin.products.edit', $product)
        );
        $this->assertSame(
            url('/admin/menus/'.$menu->public_id.'/edit'),
            route('admin.menus.edit', $menu)
        );
        $this->assertSame(
            url('/admin/members/'.$customer->public_id),
            route('admin.members.show', $customer)
        );
        $this->assertSame(
            url('/admin/tiers/'.$tier->public_id),
            route('admin.tiers.update', $tier)
        );
        $this->assertSame(
            url('/admin/cashiers/'.$cashier->public_id.'/edit'),
            route('admin.cashiers.edit', $cashier)
        );
        $this->assertSame(
            url('/shift/'.$shift->public_id.'/close'),
            route('shifts.close', $shift)
        );
        $this->assertSame(
            url('/transactions/'.$transaction->public_id),
            route('transactions.show', $transaction)
        );
    }

    public function test_public_id_resolves_but_numeric_id_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create();
        $customer = Customer::factory()->create(['created_by' => $owner->id]);
        $transaction = Transaction::create([
            'invoice_no' => 'INV-PUBLIC-ID-2',
            'client_token' => 'client-token-public-id-2',
            'cashier_id' => $cashier->id,
            'payment_method' => 'cash',
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('admin.products.edit', $product))
            ->assertOk();
        $this->actingAs($owner)
            ->get(route('admin.members.show', $customer))
            ->assertOk();
        $this->actingAs($owner)
            ->get(route('transactions.show', $transaction))
            ->assertOk();

        $this->actingAs($owner)
            ->get('/admin/products/'.$product->id.'/edit')
            ->assertNotFound();
        $this->actingAs($owner)
            ->get('/admin/members/'.$customer->id)
            ->assertNotFound();
        $this->actingAs($owner)
            ->get('/transactions/'.$transaction->id)
            ->assertNotFound();
    }
}
