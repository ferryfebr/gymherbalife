<?php

namespace App\Services;

use App\Enums\GymPassStatus;
use App\Enums\ItemType;
use App\Models\GymPass;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

class GymPassService
{
    public function __construct(private readonly SettingService $settings) {}

    public function issueIfEligible(Transaction $transaction): ?GymPass
    {
        if ($transaction->isVoid()) {
            return null;
        }

        $existing = $transaction->gymPass()->first();

        if ($existing !== null) {
            return $existing;
        }

        $minimum = $this->settings->integer('gym_bonus_min_total');

        if ($transaction->subtotal < $minimum) {
            return null;
        }

        if (
            $this->settings->boolean('gym_bonus_requires_product')
            && ! $transaction->items()->where('item_type', ItemType::Product->value)->exists()
        ) {
            return null;
        }

        $paidAt = $transaction->paid_at->copy()->timezone(config('app.timezone'));
        $validDate = $paidAt->copy()->startOfDay();
        $time = (string) $this->settings->get('gym_close_time', '23:59');
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');
        $expiresAt = $validDate->copy()->setTime(
            max(0, min(23, (int) $hour)),
            max(0, min(59, (int) $minute))
        );

        $pass = GymPass::create([
            'transaction_id' => $transaction->id,
            'customer_id' => $transaction->customer_id,
            'holder_label' => $transaction->customer_label ?? 'Umum',
            'valid_date' => $validDate->toDateString(),
            'expires_at' => $expiresAt,
            'status' => GymPassStatus::Active,
        ]);

        $transaction->forceFill(['gym_pass_issued' => true])->save();

        return $pass;
    }

    public function voidFor(Transaction $transaction): void
    {
        GymPass::query()
            ->where('transaction_id', $transaction->id)
            ->first()
            ?->update(['status' => GymPassStatus::Void]);
    }

    public function isEligibleAmount(int $subtotal): bool
    {
        return $subtotal >= $this->settings->integer('gym_bonus_min_total');
    }

    public function remainingAmount(int $subtotal): int
    {
        return max(0, $this->settings->integer('gym_bonus_min_total') - $subtotal);
    }

    public function closeTime(): string
    {
        return (string) $this->settings->get('gym_close_time', '23:59');
    }

    public function expiresAtFor(Carbon $paidAt): Carbon
    {
        $validDate = $paidAt->copy()->timezone(config('app.timezone'))->startOfDay();
        $time = $this->closeTime();
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');

        return $validDate->setTime(
            max(0, min(23, (int) $hour)),
            max(0, min(59, (int) $minute))
        );
    }
}
