<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Enums\ItemType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\CashMovement;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportingService
{
    public function transactionsBetween(string $from, string $to): Builder
    {
        return Transaction::query()
            ->where('status', TransactionStatus::Completed->value)
            ->whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to);
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(string $from, string $to, int $lowStockThreshold = 5): array
    {
        $base = $this->transactionsBetween($from, $to);

        $omzet = (int) (clone $base)->sum('grand_total');
        $count = (int) (clone $base)->count();
        $passCount = (int) (clone $base)->where('gym_pass_issued', true)->count();
        $unpaidCount = (int) (clone $base)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->count();
        $unpaidTotal = (int) (clone $base)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->sum('grand_total');
        $newMembers = (int) Customer::query()
            ->whereNotNull('member_since')
            ->whereDate('member_since', '>=', $from)
            ->whereDate('member_since', '<=', $to)
            ->count();

        return [
            'omzet' => $omzet,
            'transaction_count' => $count,
            'average' => $count > 0 ? intdiv($omzet, $count) : 0,
            'pass_count' => $passCount,
            'new_member_count' => $newMembers,
            'unpaid_count' => $unpaidCount,
            'unpaid_total' => $unpaidTotal,
            'top_products' => $this->topProducts($from, $to, 5),
            'low_stock' => Product::query()
                ->lowStock($lowStockThreshold)
                ->orderBy('stock')
                ->limit(5)
                ->get()
                ->map(fn (Product $product) => (object) [
                    'name' => $product->name,
                    'stock' => $product->stock,
                    'type' => 'Produk',
                ])
                ->concat(
                    Menu::query()
                        ->lowStock($lowStockThreshold)
                        ->orderBy('stock')
                        ->limit(5)
                        ->get()
                        ->map(fn (Menu $menu) => (object) [
                            'name' => $menu->name,
                            'stock' => $menu->stock,
                            'type' => 'Menu',
                        ])
                )
                ->sortBy('stock')
                ->take(5)
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function financial(string $from, string $to): array
    {
        $base = $this->transactionsBetween($from, $to);

        $omzet = (int) (clone $base)->sum('grand_total');
        $hpp = $this->costOfGoods($from, $to);
        $unpaidCount = (int) (clone $base)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->count();
        $unpaidTotal = (int) (clone $base)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->sum('grand_total');

        $settled = fn (PaymentMethod $method) => (int) Transaction::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where('payment_method', $method->value)
            ->when($method !== PaymentMethod::Cash, fn ($query) => $query
                ->where('status', TransactionStatus::Completed->value))
            ->whereDate(DB::raw('COALESCE(settled_at, paid_at)'), '>=', $from)
            ->whereDate(DB::raw('COALESCE(settled_at, paid_at)'), '<=', $to)
            ->sum('grand_total');

        $cashReceived = $settled(PaymentMethod::Cash);
        $qrisReceived = $settled(PaymentMethod::Qris);
        $transferReceived = $settled(PaymentMethod::Transfer);

        $cashIn = (int) CashMovement::query()
            ->where('type', CashMovementType::In->value)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->sum('amount');

        $cashOut = (int) CashMovement::query()
            ->whereIn('type', [CashMovementType::Out->value, CashMovementType::Refund->value])
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->sum('amount');

        return [
            'omzet' => $omzet,
            'hpp' => $hpp,
            'gross_profit' => $omzet - $hpp,
            'unpaid_count' => $unpaidCount,
            'unpaid_total' => $unpaidTotal,
            'cash_received' => $cashReceived,
            'qris_received' => $qrisReceived,
            'transfer_received' => $transferReceived,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'expected_cash' => $cashReceived + $cashIn - $cashOut,
        ];
    }

    /**
     * Total transaksi lunas per metode pembayaran pada rentang tanggal (berdasarkan tanggal transaksi).
     *
     * @return array<string, array{label: string, count: int, total: int}>
     */
    public function paymentBreakdown(string $from, string $to): array
    {
        $rows = DB::table('transactions')
            ->where('status', TransactionStatus::Completed->value)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->whereNotNull('payment_method')
            ->whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to)
            ->selectRaw('payment_method, COUNT(*) as transaction_count, SUM(grand_total) as total')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $breakdown = [];

        foreach (PaymentMethod::cases() as $method) {
            $row = $rows->get($method->value);

            $breakdown[$method->value] = [
                'label' => $method->label(),
                'count' => (int) ($row->transaction_count ?? 0),
                'total' => (int) ($row->total ?? 0),
            ];
        }

        return $breakdown;
    }

    public function cashBalance(): int
    {
        $cashReceived = (int) Transaction::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where('payment_method', PaymentMethod::Cash->value)
            ->sum('grand_total');

        $in = (int) CashMovement::query()->where('type', CashMovementType::In->value)->sum('amount');
        $out = (int) CashMovement::query()
            ->whereIn('type', [CashMovementType::Out->value, CashMovementType::Refund->value])
            ->sum('amount');

        return $cashReceived + $in - $out;
    }

    /**
     * Ringkasan laporan penjualan: omset (termasuk belum bayar), HPP, dan laba.
     *
     * @return array<string, int|float>
     */
    public function salesSummary(string $from, string $to): array
    {
        $base = $this->transactionsBetween($from, $to);
        $omzet = (int) (clone $base)->sum('grand_total');
        $hpp = $this->costOfGoods($from, $to);
        $profit = $omzet - $hpp;

        return [
            'omzet' => $omzet,
            'hpp' => $hpp,
            'profit' => $profit,
            'margin' => $omzet > 0 ? round($profit / $omzet * 100, 1) : 0.0,
            'transaction_count' => (int) (clone $base)->count(),
            'unpaid_count' => (int) (clone $base)->where('payment_status', PaymentStatus::Unpaid->value)->count(),
            'unpaid_total' => (int) (clone $base)->where('payment_status', PaymentStatus::Unpaid->value)->sum('grand_total'),
        ];
    }

    public function salesInvoices(string $from, string $to): Builder
    {
        return $this->transactionsBetween($from, $to)
            ->with(['customer.memberTier', 'memberTier', 'cashier', 'gymPass', 'items.addons']);
    }

    /**
     * @return Collection<int, object>
     */
    public function daily(string $from, string $to): Collection
    {
        return $this->transactionsBetween($from, $to)
            ->selectRaw('DATE(paid_at) as day, COUNT(*) as transaction_count, SUM(subtotal) as subtotal, SUM(discount_total) as discount_total, SUM(grand_total) as grand_total')
            ->groupBy('day')
            ->orderBy('day')
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function topProducts(string $from, string $to, int $limit = 20): Collection
    {
        return DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transaction_items.item_type', ItemType::Product->value)
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->whereDate('transactions.paid_at', '>=', $from)
            ->whereDate('transactions.paid_at', '<=', $to)
            ->selectRaw('transaction_items.product_id, transaction_items.name_snapshot, SUM(transaction_items.qty) as qty, SUM(transaction_items.line_total) as total')
            ->groupBy('transaction_items.product_id', 'transaction_items.name_snapshot')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();
    }

    private function costOfGoods(string $from, string $to): int
    {
        $items = (int) DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->whereDate('transactions.paid_at', '>=', $from)
            ->whereDate('transactions.paid_at', '<=', $to)
            ->sum(DB::raw('transaction_items.cost_price * transaction_items.qty'));

        $addons = (int) DB::table('transaction_item_addons')
            ->join('transaction_items', 'transaction_items.id', '=', 'transaction_item_addons.transaction_item_id')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->whereDate('transactions.paid_at', '>=', $from)
            ->whereDate('transactions.paid_at', '<=', $to)
            ->sum(DB::raw('transaction_item_addons.cost_price * transaction_items.qty'));

        return $items + $addons;
    }
}
