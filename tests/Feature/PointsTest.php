<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TierQualificationBasis;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use App\Services\MembershipService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_checkout_awards_product_points_and_snapshots_them(): void
    {
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create([
            'price' => 999000,
            'stock' => 5,
            'points' => 3.25,
        ]);

        $transaction = $this->checkout($cashier, $customer, $product, 2, 1998000);

        $customer->refresh();

        $this->assertSame('6.50', $transaction->points_earned);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'points_earned' => 6.5,
        ]);
        $this->assertSame('6.50', $customer->points);
        $this->assertSame(now()->year, $customer->points_year);
    }

    public function test_points_basis_upgrades_tier_and_annual_reset_keeps_level(): void
    {
        $tierOne = MemberTier::create([
            'name' => 'Tier 1',
            'level' => 1,
            'min_spend' => 0,
            'min_points' => 100,
            'qualification_basis' => TierQualificationBasis::Points,
            'discount_percent' => 10,
            'is_active' => true,
        ]);
        MemberTier::create([
            'name' => 'Tier 2',
            'level' => 2,
            'min_spend' => 0,
            'min_points' => 500,
            'qualification_basis' => TierQualificationBasis::Points,
            'discount_percent' => 20,
            'is_active' => true,
        ]);
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create([
            'price' => 100000,
            'stock' => 5,
            'points' => 150.75,
        ]);

        $this->checkout($cashier, $customer, $product, 1, 100000);

        $customer->refresh();
        $this->assertSame('150.75', $customer->points);
        $this->assertSame($tierOne->id, $customer->member_tier_id);
        $this->assertSame(1, $customer->memberTier->level);

        $customer->forceFill(['points_year' => now()->year - 1])->save();
        app(MembershipService::class)->resetAnnualPoints(now()->year);

        $customer->refresh();
        $this->assertSame('0.00', $customer->points);
        $this->assertSame(now()->year, $customer->points_year);
        $this->assertSame($tierOne->id, $customer->member_tier_id);
        $this->assertSame(1, $customer->memberTier->level);
    }

    public function test_points_reset_command_only_resets_points(): void
    {
        $tier = MemberTier::create([
            'name' => 'Tier 1',
            'level' => 1,
            'min_spend' => 0,
            'min_points' => 100,
            'qualification_basis' => TierQualificationBasis::Points,
            'discount_percent' => 10,
            'is_active' => true,
        ]);
        $customer = Customer::factory()->create([
            'is_member' => true,
            'member_tier_id' => $tier->id,
            'points' => 250.50,
            'points_year' => now()->year - 1,
            'member_since' => today(),
        ]);

        $this->artisan('points:reset', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame('250.50', $customer->fresh()->points);

        $this->artisan('points:reset')->assertSuccessful();

        $customer->refresh();
        $this->assertSame('0.00', $customer->points);
        $this->assertSame(now()->year, $customer->points_year);
        $this->assertSame($tier->id, $customer->member_tier_id);
    }

    private function checkout(
        User $cashier,
        Customer $customer,
        Product $product,
        int $qty,
        int $amountPaid
    ): Transaction {
        return app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'points-'.uniqid(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => $qty]],
                paymentMethod: PaymentMethod::Cash,
                customerId: $customer->id,
                amountPaid: $amountPaid,
            ),
            $cashier
        );
    }
}
