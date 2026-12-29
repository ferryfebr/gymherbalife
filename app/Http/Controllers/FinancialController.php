<?php

namespace App\Http\Controllers;

use App\Enums\CashMovementType;
use App\Http\Requests\CashMovementRequest;
use App\Models\CashMovement;
use App\Models\Shift;
use App\Services\ActivityLogger;
use App\Services\CashLedgerService;
use App\Services\ReportingService;
use App\Services\ShiftService;
use App\Support\DateRange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FinancialController extends Controller
{
    public function index(Request $request, ReportingService $reporting, ShiftService $shifts): View
    {
        $cashBalance = $reporting->cashBalance();
        $activeShift = Shift::query()->where('status', 'open')->latest('opened_at')->first();
        $displayCash = $activeShift !== null ? $shifts->expectedCash($activeShift) : $cashBalance;
        $displayCashLabel = $activeShift !== null ? 'Dari shift aktif' : 'Saldo kas tercatat';
        [$from, $to, $preset] = $this->range($request);

        $movements = CashMovement::query()
            ->with('user:id,name')
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.finance.index', [
            'metrics' => $reporting->financial($from, $to),
            'from' => $from,
            'to' => $to,
            'preset' => $preset,
            'movements' => $movements,
            'cashBalance' => $cashBalance,
            'displayCash' => $displayCash,
            'displayCashLabel' => $displayCashLabel,
        ]);
    }

    public function store(
        CashMovementRequest $request,
        CashLedgerService $ledger,
        ActivityLogger $logger,
        ReportingService $reporting,
        ShiftService $shifts
    ): RedirectResponse {
        $data = $request->validated();
        $type = CashMovementType::from($data['type']);

        $activeShift = Shift::query()->where('status', 'open')->latest('opened_at')->first();
        $availableCash = $activeShift !== null ? $shifts->expectedCash($activeShift) : $reporting->cashBalance();

        if ($type === CashMovementType::Out && (int) $data['amount'] > $availableCash) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal keluar melebihi saldo kas yang tersedia.',
            ]);
        }

        $movement = $ledger->record(
            $type,
            (int) $data['amount'],
            $data['note'] ?? null,
            $request->user(),
            $activeShift
        );

        $logger->log('cash.movement', $movement, $type->label(), [
            'amount' => $movement->amount,
            'note' => $movement->note,
        ]);

        return redirect()
            ->route('admin.finance.index')
            ->with('status', 'Pencatatan kas berhasil disimpan.');
    }

    /**
     * @return array{0: string, 1: string, 2: string|null}
     */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'preset' => ['nullable', 'in:today,yesterday,week,month,last_month'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return DateRange::resolve(
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            $data['preset'] ?? null,
            'month'
        );
    }
}
