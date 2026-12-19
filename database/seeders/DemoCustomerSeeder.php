<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TierChangeReason;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\MemberTierHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoCustomerSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('role', Role::Owner)->first();

        if ($owner === null) {
            throw new RuntimeException('Jalankan ProductionSeeder (owner) sebelum DemoCustomerSeeder.');
        }

        $tierOne = MemberTier::query()->where('level', 1)->first();
        $tierThree = MemberTier::query()->where('level', 3)->first();

        if ($tierOne === null || $tierThree === null) {
            throw new RuntimeException('Diskon 25% dan Diskon 42% harus tersedia sebelum DemoCustomerSeeder.');
        }

        $customers = [
            [
                'name' => 'Rina Wijaya',
                'phone' => '6281356712201',
                'is_member' => false,
                'member_tier_id' => null,
                'opening_spend' => 0,
                'lifetime_spend' => 0,
                'member_since' => null,
            ],
            [
                'name' => 'Dewi Lestari',
                'phone' => '6281356712202',
                'is_member' => true,
                'member_tier_id' => $tierOne->id,
                'opening_spend' => 620000,
                'lifetime_spend' => 620000,
                'member_since' => now()->subMonths(4)->toDateString(),
            ],
            [
                'name' => 'Andi Pratama',
                'phone' => '6281356712203',
                'is_member' => true,
                'member_tier_id' => $tierThree->id,
                'opening_spend' => 9400000,
                'lifetime_spend' => 9400000,
                'member_since' => now()->subYear()->toDateString(),
            ],
            [
                'name' => 'Sari Anggraini',
                'phone' => '6281356712204',
                'is_member' => false,
                'member_tier_id' => null,
                'opening_spend' => 0,
                'lifetime_spend' => 0,
                'member_since' => null,
            ],
        ];

        foreach ($customers as $data) {
            $customer = Customer::firstOrCreate(
                ['phone' => $data['phone']],
                $data + ['created_by' => $owner->id]
            );

            if ($customer->wasRecentlyCreated && $customer->member_tier_id !== null) {
                MemberTierHistory::create([
                    'customer_id' => $customer->id,
                    'from_tier_id' => null,
                    'to_tier_id' => $customer->member_tier_id,
                    'reason' => TierChangeReason::Import,
                    'changed_by' => $owner->id,
                    'created_at' => now(),
                ]);
            }
        }
    }
}
