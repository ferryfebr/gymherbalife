@extends('layouts.app')

@section('header_heading', 'Shift kasir')

@section('title', 'Shift')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-ink">Shift</h1>
                <p class="mt-1 text-sm text-ink-muted">Buka shift sebelum memakai kasir. Tutup shift dengan menghitung kas tunai.</p>
            </div>
            @if (auth()->user()->isOwner())
                <a href="{{ route('admin.shifts.export', request()->query()) }}" class="btn-secondary">Ekspor CSV</a>
            @endif
        </div>

        @if ($activeShift)
            <section class="card p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-ink">Shift sedang terbuka</h2>
                            <x-badge tone="brand">Buka</x-badge>
                        </div>
                        <p class="mt-1 text-sm text-ink-muted">
                            Dibuka {{ $activeShift->opened_at?->format('d M Y H:i') }} oleh {{ $activeShift->user?->name }}.
                        </p>
                        <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-ink-muted">Kas awal</dt>
                                <dd class="font-semibold tabular-nums text-ink"><x-money :value="$activeShift->opening_cash" /></dd>
                            </div>
                            <div>
                                <dt class="text-ink-muted">Kas seharusnya</dt>
                                <dd class="font-semibold tabular-nums text-brand-700"><x-money :value="$expectedCash" /></dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <form method="POST" action="{{ route('shifts.close', $activeShift) }}" class="mt-5 grid gap-3 sm:grid-cols-2"
                    x-data="{ expected: {{ (int) $expectedCash }}, closing: {{ (int) old('closing_cash', 0) }} }">
                    @csrf
                    <div>
                        <label for="closing_cash" class="label">Kas akhir hasil hitung</label>
                        <input id="closing_cash" name="closing_cash" type="number" min="0" step="1" required
                            x-model.number="closing" value="{{ old('closing_cash') }}" class="input">
                        @error('closing_cash')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex items-end">
                        <p class="text-sm text-ink-muted">
                            Selisih:
                            <span class="font-semibold tabular-nums" x-text="formatMoney((Number(closing) || 0) - expected)"></span>
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="closing_note" class="label">Catatan (wajib jika ada selisih)</label>
                        <textarea id="closing_note" name="closing_note" rows="2" maxlength="1000" class="input">{{ old('closing_note') }}</textarea>
                        @error('closing_note')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary">Tutup shift</button>
                    </div>
                </form>
            </section>
        @else
            <section class="card p-5">
                <h2 class="text-base font-semibold text-ink">Buka shift</h2>
                <p class="mt-1 text-sm text-ink-muted">Masukkan jumlah uang tunai awal di kas.</p>

                <form method="POST" action="{{ route('shifts.open') }}" class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,240px)_auto] sm:items-end">
                    @csrf
                    <div>
                        <label for="opening_cash" class="label">Kas awal (Rp)</label>
                        <input id="opening_cash" name="opening_cash" type="number" min="0" step="1" required
                            value="{{ old('opening_cash', 0) }}" class="input">
                        @error('opening_cash')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-primary">Buka shift</button>
                </form>
            </section>
        @endif

        @if (auth()->user()->isOwner())
            <form method="GET" action="{{ route('shifts.index') }}" class="card grid gap-3 p-4 sm:grid-cols-[minmax(0,240px)_auto] sm:items-end">
                <div>
                    <label for="user_id" class="label">Kasir</label>
                    <select id="user_id" name="user_id" class="input">
                        <option value="">Semua kasir</option>
                        @foreach ($cashiers as $cashier)
                            <option value="{{ $cashier->id }}" @selected((string) request('user_id') === (string) $cashier->id)>{{ $cashier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-secondary">Terapkan</button>
                    <a href="{{ route('shifts.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        @endif

        <section class="card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold text-ink">Riwayat shift</h2>
            </div>
            <div class="table-wrap border-0 border-t-0">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Buka</th>
                            <th scope="col">Kasir</th>
                            <th scope="col" class="text-right">Kas awal</th>
                            <th scope="col" class="text-right">Kas seharusnya</th>
                            <th scope="col" class="text-right">Kas akhir</th>
                            <th scope="col" class="text-right">Selisih</th>
                            <th scope="col">Status</th>
                            <th scope="col">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($history as $shift)
                            <tr>
                                <td class="whitespace-nowrap text-ink-muted">{{ $shift->opened_at?->format('d M Y H:i') }}</td>
                                <td class="text-ink">{{ $shift->user?->name ?? '-' }}</td>
                                <td class="text-right tabular-nums text-ink"><x-money :value="$shift->opening_cash" /></td>
                                <td class="text-right tabular-nums text-ink">
                                    @if ($shift->expected_cash !== null)
                                        <x-money :value="$shift->expected_cash" />
                                    @else
                                        <span class="text-ink-faint">-</span>
                                    @endif
                                </td>
                                <td class="text-right tabular-nums text-ink">
                                    @if ($shift->closing_cash !== null)
                                        <x-money :value="$shift->closing_cash" />
                                    @else
                                        <span class="text-ink-faint">-</span>
                                    @endif
                                </td>
                                <td class="text-right font-medium tabular-nums {{ ($shift->difference ?? 0) < 0 ? 'text-danger' : (($shift->difference ?? 0) > 0 ? 'text-warn' : 'text-ink') }}">
                                    @if ($shift->difference !== null)
                                        <x-money :value="$shift->difference" />
                                    @else
                                        <span class="text-ink-faint">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($shift->isOpen())
                                        <x-badge tone="brand">Buka</x-badge>
                                    @else
                                        <x-badge>Tutup</x-badge>
                                    @endif
                                </td>
                                <td class="max-w-[220px] text-ink-muted">{{ $shift->closing_note ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-6 text-center text-sm text-ink-muted">Belum ada riwayat shift.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3">{{ $history->links() }}</div>
        </section>
    </div>
@endsection
