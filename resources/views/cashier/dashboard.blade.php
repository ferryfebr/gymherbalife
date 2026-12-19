@extends('layouts.app')

@section('header_heading', 'Beranda')

@section('title', 'Beranda')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">Pendapatan hari ini</h1>
                <p class="mt-1 text-base text-ink-muted">Ringkasan transaksi dan produk terjual hari ini.</p>
            </div>
            <div class="text-sm text-ink-faint sm:text-right">
                <p class="font-medium text-ink">{{ $today->translatedFormat('l, d F Y') }}</p>
                <p>Hanya data hari ini</p>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <a href="{{ route('pos.index') }}" class="btn-primary min-h-14 text-lg">Buka Kasir</a>
            <a href="{{ route('shifts.index') }}" class="btn-secondary min-h-14">Buka / Tutup Shift</a>
        </div>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card border-l-4 border-l-brand-700">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">Total pendapatan</p>
                    <x-icon name="wallet" class="size-5 text-brand-700" />
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-brand-700"><x-money :value="$paidTotal" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">{{ $paidCount }} transaksi lunas hari ini.</p>
            </div>

            <div class="stat-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">Tunai</p>
                    <x-icon name="wallet" class="size-5 text-ink-faint" />
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink"><x-money :value="$payments['cash']['total']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">{{ $payments['cash']['count'] }} transaksi.</p>
            </div>

            <div class="stat-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">QRIS</p>
                    <x-icon name="transactions" class="size-5 text-ink-faint" />
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink"><x-money :value="$payments['qris']['total']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">{{ $payments['qris']['count'] }} transaksi.</p>
            </div>

            <div class="stat-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">Transfer</p>
                    <x-icon name="chart" class="size-5 text-ink-faint" />
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink"><x-money :value="$payments['transfer']['total']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">{{ $payments['transfer']['count'] }} transaksi.</p>
            </div>
        </section>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
            <section class="card overflow-hidden">
                <div class="card-header flex items-center justify-between gap-2">
                    <div>
                        <h2 class="section-title">Produk terjual hari ini</h2>
                        <p class="mt-0.5 text-[13px] text-ink-faint">Daftar produk beserta jumlah terjualnya.</p>
                    </div>
                    <x-badge tone="brand">{{ $products->count() }} produk</x-badge>
                </div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Produk</th>
                                <th scope="col" class="text-right">Terjual</th>
                                <th scope="col" class="text-right">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($products as $product)
                                <tr>
                                    <td class="font-medium text-ink">{{ $product->name_snapshot }}</td>
                                    <td class="text-right tabular-nums text-ink">{{ $product->qty }}</td>
                                    <td class="text-right tabular-nums text-ink"><x-money :value="$product->total" /></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-sm text-ink-muted">Belum ada produk terjual hari ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card p-5">
                <h2 class="section-title">Ringkasan transaksi</h2>
                <div class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-muted">Transaksi selesai</span>
                        <span class="font-semibold tabular-nums text-ink">{{ $metrics['transaction_count'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-muted">Rata-rata transaksi lunas</span>
                        <span class="font-semibold tabular-nums text-ink"><x-money :value="$averagePaid" /></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-muted">Belum lunas</span>
                        <span class="font-semibold tabular-nums text-warn">{{ $metrics['unpaid_count'] }} transaksi</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-muted">Total belum lunas</span>
                        <span class="font-semibold tabular-nums text-warn"><x-money :value="$metrics['unpaid_total']" /></span>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-line pt-3">
                        <span class="text-ink-muted">Pass gym terbit</span>
                        <span class="font-semibold tabular-nums text-brand-700">{{ $metrics['pass_count'] }}</span>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
