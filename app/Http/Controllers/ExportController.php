<?php

namespace App\Http\Controllers;

use App\Enums\GymPassStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\MenuStockMovement;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CsvExporter;
use App\Services\ReportingService;
use App\Services\SettingService;
use App\Support\ActivityAction;
use App\Support\ActivityLogDetails;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function export(
        Request $request,
        string $type,
        CsvExporter $csv,
        ReportingService $reporting,
        ActivityLogger $logger
    ): StreamedResponse {
        $response = match ($type) {
            'transactions' => $this->transactions($request, $csv),
            'members' => $this->members($request, $csv),
            'daily' => $this->daily($request, $csv, $reporting),
            'top-products' => $this->topProducts($request, $csv, $reporting),
            'activity-logs' => $this->activityLogs($request, $csv),
            'stock' => $this->stock($request, $csv),
        };

        $logger->log('export.'.$type, null, 'Ekspor CSV', [
            'type' => $type,
            'filters' => $request->query(),
        ]);

        return $response;
    }

    private function transactions(Request $request, CsvExporter $csv): StreamedResponse
    {
        $data = $request->validate([
            'preset' => ['nullable', 'in:today,yesterday,week,month,last_month'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'q' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'status' => ['nullable', Rule::enum(TransactionStatus::class)],
            'customer_type' => ['nullable', 'in:member,general'],
            'gym_pass_today' => ['nullable', 'boolean'],
            'cashier_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        [$from, $to] = DateRange::resolve(
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            $data['preset'] ?? null,
            'month'
        );

        $term = trim((string) ($data['q'] ?? ''));

        $query = Transaction::query()
            ->with(['cashier:id,name', 'customer:id,name,phone,is_member', 'memberTier:id,name,discount_percent', 'gymPass'])
            ->whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to)
            ->when($term !== '', function (Builder $query) use ($term) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
                $query->where(function ($query) use ($escaped) {
                    $query->where('invoice_no', 'like', "%{$escaped}%")
                        ->orWhere('customer_label', 'like', "%{$escaped}%")
                        ->orWhereHas('customer', fn ($query) => $query
                            ->where('name', 'like', "%{$escaped}%")
                            ->orWhere('phone', 'like', "%{$escaped}%"));
                });
            })
            ->when($data['payment_method'] ?? null, fn (Builder $query, $value) => $query->where('payment_method', $value))
            ->when($data['payment_status'] ?? null, fn (Builder $query, $value) => $query->where('payment_status', $value))
            ->when($data['status'] ?? null, fn (Builder $query, $value) => $query->where('status', $value))
            ->when(($data['customer_type'] ?? null) === 'member', fn (Builder $query) => $query
                ->whereHas('customer', fn ($query) => $query->where('is_member', true)))
            ->when(($data['customer_type'] ?? null) === 'general', fn (Builder $query) => $query
                ->whereNull('customer_id'))
            ->when($request->boolean('gym_pass_today'), fn (Builder $query) => $query
                ->whereHas('gymPass', fn ($query) => $query
                    ->where('status', GymPassStatus::Active->value)
                    ->whereDate('valid_date', '<=', today())
                    ->where('expires_at', '>=', now())))
            ->when($data['cashier_id'] ?? null, fn (Builder $query, $value) => $query
                ->where('cashier_id', $value))
            ->orderBy('paid_at')
            ->orderBy('id');

        $filters = array_filter([
            $term !== '' ? 'Cari: '.$term : null,
            ! empty($data['payment_method']) ? 'Metode: '.PaymentMethod::from($data['payment_method'])->label() : null,
            ! empty($data['payment_status']) ? 'Status bayar: '.PaymentStatus::from($data['payment_status'])->label() : null,
            ! empty($data['status']) ? 'Status transaksi: '.TransactionStatus::from($data['status'])->label() : null,
            ($data['customer_type'] ?? null) === 'member' ? 'Jenis: Member' : (($data['customer_type'] ?? null) === 'general' ? 'Jenis: Umum' : null),
            $request->boolean('gym_pass_today') ? 'Hanya pass gym aktif hari ini' : null,
            ! empty($data['cashier_id']) ? 'Kasir: '.(User::query()->whereKey($data['cashier_id'])->value('name') ?? '-') : null,
        ]);

        $totals = ['count' => 0, 'subtotal' => 0, 'discount' => 0, 'grand_total' => 0, 'spend' => 0];

        $rows = (function () use ($query, $csv, &$totals) {
            foreach ($query->lazy(500) as $transaction) {
                if ($transaction->status === TransactionStatus::Completed) {
                    $totals['count']++;
                    $totals['subtotal'] += (int) $transaction->subtotal;
                    $totals['discount'] += (int) $transaction->discount_total;
                    $totals['grand_total'] += (int) $transaction->grand_total;
                    $totals['spend'] += (int) $transaction->spend_amount;
                }

                $pass = $transaction->gymPass;
                $passLabel = $pass === null
                    ? '-'
                    : 'Pass '.$pass->durationLabel().' - '.$pass->status->label();

                yield [
                    $transaction->invoice_no,
                    $transaction->paid_at?->format('d/m/Y H:i') ?? '-',
                    $transaction->cashier?->name ?? '-',
                    $transaction->customer_label ?? 'Umum',
                    $transaction->customer?->phoneDisplay() ?? '-',
                    $transaction->memberTier?->discountLabel() ?? 'Tanpa diskon',
                    $csv->rupiah($transaction->subtotal),
                    $csv->rupiah($transaction->discount_total),
                    $csv->rupiah($transaction->grand_total),
                    $csv->rupiah($transaction->spend_amount),
                    $transaction->payment_status->label(),
                    $transaction->payment_method?->label() ?? '-',
                    $transaction->status->label(),
                    $passLabel,
                    $transaction->void_reason ?? '-',
                ];
            }
        })();

        return $csv->stream('transaksi-'.$from.'-'.$to.'.csv', [
            'No. Invoice', 'Tanggal', 'Kasir', 'Pelanggan', 'No. HP', 'Diskon Member',
            'Subtotal (Rp)', 'Diskon (Rp)', 'Total (Rp)', 'Total Belanja Member (Rp)',
            'Status Pembayaran', 'Metode Pembayaran', 'Status Transaksi', 'Pass Gym', 'Alasan Batal',
        ], $rows, [
            'title' => 'LAPORAN TRANSAKSI PENJUALAN',
            'meta' => $this->reportMeta($from, $to, $filters !== [] ? 'Filter' : null, $filters !== [] ? implode('; ', $filters) : null),
            'totals' => fn () => [
                'TOTAL ('.$totals['count'].' transaksi)',
                '', '', '', '', '',
                $csv->rupiah($totals['subtotal']),
                $csv->rupiah($totals['discount']),
                $csv->rupiah($totals['grand_total']),
                $csv->rupiah($totals['spend']),
                '', '', '', '', '',
            ],
            'footer' => 'Catatan: transaksi belum bayar sudah tercatat di omset dan sudah dihitung dalam laba bersih.',
        ]);
    }

    private function members(Request $request, CsvExporter $csv): StreamedResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', 'integer', 'exists:member_tiers,id'],
        ]);

        $term = trim((string) ($data['q'] ?? ''));

        $query = Customer::query()
            ->with(['memberTier:id,name,discount_percent', 'creator:id,name'])
            ->when($data['tier'] ?? null, fn (Builder $query, $value) => $query
                ->where('member_tier_id', $value))
            ->when($term !== '', fn (Builder $query) => $query->search($term))
            ->orderBy('name')
            ->orderBy('id');

        $filters = array_filter([
            $term !== '' ? 'Cari: '.$term : null,
            ! empty($data['tier']) ? 'Diskon: '.(MemberTier::query()->find($data['tier'])?->discountLabel() ?? '-') : null,
        ]);

        $totals = ['count' => 0, 'lifetime' => 0, 'opening' => 0];

        $rows = (function () use ($query, $csv, &$totals) {
            foreach ($query->lazy(500) as $customer) {
                $totals['count']++;
                $totals['lifetime'] += (int) $customer->lifetime_spend;
                $totals['opening'] += (int) $customer->opening_spend;

                yield [
                    $customer->name,
                    $customer->phoneDisplay(),
                    $customer->memberTier?->discountLabel() ?? 'Tanpa diskon',
                    $csv->rupiah($customer->lifetime_spend),
                    $csv->rupiah($customer->opening_spend),
                    $customer->member_since?->format('d/m/Y') ?? '-',
                    $customer->creator?->name ?? '-',
                    $customer->ktp_photo_path !== null ? 'Ada' : 'Belum ada',
                ];
            }
        })();

        return $csv->stream('member-'.now()->format('Ymd').'.csv', [
            'Nama', 'No. HP', 'Diskon', 'Total Belanja (Rp)', 'Belanja Sebelum Aplikasi (Rp)',
            'Member Sejak', 'Dibuat Oleh', 'Foto KTP',
        ], $rows, [
            'title' => 'LAPORAN DATA MEMBER & PELANGGAN',
            'meta' => $this->reportMeta(null, null, $filters !== [] ? 'Filter' : null, $filters !== [] ? implode('; ', $filters) : null),
            'totals' => fn () => [
                'TOTAL ('.$totals['count'].' pelanggan)',
                '', '',
                $csv->rupiah($totals['lifetime']),
                $csv->rupiah($totals['opening']),
                '', '', '',
            ],
        ]);
    }

    private function daily(Request $request, CsvExporter $csv, ReportingService $reporting): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $rowsCollection = $reporting->daily($from, $to);
        $totals = ['days' => $rowsCollection->count(), 'count' => 0, 'subtotal' => 0, 'discount' => 0, 'grand_total' => 0];

        $rows = $rowsCollection->map(function ($row) use ($csv, &$totals) {
            $totals['count'] += (int) $row->transaction_count;
            $totals['subtotal'] += (int) $row->subtotal;
            $totals['discount'] += (int) $row->discount_total;
            $totals['grand_total'] += (int) $row->grand_total;

            return [
                Carbon::parse($row->day)->format('d/m/Y'),
                $row->transaction_count,
                $csv->rupiah($row->subtotal),
                $csv->rupiah($row->discount_total),
                $csv->rupiah($row->grand_total),
            ];
        });

        return $csv->stream('penjualan-harian-'.$from.'-'.$to.'.csv', [
            'Tanggal', 'Jumlah Transaksi', 'Subtotal (Rp)', 'Diskon (Rp)', 'Total (Rp)',
        ], $rows, [
            'title' => 'LAPORAN PENJUALAN HARIAN',
            'meta' => $this->reportMeta($from, $to),
            'totals' => fn () => [
                'TOTAL ('.$totals['days'].' hari)',
                $totals['count'],
                $csv->rupiah($totals['subtotal']),
                $csv->rupiah($totals['discount']),
                $csv->rupiah($totals['grand_total']),
            ],
        ]);
    }

    private function topProducts(Request $request, CsvExporter $csv, ReportingService $reporting): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $rowsCollection = $reporting->topProducts($from, $to, 500);
        $totals = ['qty' => 0, 'total' => 0];

        $rows = $rowsCollection->map(function ($row) use ($csv, &$totals) {
            $totals['qty'] += (int) $row->qty;
            $totals['total'] += (int) $row->total;

            return [
                $row->name_snapshot,
                $row->qty,
                $csv->rupiah($row->total),
            ];
        });

        return $csv->stream('produk-terlaris-'.$from.'-'.$to.'.csv', [
            'Produk', 'Terjual (Qty)', 'Nilai Penjualan (Rp)',
        ], $rows, [
            'title' => 'LAPORAN PRODUK TERLARIS',
            'meta' => $this->reportMeta($from, $to),
            'totals' => fn () => [
                'TOTAL',
                $totals['qty'],
                $csv->rupiah($totals['total']),
            ],
        ]);
    }

    private function activityLogs(Request $request, CsvExporter $csv): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'string', 'max:100'],
        ]);

        $query = ActivityLog::query()
            ->with('user:id,name,username')
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($data['user_id'] ?? null, fn (Builder $query, $value) => $query->where('user_id', $value))
            ->when($data['action'] ?? null, fn (Builder $query, $value) => $query->where('action', $value))
            ->orderBy('created_at')
            ->orderBy('id');

        $filters = array_filter([
            ! empty($data['user_id']) ? 'User: '.(User::query()->whereKey($data['user_id'])->value('name') ?? '-') : null,
            ! empty($data['action']) ? 'Aksi: '.ActivityAction::label($data['action']) : null,
        ]);

        $rows = (function () use ($query) {
            foreach ($query->lazy(500) as $log) {
                yield [
                    $log->created_at?->format('d/m/Y H:i:s') ?? '-',
                    $log->user?->name ?? 'Sistem',
                    $log->user?->username ?? '-',
                    ActivityAction::label($log->action),
                    $log->description,
                    ActivityLogDetails::asText($log->meta),
                    $log->ip_address ?? '-',
                ];
            }
        })();

        return $csv->stream('log-aktivitas-'.$from.'-'.$to.'.csv', [
            'Waktu', 'Nama Pengguna', 'Username', 'Aksi', 'Keterangan', 'Detail Perubahan', 'Alamat IP',
        ], $rows, [
            'title' => 'LOG AKTIVITAS APLIKASI',
            'meta' => $this->reportMeta($from, $to, $filters !== [] ? 'Filter' : null, $filters !== [] ? implode('; ', $filters) : null),
        ]);
    }

    private function stock(Request $request, CsvExporter $csv): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $data = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'menu_id' => ['nullable', 'integer', 'exists:menus,id'],
            'type' => ['nullable', 'in:in,sale,adjustment,void_return'],
        ]);

        $productMovements = StockMovement::query()
            ->with(['product:id,name', 'user:id,name'])
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($data['product_id'] ?? null, fn (Builder $query, $value) => $query->where('product_id', $value))
            ->when($data['type'] ?? null, fn (Builder $query, $value) => $query->where('type', $value))
            ->get()
            ->map(fn (StockMovement $movement) => [
                'sort' => sprintf('%s-%010d', $movement->created_at?->format('Y-m-d H:i:s'), $movement->id),
                'row' => [
                    $movement->created_at?->format('d/m/Y H:i') ?? '-',
                    'Produk',
                    $movement->product?->name ?? '-',
                    $movement->type->label(),
                    $movement->qty,
                    $movement->stock_after,
                    $movement->note ?? '-',
                    $movement->user?->name ?? '-',
                    $movement->reference_type ?? '-',
                    $movement->reference_id ?? '-',
                ],
            ]);

        $menuMovements = MenuStockMovement::query()
            ->with(['menu:id,name', 'user:id,name'])
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($data['menu_id'] ?? null, fn (Builder $query, $value) => $query->where('menu_id', $value))
            ->when($data['type'] ?? null, fn (Builder $query, $value) => $query->where('type', $value))
            ->get()
            ->map(fn (MenuStockMovement $movement) => [
                'sort' => sprintf('%s-%010d', $movement->created_at?->format('Y-m-d H:i:s'), $movement->id),
                'row' => [
                    $movement->created_at?->format('d/m/Y H:i') ?? '-',
                    'Menu',
                    $movement->menu?->name ?? '-',
                    $movement->type->label(),
                    $movement->qty,
                    $movement->stock_after,
                    $movement->note ?? '-',
                    $movement->user?->name ?? '-',
                    $movement->reference_type ?? '-',
                    $movement->reference_id ?? '-',
                ],
            ]);

        $rows = $productMovements
            ->concat($menuMovements)
            ->sortBy('sort')
            ->pluck('row')
            ->values();

        return $csv->stream('pergerakan-stok-'.$from.'-'.$to.'.csv', [
            'Waktu', 'Jenis Item', 'Nama Item', 'Jenis Pergerakan', 'Jumlah', 'Stok Akhir',
            'Catatan', 'Pengguna', 'Referensi', 'ID Referensi',
        ], $rows, [
            'title' => 'LAPORAN PERGERAKAN STOK',
            'meta' => $this->reportMeta($from, $to),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function reportMeta(?string $from, ?string $to, ?string $extraLabel = null, ?string $extraValue = null): array
    {
        $storeName = trim((string) app(SettingService::class)->get('store_name', config('app.name')));

        $meta = [];

        if ($storeName !== '') {
            $meta['Toko'] = $storeName;
        }

        if ($from !== null && $to !== null) {
            $meta['Periode'] = Carbon::parse($from)->format('d/m/Y').' s.d. '.Carbon::parse($to)->format('d/m/Y');
        }

        $meta['Dicetak'] = now()->format('d/m/Y H:i');

        if ($extraLabel !== null && $extraValue !== null && trim($extraValue) !== '') {
            $meta[$extraLabel] = $extraValue;
        }

        return $meta;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'preset' => ['nullable', 'in:today,yesterday,week,month,last_month'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        [$from, $to] = DateRange::resolve(
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            $data['preset'] ?? null,
            'month'
        );

        return [$from, $to];
    }
}
