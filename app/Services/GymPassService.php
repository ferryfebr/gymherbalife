<?php

namespace App\Services;

use App\Enums\GymPassStatus;
use App\Enums\ItemType;
use App\Models\GymPass;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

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

        $items = $transaction->items()->get();

        if ($this->hasMonthlyProduct($items)) {
            return $this->issue($transaction, GymPass::KIND_MONTHLY, $this->monthlyExpiresAtFor($transaction->paid_at));
        }

        $minimum = $this->settings->integer('gym_bonus_min_total');

        if ($transaction->subtotal < $minimum) {
            return null;
        }

        if (
            $this->settings->boolean('gym_bonus_requires_product')
            && ! $items->contains(fn (TransactionItem $item) => $item->item_type === ItemType::Product)
        ) {
            return null;
        }

        return $this->issue($transaction, GymPass::KIND_DAILY, $this->expiresAtFor($transaction->paid_at));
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

        return $this->atCloseTime($validDate);
    }

    public function monthlyExpiresAtFor(Carbon $paidAt): Carbon
    {
        $validDate = $paidAt->copy()->timezone(config('app.timezone'))->startOfDay();

        return $this->atCloseTime($validDate->copy()->addMonthNoOverflow());
    }

    /**
     * @return list<string>
     */
    public function monthlyKeywords(): array
    {
        $raw = (string) $this->settings->get('gym_monthly_product_keywords', 'SHAKE, ALOE, TEA, PPP');

        return collect(explode(',', $raw))
            ->map(fn (string $keyword) => mb_strtoupper(trim($keyword)))
            ->filter()
            ->values()
            ->all();
    }

    public function isMonthlyProductName(?string $name): bool
    {
        if ($name === null || trim($name) === '') {
            return false;
        }

        $upper = mb_strtoupper($name);

        foreach ($this->monthlyKeywords() as $keyword) {
            if (str_contains($upper, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function issue(Transaction $transaction, string $kind, Carbon $expiresAt): GymPass
    {
        $paidAt = $transaction->paid_at->copy()->timezone(config('app.timezone'));
        $validDate = $paidAt->copy()->startOfDay();

        $pass = GymPass::create([
            'transaction_id' => $transaction->id,
            'customer_id' => $transaction->customer_id,
            'holder_label' => $transaction->customer_label ?? 'Umum',
            'kind' => $kind,
            'valid_date' => $validDate->toDateString(),
            'expires_at' => $expiresAt,
            'status' => GymPassStatus::Active,
        ]);

        $transaction->forceFill(['gym_pass_issued' => true])->save();

        return $pass;
    }

    private function atCloseTime(Carbon $date): Carbon
    {
        $time = $this->closeTime();
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');

        return $date->copy()->setTime(
            max(0, min(23, (int) $hour)),
            max(0, min(59, (int) $minute))
        );
    }

    /**
     * @param  Collection<int, TransactionItem>  $items
     */
    private function hasMonthlyProduct($items): bool
    {
        return $items->contains(fn (TransactionItem $item) => $item->item_type === ItemType::Product
            && $this->isMonthlyProductName($item->name_snapshot));
    }
}
