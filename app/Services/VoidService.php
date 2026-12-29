<?php

namespace App\Services;

use App\Enums\ItemType;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoidService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly MenuStockService $menuStock,
        private readonly MembershipService $membership,
        private readonly GymPassService $gymPass,
        private readonly CashLedgerService $cashLedger,
        private readonly ActivityLogger $logger,
    ) {}

    public function void(Transaction $transaction, string $reason, User $owner): Transaction
    {
        if (! $owner->isOwner()) {
            throw new AuthorizationException('Hanya owner yang dapat membatalkan transaksi.');
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'void_reason' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        DB::transaction(function () use ($transaction, $reason, $owner) {
            $locked = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if ($locked->status === TransactionStatus::Void) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi sudah dibatalkan.',
                ]);
            }

            $locked->forceFill([
                'status' => TransactionStatus::Void,
                'void_reason' => $reason,
                'voided_by' => $owner->id,
                'voided_at' => now(),
            ])->save();

            $lines = $locked->items()
                ->where('item_type', ItemType::Product->value)
                ->get()
                ->filter(fn ($item) => $item->product_id !== null)
                ->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'qty' => $item->qty,
                ])
                ->values()
                ->all();

            if ($lines !== []) {
                $this->stock->restore($lines, 'transaction', $locked->id, $owner);
            }

            $hasMenuStockMovements = DB::table('menu_stock_movements')
                ->where('reference_type', 'transaction')
                ->where('reference_id', $locked->id)
                ->exists();

            if ($hasMenuStockMovements) {
                $menuLines = $locked->items()
                    ->where('item_type', ItemType::Menu->value)
                    ->get()
                    ->filter(fn ($item) => $item->menu_id !== null)
                    ->map(fn ($item) => [
                        'menu_id' => $item->menu_id,
                        'qty' => $item->qty,
                    ])
                    ->values()
                    ->all();

                if ($menuLines !== []) {
                    $this->menuStock->restore($menuLines, 'transaction', $locked->id, $owner);
                }
            }

            $this->cashLedger->recordVoidRefund($locked, $owner);

            $this->gymPass->voidFor($locked);

            if ($locked->customer_id !== null) {
                $customer = $locked->customer()->first();

                if ($customer !== null) {
                    $this->membership->reversePoints(
                        $customer,
                        $locked->points_earned,
                        $locked->paid_at?->year
                    );
                    $this->membership->recalculate($customer);
                }
            }

            $this->logger->log('transaction.voided', $locked, "Transaksi {$locked->invoice_no} dibatalkan", [
                'invoice_no' => $locked->invoice_no,
                'reason' => $reason,
                'grand_total' => $locked->grand_total,
            ]);
        });

        return $transaction->refresh();
    }
}
