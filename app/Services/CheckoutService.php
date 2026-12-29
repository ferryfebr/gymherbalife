<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly StockService $stock,
        private readonly MenuStockService $menuStock,
        private readonly MembershipService $membership,
        private readonly GymPassService $gymPass,
        private readonly InvoiceNumberGenerator $invoices,
        private readonly ActivityLogger $logger,
    ) {}

    public function complete(CheckoutData $data, User $cashier): Transaction
    {
        try {
            return DB::transaction(function () use ($data, $cashier) {
                $existing = Transaction::query()
                    ->where('client_token', $data->clientToken)
                    ->first();

                if ($existing !== null) {
                    return $existing;
                }

                $customer = $data->customerId === null
                    ? null
                    : Customer::query()->lockForUpdate()->find($data->customerId);

                if ($data->customerId !== null && $customer === null) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Customer tidak ditemukan.',
                    ]);
                }

                $productIds = collect($data->items)
                    ->filter(fn (array $item) => ($item['type'] ?? null) === 'product')
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->sort()
                    ->values();

                if ($productIds->isNotEmpty()) {
                    Product::query()
                        ->whereIn('id', $productIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();
                }

                $menuIds = collect($data->items)
                    ->filter(fn (array $item) => ($item['type'] ?? null) === 'menu')
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->sort()
                    ->values();

                if ($menuIds->isNotEmpty()) {
                    Menu::query()
                        ->whereIn('id', $menuIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();
                }

                $cart = $this->pricing->price($data->items, $customer);
                $paidAt = $data->paidAt ?? now();

                $amountPaid = null;
                $changeAmount = 0;
                $paymentMethod = $data->paymentMethod;
                $isPaid = $data->paymentStatus === PaymentStatus::Paid;

                if (! $isPaid) {
                    $paymentMethod = null;
                } elseif ($paymentMethod === PaymentMethod::Cash) {
                    $amountPaid = (int) ($data->amountPaid ?? 0);

                    if ($amountPaid < $cart['grand_total']) {
                        throw ValidationException::withMessages([
                            'amount_paid' => 'Nominal tunai kurang dari total transaksi.',
                        ]);
                    }

                    $changeAmount = $amountPaid - $cart['grand_total'];
                }

                $transaction = Transaction::create([
                    'invoice_no' => $this->invoices->next($paidAt),
                    'client_token' => $data->clientToken,
                    'cashier_id' => $cashier->id,
                    'customer_id' => $customer?->id,
                    'customer_label' => $customer?->name ?? 'Umum',
                    'subtotal' => $cart['subtotal'],
                    'discount_total' => $cart['discount_total'],
                    'grand_total' => $cart['grand_total'],
                    'spend_amount' => $cart['spend_amount'],
                    'points_earned' => $cart['points_earned'],
                    'payment_method' => $paymentMethod,
                    'payment_status' => $data->paymentStatus,
                    'shift_id' => $data->shiftId,
                    'settled_shift_id' => $isPaid ? $data->shiftId : null,
                    'settled_at' => $isPaid ? $paidAt : null,
                    'settled_by' => $isPaid ? $cashier->id : null,
                    'amount_paid' => $amountPaid,
                    'change_amount' => $changeAmount,
                    'tier_id_applied' => $cart['tier_id'],
                    'discount_percent_applied' => $cart['discount_percent'],
                    'gym_pass_issued' => false,
                    'status' => TransactionStatus::Completed,
                    'paid_at' => $paidAt,
                    'notes' => $data->notes,
                ]);

                foreach ($cart['items'] as $item) {
                    $transactionItem = $transaction->items()->create(
                        Arr::except($item, ['addons'])
                    );

                    foreach ($item['addons'] as $addon) {
                        $transactionItem->addons()->create($addon);
                    }
                }

                $stockLines = collect($cart['items'])
                    ->where('item_type', 'product')
                    ->map(fn (array $item) => [
                        'product_id' => $item['product_id'],
                        'qty' => $item['qty'],
                    ])
                    ->values()
                    ->all();

                if ($stockLines !== []) {
                    $this->stock->deduct(
                        $stockLines,
                        'transaction',
                        $transaction->id,
                        $cashier
                    );
                }

                $menuStockLines = collect($cart['items'])
                    ->where('item_type', 'menu')
                    ->filter(fn (array $item) => $item['menu_id'] !== null)
                    ->map(fn (array $item) => [
                        'menu_id' => $item['menu_id'],
                        'qty' => $item['qty'],
                    ])
                    ->values()
                    ->all();

                if ($menuStockLines !== []) {
                    $this->menuStock->deduct(
                        $menuStockLines,
                        'transaction',
                        $transaction->id,
                        $cashier
                    );
                }

                $this->gymPass->issueIfEligible($transaction);

                if ($customer !== null) {
                    $this->membership->applySpend(
                        $customer,
                        $cart['spend_amount'],
                        $transaction->id,
                        $cashier
                    );

                    $this->membership->applyPoints(
                        $customer,
                        $cart['points_earned'],
                        $transaction->id,
                        $cashier
                    );
                }

                $this->logger->log('transaction.completed', $transaction, "Transaksi {$transaction->invoice_no} selesai", [
                    'invoice_no' => $transaction->invoice_no,
                    'grand_total' => $transaction->grand_total,
                    'subtotal' => $transaction->subtotal,
                    'discount_total' => $transaction->discount_total,
                    'payment_status' => $transaction->payment_status->label(),
                    'payment_method' => $transaction->payment_method?->label() ?? '-',
                ]);

                return $transaction;
            });
        } catch (QueryException $exception) {
            $existing = Transaction::query()
                ->where('client_token', $data->clientToken)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }
    }
}
