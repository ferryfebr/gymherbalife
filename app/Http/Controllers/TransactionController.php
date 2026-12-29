<?php

namespace App\Http\Controllers;

use App\Enums\GymPassStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Http\Requests\SettleTransactionRequest;
use App\Http\Requests\VoidRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReceiptService;
use App\Services\SettlementService;
use App\Services\VoidService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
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

        [$dateFrom, $dateTo, $preset] = $this->resolveDates(
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            $data['preset'] ?? null
        );

        $term = trim((string) ($data['q'] ?? ''));
        $isOwner = $request->user()->isOwner();

        $query = Transaction::query()
            ->with(['customer.memberTier', 'memberTier', 'cashier', 'gymPass'])
            ->withCount('items')
            ->when($dateFrom, fn ($query) => $query->whereDate('paid_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('paid_at', '<=', $dateTo))
            ->when($term !== '', function ($query) use ($term) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

                $query->where(function ($query) use ($escaped) {
                    $query->where('invoice_no', 'like', "%{$escaped}%")
                        ->orWhere('customer_label', 'like', "%{$escaped}%")
                        ->orWhereHas('customer', function ($query) use ($escaped) {
                            $query->where('name', 'like', "%{$escaped}%")
                                ->orWhere('phone', 'like', "%{$escaped}%");
                        });
                });
            })
            ->when($data['payment_method'] ?? null, fn ($query, $value) => $query->where('payment_method', $value))
            ->when($data['payment_status'] ?? null, fn ($query, $value) => $query->where('payment_status', $value))
            ->when($data['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when(($data['customer_type'] ?? null) === 'member', fn ($query) => $query
                ->whereHas('customer', fn ($query) => $query->where('is_member', true)))
            ->when(($data['customer_type'] ?? null) === 'general', fn ($query) => $query
                ->whereNull('customer_id'))
            ->when($request->boolean('gym_pass_today'), fn ($query) => $query
                ->whereHas('gymPass', fn ($query) => $query
                    ->where('status', GymPassStatus::Active->value)
                    ->whereDate('valid_date', '<=', today())
                    ->where('expires_at', '>=', now())))
            ->when($isOwner && ($data['cashier_id'] ?? null), fn ($query) => $query
                ->where('cashier_id', $data['cashier_id']));

        $totalCount = (clone $query)->count();
        $totalAmount = (clone $query)
            ->where('status', TransactionStatus::Completed->value)
            ->sum('grand_total');
        $unpaidTotal = (clone $query)
            ->where('status', TransactionStatus::Completed->value)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->sum('grand_total');

        $transactions = $query
            ->latest('paid_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'totalCount' => $totalCount,
            'totalAmount' => $totalAmount,
            'unpaidTotal' => $unpaidTotal,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'preset' => $preset,
            'filters' => $data,
            'cashiers' => $isOwner
                ? User::query()->where('role', Role::Cashier)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load([
            'items.addons',
            'cashier',
            'customer.memberTier',
            'memberTier',
            'gymPass',
            'voidedBy',
            'settledBy',
            'settledShift',
        ]);

        return view('transactions.show', [
            'transaction' => $transaction,
        ]);
    }

    public function void(
        VoidRequest $request,
        Transaction $transaction,
        VoidService $voids
    ): RedirectResponse {
        $voids->void($transaction, $request->validated('void_reason'), $request->user());

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', "Transaksi {$transaction->invoice_no} dibatalkan.");
    }

    public function settle(
        SettleTransactionRequest $request,
        Transaction $transaction,
        SettlementService $settlements
    ): RedirectResponse {
        $data = $request->validated();

        $settlements->settle(
            $transaction,
            PaymentMethod::from($data['payment_method']),
            isset($data['amount_paid']) ? (int) $data['amount_paid'] : null,
            $request->user()
        );

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', "Transaksi {$transaction->invoice_no} ditandai lunas.");
    }

    public function receipt(
        Request $request,
        Transaction $transaction,
        ReceiptService $receipts
    ): JsonResponse|Response {
        $receipt = $receipts->render($transaction);

        if ($request->expectsJson()) {
            return response()->json([
                'receipt' => $receipt,
                'receipt_html' => $receipts->renderHtml($receipt),
                'width' => $receipts->width(),
                'rawbt_url' => $receipts->rawbtUrl($receipt),
            ]);
        }

        return response($receipt, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: string|null, 1: string|null, 2: string|null}
     */
    private function resolveDates(?string $from, ?string $to, ?string $preset): array
    {
        if ($preset === null) {
            return [$from, $to, null];
        }

        $now = Carbon::now();

        return match ($preset) {
            'today' => [$now->toDateString(), $now->toDateString(), 'today'],
            'week' => [
                $now->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                $now->copy()->endOfWeek(Carbon::SUNDAY)->toDateString(),
                'week',
            ],
            'month' => [
                $now->copy()->startOfMonth()->toDateString(),
                $now->copy()->endOfMonth()->toDateString(),
                'month',
            ],
            default => [$from, $to, null],
        };
    }
}
