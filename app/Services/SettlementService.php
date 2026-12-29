<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    public function __construct(
        private readonly ShiftService $shifts,
        private readonly ActivityLogger $logger,
    ) {}

    public function settle(
        Transaction $transaction,
        PaymentMethod $method,
        ?int $amountPaid,
        User $actor
    ): Transaction {
        return DB::transaction(function () use ($transaction, $method, $amountPaid, $actor) {
            $locked = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if ($locked->status === TransactionStatus::Void) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi yang dibatalkan tidak dapat dilunasi.',
                ]);
            }

            if ($locked->payment_status === PaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi ini sudah lunas.',
                ]);
            }

            $paid = (int) ($amountPaid ?? 0);
            $change = 0;

            if ($method === PaymentMethod::Cash) {
                if ($paid < $locked->grand_total) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'Nominal tunai kurang dari total transaksi.',
                    ]);
                }

                $change = $paid - $locked->grand_total;
            } else {
                $paid = (int) $locked->grand_total;
            }

            $shift = $this->shifts->activeFor($actor);

            $locked->forceFill([
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => $method,
                'amount_paid' => $paid,
                'change_amount' => $change,
                'settled_at' => now(),
                'settled_by' => $actor->id,
                'settled_shift_id' => $shift?->id,
            ])->save();

            $this->logger->log('transaction.settled', $locked, "Transaksi {$locked->invoice_no} dilunasi", [
                'invoice_no' => $locked->invoice_no,
                'payment_method' => $method->label(),
                'amount_paid' => $paid,
                'change_amount' => $change,
            ]);

            return $locked;
        });
    }
}
