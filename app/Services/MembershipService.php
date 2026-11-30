<?php

namespace App\Services;

use App\Enums\TierChangeReason;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\MemberTierHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class MembershipService
{
    public function applySpend(
        Customer $customer,
        int $amount,
        ?int $transactionId = null,
        ?User $actor = null
    ): void {
        if ($amount < 0) {
            throw new InvalidArgumentException('Spend amount must not be negative.');
        }

        DB::transaction(function () use ($customer, $amount, $transactionId, $actor) {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $wasMember = $locked->is_member;

            $locked->lifetime_spend = $locked->lifetime_spend + $amount;
            $locked->save();

            $this->upgradeIfEligible(
                $locked,
                $transactionId,
                $actor,
                $wasMember ? TierChangeReason::AutoUpgrade : TierChangeReason::AutoJoin
            );
        });

        $customer->refresh();
    }

    public function recalculate(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $wasMember = $locked->is_member;

            $locked->lifetime_spend = $this->expectedLifetimeSpend($locked);
            $locked->save();

            $this->upgradeIfEligible(
                $locked,
                null,
                null,
                $wasMember ? TierChangeReason::AutoUpgrade : TierChangeReason::AutoJoin
            );
        });

        $customer->refresh();
    }

    public function reevaluateAllTiers(): int
    {
        $changed = 0;

        Customer::query()->chunkById(100, function ($customers) use (&$changed) {
            foreach ($customers as $customer) {
                $before = $customer->member_tier_id;

                $this->recalculate($customer);

                if ($customer->fresh()->member_tier_id !== $before) {
                    $changed++;
                }
            }
        });

        return $changed;
    }

    public function expectedLifetimeSpend(Customer $customer): int
    {
        $spent = 0;

        if (Schema::hasTable('transactions')) {
            $spent = (int) DB::table('transactions')
                ->where('customer_id', $customer->id)
                ->where('status', 'completed')
                ->sum('spend_amount');
        }

        return (int) $customer->opening_spend + $spent;
    }

    private function upgradeIfEligible(
        Customer $customer,
        ?int $transactionId,
        ?User $actor,
        TierChangeReason $joinReason
    ): bool {
        $highest = MemberTier::query()
            ->where('is_active', true)
            ->where('min_spend', '<=', $customer->lifetime_spend)
            ->orderByDesc('level')
            ->first();

        if ($highest === null) {
            return false;
        }

        $current = $customer->member_tier_id === null
            ? null
            : MemberTier::query()->find($customer->member_tier_id);

        if ($current !== null && $current->level >= $highest->level) {
            if (! $customer->is_member) {
                $customer->forceFill([
                    'is_member' => true,
                    'member_since' => $customer->member_since ?? today(),
                ])->save();
            }

            return false;
        }

        $fromTierId = $customer->member_tier_id;

        $customer->forceFill([
            'is_member' => true,
            'member_tier_id' => $highest->id,
            'member_since' => $customer->member_since ?? today(),
        ])->save();

        MemberTierHistory::create([
            'customer_id' => $customer->id,
            'from_tier_id' => $fromTierId,
            'to_tier_id' => $highest->id,
            'reason' => $fromTierId === null ? $joinReason : TierChangeReason::AutoUpgrade,
            'transaction_id' => $transactionId,
            'changed_by' => $actor?->id ?? auth()->id(),
            'created_at' => now(),
        ]);

        return true;
    }
}
