<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Enums\PaymentMethod;
use App\Models\CashMovement;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CashLedgerService
{
    public function __construct(
        private readonly ShiftService $shifts,
    ) {}

    public function record(
        CashMovementType $type,
        int $amount,
        ?string $note,
        User $user,
        ?Shift $shift = null,
        ?Transaction $transaction = null
    ): CashMovement {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal kas harus lebih dari nol.',
            ]);
        }

        return CashMovement::create([
            'type' => $type,
            'amount' => $amount,
            'note' => $note !== null ? trim($note) : null,
            'shift_id' => ($shift ?? $this->shifts->activeFor($user))?->id,
            'transaction_id' => $transaction?->id,
            'user_id' => $user->id,
        ]);
    }

    public function recordVoidRefund(Transaction $transaction, User $actor): ?CashMovement
    {
        if (
            ! $transaction->isPaid()
            || $transaction->payment_method !== PaymentMethod::Cash
            || $transaction->grand_total <= 0
        ) {
            return null;
        }

        $shift = $transaction->settledShift;

        if ($shift === null || ! $shift->isOpen()) {
            $shift = $this->shifts->activeFor($actor);
        }

        return $this->record(
            CashMovementType::Refund,
            (int) $transaction->grand_total,
            'Pengembalian dana '.$transaction->invoice_no,
            $actor,
            $shift,
            $transaction
        );
    }
}
