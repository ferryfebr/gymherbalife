@extends('layouts.app')

@section('header_heading', 'Laporan keuangan')

@section('title', 'Laporan Keuangan')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Laporan keuangan</h1>
            <p class="mt-1 text-sm text-ink-muted">Omset, laba bersih, uang masuk, dan catatan kas.</p>
        </div>

        <x-date-range-filter :action="route('admin.finance.index')" :from="$from" :to="$to" :preset="$preset" />

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card">
                <p class="text-sm text-ink-muted">Omset kotor</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink"><x-money :value="$metrics['omzet']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">Penjualan setelah diskon.</p>
            </div>
            <div class="stat-card">
                <p class="text-sm text-ink-muted">Laba bersih</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-brand-700"><x-money :value="$metrics['gross_profit']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">Omset dikurangi HPP <x-money :value="$metrics['hpp']" />.</p>
            </div>
            <div class="stat-card">
                <p class="text-sm text-ink-muted">Belum dibayar</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-warn"><x-money :value="$metrics['unpaid_total']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">{{ $metrics['unpaid_count'] }} transaksi.</p>
                <p class="mt-1 text-[13px] font-medium text-warn">Sudah tercatat di omset dan sudah dihitung dalam laba bersih.</p>
            </div>
            <div class="stat-card">
                <p class="text-sm text-ink-muted">Kas seharusnya</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink"><x-money :value="$metrics['expected_cash']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">Tunai diterima + kas masuk - kas keluar.</p>
            </div>
        </section>

        <section class="grid gap-3 md:grid-cols-3">
            <div class="stat-card">
                <p class="text-sm text-ink-muted">Tunai diterima</p>
                <p class="mt-1 text-xl font-semibold tabular-nums text-ink"><x-money :value="$metrics['cash_received']" /></p>
            </div>
            <div class="stat-card">
                <p class="text-sm text-ink-muted">QRIS diterima</p>
                <p class="mt-1 text-xl font-semibold tabular-nums text-ink"><x-money :value="$metrics['qris_received']" /></p>
            </div>
            <div class="stat-card">
                <p class="text-sm text-ink-muted">Transfer diterima</p>
                <p class="mt-1 text-xl font-semibold tabular-nums text-ink"><x-money :value="$metrics['transfer_received']" /></p>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
            <div class="stat-card">
                <h2 class="text-base font-semibold text-ink">Catat kas</h2>
                <p class="mt-1 text-sm text-ink-muted">Catat uang yang ditarik atau dimasukkan ke kas.</p>
                <p class="mt-2 text-[13px] text-ink-faint">{{ $displayCashLabel }}: <span class="font-semibold text-ink"><x-money :value="$displayCash" /></span></p>

                <form method="POST" action="{{ route('admin.finance.cash.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="type" class="label">Jenis</label>
                        <select id="type" name="type" class="input">
                            <option value="in" @selected(old('type') === 'in')>Kas masuk</option>
                            <option value="out" @selected(old('type') === 'out')>Kas keluar / tarik</option>
                        </select>
                        @error('type')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="amount" class="label">Nominal (Rp)</label>
                        <input id="amount" name="amount" type="text" inputmode="numeric" required data-money value="{{ old('amount') }}" class="input tabular-nums">
                        @error('amount')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="note" class="label">Keterangan (opsional)</label>
                        <input id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}" class="input">
                        @error('note')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-primary w-full">Simpan catatan kas</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="section-title">Riwayat kas</h2>
                </div>
                <div class="table-wrap">
                    <table class="table min-w-[680px]">
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Keterangan</th>
                                <th scope="col" class="text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($movements as $movement)
                                <tr>
                                    <td class="whitespace-nowrap text-ink-muted">{{ $movement->created_at?->format('d M Y H:i') }}</td>
                                    <td class="whitespace-nowrap">
                                        <x-badge :tone="$movement->type->isOutflow() ? 'danger' : 'brand'">{{ $movement->type->label() }}</x-badge>
                                    </td>
                                    <td class="text-ink">{{ $movement->note ?: '-' }}</td>
                                    <td class="whitespace-nowrap text-right font-medium tabular-nums {{ $movement->type->isOutflow() ? 'text-danger' : 'text-brand-700' }}">
                                        {{ $movement->type->isOutflow() ? '-' : '+' }} <x-money :value="$movement->amount" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-sm text-ink-muted">Belum ada catatan kas pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3">{{ $movements->links() }}</div>
            </div>
        </section>

        <section class="card p-5 text-sm text-ink-muted">
            <h2 class="text-base font-semibold text-ink">Cara membaca angka kas</h2>
            <ul class="mt-2 list-inside list-disc space-y-1">
                <li>Tunai diterima dihitung dari transaksi tunai yang sudah lunas.</li>
                <li>QRIS dan transfer hanya menghitung transaksi yang sudah lunas.</li>
                <li>Kas seharusnya = tunai diterima + kas masuk - kas keluar - pengembalian dana.</li>
                <li>Belum dibayar adalah total transaksi yang masih berstatus belum lunas. Transaksi belum dibayar sudah tercatat di omset dan sudah dihitung dalam laba bersih.</li>
            </ul>
        </section>
    </div>
@endsection

