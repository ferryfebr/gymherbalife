<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShiftStatus;
use App\Models\CashMovement;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftService
{
    public function activeFor(User $user): ?Shift
    {
        return $user->shifts()
            ->where('status', ShiftStatus::Open->value)
            ->latest('opened_at')
            ->first();
    }

    public function open(User $user, int $openingCash): Shift
    {
        if ($openingCash < 0) {
            throw ValidationException::withMessages([
                'opening_cash' => 'Kas awal tidak boleh negatif.',
            ]);
        }

        return DB::transaction(function () use ($user, $openingCash) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $active = $this->activeFor($lockedUser);

            if ($active !== null) {
                throw ValidationException::withMessages([
                    'opening_cash' => $active->isFromToday()
                        ? 'Anda masih memiliki shift yang terbuka.'
                        : 'Shift kemarin belum ditutup. Tutup shift tersebut terlebih dahulu.',
                ]);
            }

            return Shift::create([
                'user_id' => $lockedUser->id,
                'opened_at' => now(),
                'opening_cash' => $openingCash,
                'status' => ShiftStatus::Open,
            ]);
        });
    }

    public function expectedCash(Shift $shift): int
    {
        $sales = (int) Transaction::query()
            ->where('settled_shift_id', $shift->id)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where('payment_method', PaymentMethod::Cash->value)
            ->sum('grand_total');

        $in = (int) CashMovement::query()
            ->where('shift_id', $shift->id)
            ->where('type', CashMovementType::In->value)
            ->sum('amount');

        $out = (int) CashMovement::query()
            ->where('shift_id', $shift->id)
            ->whereIn('type', [CashMovementType::Out->value, CashMovementType::Refund->value])
            ->sum('amount');

        return (int) $shift->opening_cash + $sales + $in - $out;
    }

    public function close(Shift $shift, User $user, int $closingCash, ?string $note = null): Shift
    {
        if ($closingCash < 0) {
            throw ValidationException::withMessages([
                'closing_cash' => 'Kas akhir tidak boleh negatif.',
            ]);
        }

        return DB::transaction(function () use ($shift, $user, $closingCash, $note) {
            $locked = Shift::query()->lockForUpdate()->findOrFail($shift->id);

            if (! $locked->isOpen()) {
                throw ValidationException::withMessages([
                    'shift' => 'Shift ini sudah ditutup.',
                ]);
            }

            if ($locked->user_id !== $user->id && ! $user->isOwner()) {
                throw ValidationException::withMessages([
                    'shift' => 'Anda tidak dapat menutup shift pengguna lain.',
                ]);
            }

            $expected = $this->expectedCash($locked);
            $difference = $closingCash - $expected;

            if ($difference !== 0 && trim((string) $note) === '') {
                throw ValidationException::withMessages([
                    'closing_note' => 'Catatan wajib diisi jika ada selisih kas.',
                ]);
            }

            $locked->forceFill([
                'closed_at' => now(),
                'closing_cash' => $closingCash,
                'expected_cash' => $expected,
                'difference' => $difference,
                'closing_note' => $note !== null ? trim($note) : null,
                'status' => ShiftStatus::Closed,
            ])->save();

            return $locked;
        });
    }
}
