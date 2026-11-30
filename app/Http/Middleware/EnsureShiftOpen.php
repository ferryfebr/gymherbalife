<?php

namespace App\Http\Middleware;

use App\Services\ShiftService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureShiftOpen
{
    public function __construct(private readonly ShiftService $shifts) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $shift = $user === null ? null : $this->shifts->activeFor($user);

        $message = match (true) {
            $shift === null => 'Buka shift dan isi kas awal sebelum memakai kasir.',
            ! $shift->isFromToday() => 'Shift kemarin belum ditutup. Tutup shift terlebih dahulu.',
            default => null,
        };

        if ($message === null) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 409);
        }

        return redirect()->route('shifts.index')->with('error', $message);
    }
}
