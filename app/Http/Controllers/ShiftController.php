<?php

namespace App\Http\Controllers;

use App\Enums\ShiftStatus;
use App\Http\Requests\CloseShiftRequest;
use App\Http\Requests\OpenShiftRequest;
use App\Models\Shift;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CsvExporter;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShiftController extends Controller
{
    public function index(Request $request, ShiftService $shifts): View
    {
        $user = $request->user();
        $active = $shifts->activeFor($user);

        $history = Shift::query()
            ->with('user:id,name')
            ->when(! $user->isOwner(), fn ($query) => $query->where('user_id', $user->id))
            ->when($user->isOwner() && $request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->latest('opened_at')
            ->paginate(20)
            ->withQueryString();

        return view('shifts.index', [
            'activeShift' => $active,
            'expectedCash' => $active === null ? null : $shifts->expectedCash($active),
            'history' => $history,
            'cashiers' => $user->isOwner()
                ? User::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function open(OpenShiftRequest $request, ShiftService $shifts, ActivityLogger $logger): RedirectResponse
    {
        $shift = $shifts->open($request->user(), (int) $request->validated('opening_cash'));

        $logger->log('shift.opened', $shift, 'Shift dibuka', [
            'opening_cash' => $shift->opening_cash,
        ]);

        return redirect()
            ->route('pos.index')
            ->with('status', 'Shift berhasil dibuka.');
    }

    public function close(
        CloseShiftRequest $request,
        Shift $shift,
        ShiftService $shifts,
        ActivityLogger $logger
    ): RedirectResponse {
        $closed = $shifts->close(
            $shift,
            $request->user(),
            (int) $request->validated('closing_cash'),
            $request->validated('closing_note')
        );

        $logger->log('shift.closed', $closed, 'Shift ditutup', [
            'expected_cash' => $closed->expected_cash,
            'closing_cash' => $closed->closing_cash,
            'difference' => $closed->difference,
        ]);

        return redirect()
            ->route('shifts.index')
            ->with('status', 'Shift berhasil ditutup.');
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $query = Shift::query()
            ->with('user:id,name')
            ->when($request->integer('user_id'), fn ($query, $value) => $query->where('user_id', $value))
            ->when($request->boolean('closed_only'), fn ($query) => $query->where('status', ShiftStatus::Closed->value))
            ->orderBy('opened_at');

        $rows = (function () use ($query) {
            foreach ($query->lazy(500) as $shift) {
                yield [
                    $shift->opened_at?->format('d/m/Y H:i') ?? '-',
                    $shift->closed_at?->format('d/m/Y H:i') ?? '-',
                    $shift->user?->name ?? '-',
                    $shift->opening_cash,
                    $shift->expected_cash ?? '-',
                    $shift->closing_cash ?? '-',
                    $shift->difference ?? '-',
                    $shift->status->label(),
                    $shift->closing_note ?? '-',
                ];
            }
        })();

        return app(CsvExporter::class)->stream('riwayat-shift-'.now()->format('Ymd').'.csv', [
            'Waktu Buka', 'Waktu Tutup', 'Kasir', 'Kas Awal (Rp)', 'Kas Seharusnya (Rp)',
            'Kas Akhir (Rp)', 'Selisih (Rp)', 'Status', 'Catatan',
        ], $rows);
    }
}
