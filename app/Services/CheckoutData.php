<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;

final class CheckoutData
{
    /**
     * @param  array<int, array{type: string, id: int, qty: int, variant_id?: int|null, addon_ids?: array<int, int>}>  $items
     */
    public function __construct(
        public readonly string $clientToken,
        public readonly array $items,
        public readonly PaymentStatus $paymentStatus = PaymentStatus::Paid,
        public readonly ?PaymentMethod $paymentMethod = null,
        public readonly ?int $customerId = null,
        public readonly ?int $amountPaid = null,
        public readonly ?string $notes = null,
        public readonly ?CarbonInterface $paidAt = null,
        public readonly ?int $shiftId = null,
    ) {}
}
