@props([
    'action',
    'from' => null,
    'to' => null,
    'preset' => null,
])

@php
    $base = request()->except(['page', 'preset', 'date_from', 'date_to']);

    $presetLink = function (string $value) use ($action, $base) {
        return $action.'?'.http_build_query(array_merge($base, ['preset' => $value]));
    };
@endphp

<form method="GET" action="{{ $action }}" class="card space-y-4 p-4">
    <div class="flex flex-wrap gap-2">
        @foreach (['today' => 'Hari ini', 'yesterday' => 'Kemarin', 'week' => 'Minggu ini', 'month' => 'Bulan ini', 'last_month' => 'Bulan kemarin'] as $key => $label)
            <a href="{{ $presetLink($key) }}"
                class="min-h-10 rounded-lg border px-3 py-2 text-sm {{ $preset === $key ? 'border-brand-300 bg-brand-50 font-semibold text-brand-700' : 'border-line text-ink-muted hover:bg-brand-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="min-w-0">
            <label class="label">Dari tanggal</label>
            <input type="date" name="date_from" value="{{ $from }}" class="input">
        </div>
        <div class="min-w-0">
            <label class="label">Sampai tanggal</label>
            <input type="date" name="date_to" value="{{ $to }}" class="input">
        </div>

        {{ $slot }}

        <div class="flex flex-wrap items-end gap-2">
            <button type="submit" class="btn-secondary flex-1 sm:flex-none">Terapkan</button>
            <a href="{{ $action }}" class="btn-secondary flex-1 sm:flex-none">Reset</a>
        </div>
    </div>
</form>
