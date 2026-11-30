<?php

namespace App\Support;

use Illuminate\Support\Carbon;

final class DateRange
{
    /**
     * @return array{0: string, 1: string, 2: string|null}
     */
    public static function resolve(
        ?string $from,
        ?string $to,
        ?string $preset,
        string $defaultPreset = 'today'
    ): array {
        if ($preset === null && $from === null && $to === null) {
            $preset = $defaultPreset;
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
            default => [
                $from ?? $now->copy()->startOfMonth()->toDateString(),
                $to ?? $now->toDateString(),
                null,
            ],
        };
    }
}
