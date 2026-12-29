@extends('layouts.app')

@section('header_heading', 'Beranda')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">Beranda</h1>
                <p class="mt-1 text-base text-ink-muted">Ringkasan penjualan dan kondisi usaha.</p>
            </div>
            <p class="text-sm text-ink-faint">{{ $from }} sampai {{ $to }}</p>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <a href="{{ route('pos.index') }}" class="btn-primary min-h-14 text-lg">Buka Kasir</a>
            <a href="{{ route('admin.members.create') }}" class="btn-secondary min-h-14">Tambah Member</a>
            <a href="{{ route('admin.tiers.index') }}" class="btn-secondary min-h-14">Atur Diskon</a>
            <a href="{{ route('shifts.index') }}" class="btn-secondary min-h-14">Shift</a>
        </div>

        <x-date-range-filter :action="route('admin.dashboard')" :from="$from" :to="$to" :preset="$preset" />

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card border-l-4 border-l-brand-700">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">Omset</p>
                    <x-icon name="chart" class="size-5 text-brand-700" />
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-brand-700"><x-money :value="$metrics['omzet']" /></p>
            </div>

            <div class="stat-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">Jumlah transaksi</p>
                    <x-icon name="transactions" class="size-5 text-ink-faint" />
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ number_format($metrics['transaction_count'], 0, ',', '.') }}</p>
            </div>

            <div class="stat-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">Member baru</p>
                    <x-icon name="member" class="size-5 text-ink-faint" />
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ number_format($metrics['new_member_count'], 0, ',', '.') }}</p>
            </div>

            <div class="stat-card border-l-4 border-l-warn">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">Belum lunas</p>
                    <x-icon name="wallet" class="size-5 text-warn" />
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-warn">{{ number_format($metrics['unpaid_count'], 0, ',', '.') }} transaksi</p>
                <p class="mt-1 text-sm tabular-nums text-ink-muted">Total <x-money :value="$metrics['unpaid_total']" /></p>
                <p class="mt-1 text-[13px] font-medium text-warn">Sudah masuk omset &amp; laba bersih.</p>
            </div>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="card">
                <div class="card-header">
                    <h2 class="section-title">Produk terlaris</h2>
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
                            @forelse ($metrics['top_products'] as $product)
                                <tr>
                                    <td class="text-ink">{{ $product->name_snapshot }}</td>
                                    <td class="text-right tabular-nums text-ink">{{ $product->qty }}</td>
                                    <td class="text-right tabular-nums text-ink"><x-money :value="$product->total" /></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-sm text-ink-muted">Belum ada penjualan produk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="section-title">Stok menipis</h2>
                        <p class="mt-0.5 text-[13px] text-ink-faint">Stok di bawah {{ $lowStockThreshold ?? 5 }}.</p>
                    </div>
                </div>
                <div class="divide-y divide-line">
                    @forelse ($metrics['low_stock'] as $item)
                        <div class="flex items-center justify-between gap-3 px-5 py-3 text-base">
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">{{ $item->name }}</p>
                                <p class="text-sm text-ink-faint">{{ $item->type }}</p>
                            </div>
                            <p class="shrink-0 font-semibold tabular-nums text-warn">Sisa {{ $item->stock }}</p>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-center text-base text-ink-muted">Semua stok aman.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
