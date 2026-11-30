<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_spend_auto_joins_customer_to_highest_eligible_tier(): void
    {
        $this->createTiers();
        $owner = User::factory()->owner()->create();
        $customer = Customer::factory()->create(['created_by' => $owner->id]);
        $service = app(MembershipService::class);

        $service->applySpend($customer, 650000, null, $owner);

        $customer->refresh();

        $this->assertTrue($customer->is_member);
        $this->assertSame(1, $customer->memberTier->level);
        $this->assertSame(650000, $customer->lifetime_spend);
        $this->assertNotNull($customer->member_since);
        $this->assertDatabaseHas('member_tier_histories', [
            'customer_id' => $customer->id,
            'from_tier_id' => null,
            'reason' => 'auto_join',
        ]);
    }

    public function test_spend_can_jump_multiple_tiers(): void
    {
        $this->createTiers();
        $owner = User::factory()->owner()->create();
        $customer = Customer::factory()->create(['created_by' => $owner->id]);
        $service = app(MembershipService::class);

        $service->applySpend($customer, 650000, null, $owner);
        $service->applySpend($customer, 9500000, null, $owner);

        $customer->refresh();

        $this->assertSame(3, $customer->memberTier->level);
        $this->assertSame(10150000, $customer->lifetime_spend);
        $this->assertSame('auto_upgrade', $customer->tierHistories()->first()->reason->value);
    }

    public function test_recalculate_never_downgrades_tier(): void
    {
        $this->createTiers();
        $owner = User::factory()->owner()->create();
        $customer = Customer::factory()->create(['created_by' => $owner->id]);
        $service = app(MembershipService::class);

        $service->applySpend($customer, 9500000, null, $owner);
        $customer->refresh();
        $this->assertSame(3, $customer->memberTier->level);

        $service->recalculate($customer);

        $this->assertSame(3, $customer->fresh()->memberTier->level);
    }

    public function test_reevaluate_all_tiers_joins_eligible_customers(): void
    {
        $this->createTiers();
        $owner = User::factory()->owner()->create();
        $customer = Customer::factory()->create([
            'created_by' => $owner->id,
            'opening_spend' => 600000,
            'lifetime_spend' => 0,
        ]);

        $changed = app(MembershipService::class)->reevaluateAllTiers();

        $customer->refresh();

        $this->assertSame(1, $changed);
        $this->assertTrue($customer->is_member);
        $this->assertSame(1, $customer->memberTier->level);
    }

    public function test_spend_recalculate_command_runs(): void
    {
        $this->artisan('spend:recalculate', ['--dry-run' => true])
            ->assertSuccessful();

        $this->artisan('spend:recalculate')
            ->assertSuccessful();
    }

    private function createTiers(): void
    {
        MemberTier::create([
            'name' => 'Tier 1',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 22,
            'is_active' => true,
        ]);
        MemberTier::create([
            'name' => 'Tier 2',
            'level' => 2,
            'min_spend' => 3000000,
            'discount_percent' => 28,
            'is_active' => true,
        ]);
        MemberTier::create([
            'name' => 'Tier 3',
            'level' => 3,
            'min_spend' => 9000000,
            'discount_percent' => 35,
            'is_active' => true,
        ]);
    }
}
