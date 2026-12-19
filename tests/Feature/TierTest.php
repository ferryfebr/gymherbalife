<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TierTest extends TestCase
{
    use RefreshDatabase;

    public function test_min_spend_must_increase_with_level(): void
    {
        $owner = User::factory()->owner()->create();
        MemberTier::create([
            'name' => 'Tier 1',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 22,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->from(route('admin.tiers.index'))
            ->post(route('admin.tiers.store'), [
                'name' => 'Tier 2',
                'level' => 2,
                'min_spend' => 500000,
                'discount_percent' => 28,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('min_spend');

        $this->assertDatabaseCount('member_tiers', 1);
    }

    public function test_min_points_must_increase_for_points_basis(): void
    {
        $owner = User::factory()->owner()->create();
        MemberTier::create([
            'name' => 'Tier 1',
            'level' => 1,
            'min_spend' => 0,
            'min_points' => 100,
            'qualification_basis' => 'points',
            'discount_percent' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->from(route('admin.tiers.index'))
            ->post(route('admin.tiers.store'), [
                'name' => 'Tier 2',
                'level' => 2,
                'min_spend' => 0,
                'min_points' => 50,
                'qualification_basis' => 'points',
                'discount_percent' => 20,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('min_points');

        $this->assertDatabaseCount('member_tiers', 1);
    }

    public function test_owner_can_create_and_update_tier(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.tiers.store'), [
            'min_spend' => 600000,
            'discount_percent' => 22,
            'is_active' => '1',
        ])->assertRedirect(route('admin.tiers.index'));

        $tier = MemberTier::query()->where('level', 1)->firstOrFail();
        $this->assertSame('Diskon 22%', $tier->name);
        $this->assertSame('Diskon 22%', $tier->discountLabel());

        $this->actingAs($owner)->put(route('admin.tiers.update', $tier), [
            'min_spend' => 650000,
            'discount_percent' => 23.5,
            'is_active' => '0',
        ])->assertRedirect(route('admin.tiers.index'));

        $tier->refresh();
        $this->assertSame('Diskon 23,5%', $tier->name);
        $this->assertSame('Diskon 23,5%', $tier->discountLabel());
        $this->assertSame(650000, $tier->min_spend);
        $this->assertSame('23.50', $tier->discount_percent);
        $this->assertSame(1, $tier->level);
        $this->assertFalse($tier->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'tier.created']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'tier.updated']);
    }

    public function test_tier_with_members_cannot_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $tier = MemberTier::factory()->create([
            'level' => 1,
            'min_spend' => 600000,
        ]);
        Customer::factory()->create([
            'member_tier_id' => $tier->id,
            'is_member' => true,
        ]);

        $this->actingAs($owner)
            ->delete(route('admin.tiers.destroy', $tier))
            ->assertRedirect(route('admin.tiers.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('member_tiers', ['id' => $tier->id]);
    }

    public function test_tier_without_members_can_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $tier = MemberTier::factory()->create();

        $this->actingAs($owner)
            ->delete(route('admin.tiers.destroy', $tier))
            ->assertRedirect(route('admin.tiers.index'));

        $this->assertDatabaseMissing('member_tiers', ['id' => $tier->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'tier.deleted']);
    }
}
