@extends('layouts.app')

@section('header_heading', 'Laporan Penjualan')

@section('title', 'Laporan Penjualan')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">Laporan Penjualan</h1>
                <p class="mt-1 text-base text-ink-muted">
                    Akumulasi omset, HPP (modal), dan laba dari transaksi selesai.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.reports.top-products', request()->query()) }}" class="btn-secondary btn-sm">Produk terlaris</a>
                <a href="{{ route('admin.reports.members', request()->query()) }}" class="btn-secondary btn-sm">Member</a>
                <a href="{{ route('admin.export', array_merge(['type' => 'daily'], request()->query())) }}" class="btn-secondary btn-sm">Ekspor CSV</a>
            </div>
        </div>

        <x-date-range-filter :action="route('admin.reports.daily')" :from="$from" :to="$to" :preset="$preset" />

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card border-l-4 border-l-brand-700">
                <p class="text-sm text-ink-muted">Total Omset</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-ink"><x-money :value="$summary['omzet']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">{{ number_format($summary['transaction_count'], 0, ',', '.') }} transaksi</p>
            </div>
            <div class="stat-card border-l-4 border-l-warn">
                <p class="text-sm text-ink-muted">Total HPP (Modal)</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-ink"><x-money :value="$summary['hpp']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">Harga pokok barang terjual</p>
            </div>
            <div class="stat-card border-l-4 border-l-brand-500">
                <p class="text-sm text-ink-muted">Total Laba</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-brand-700"><x-money :value="$summary['profit']" /></p>
                <p class="mt-1 text-[13px] text-ink-faint">Omset - HPP</p>
            </div>
            <div class="stat-card">
                <p class="text-sm text-ink-muted">Margin</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-ink">{{ number_format((float) $summary['margin'], 1, ',', '.') }}%</p>
                <p class="mt-1 text-[13px] text-ink-faint">Laba dibagi omset</p>
            </div>
        </section>

        @if ($summary['unpaid_count'] > 0)
            <div class="rounded-2xl border border-warn/20 bg-warn-50 px-4 py-3.5 text-base text-warn">
                <span class="font-semibold">{{ $summary['unpaid_count'] }} transaksi belum bayar</span>
                senilai <span class="font-semibold tabular-nums"><x-money :value="$summary['unpaid_total']" /></span>
                sudah tercatat di omset dan sudah dihitung dalam laba bersih.
            </div>
        @endif

        <div class="table-wrap hidden md:block">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Invoice</th>
                        <th scope="col" class="text-right">Subtotal</th>
                        <th scope="col" class="text-right">Modal</th>
                        <th scope="col" class="text-right">Laba</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>
                                <a href="{{ route('transactions.show', array_merge(['transaction' => $transaction], request()->only(['date_from', 'date_to', 'preset']), ['from' => 'laporan'])) }}"
                                    class="font-mono text-[13px] font-semibold text-brand-700 hover:text-brand-800">
                                    {{ $transaction->invoice_no }}
                                </a>
                                <p class="mt-0.5 text-sm text-ink-muted">
                                    {{ $transaction->paid_at?->format('d M Y H:i') }} &bull; {{ $transaction->customer_label ?? 'Umum' }}
                                </p>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if ($transaction->isUnpaid())
                                        <x-badge tone="warn">Belum bayar</x-badge>
                                    @else
                                        <x-badge tone="brand">Lunas</x-badge>
                                    @endif
                                    @if ($transaction->gymPass)
                                        <x-badge>Pass {{ $transaction->gymPass->durationLabel() }}</x-badge>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
                                <x-money :value="$transaction->grand_total" />
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink-muted">
                                <x-money :value="$transaction->costTotal()" />
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold tabular-nums text-brand-700">
                                <x-money :value="$transaction->profitTotal()" />
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('transactions.show', array_merge(['transaction' => $transaction], request()->only(['date_from', 'date_to', 'preset']), ['from' => 'laporan'])) }}"
                                    class="btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-sm text-ink-muted">Belum ada penjualan pada rentang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($transactions->isNotEmpty())
                    <tfoot class="border-t-2 border-line bg-brand-50/50 font-semibold text-ink">
                        <tr>
                            <td class="px-4 py-3 text-sm uppercase tracking-wide text-ink-muted">Total halaman ini</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">
                                <x-money :value="$transactions->getCollection()->sum('grand_total')" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">
                                <x-money :value="$transactions->getCollection()->sum(fn ($transaction) => $transaction->costTotal())" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-brand-700">
                                <x-money :value="$transactions->getCollection()->sum(fn ($transaction) => $transaction->profitTotal())" />
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            @forelse ($transactions as $transaction)
                <a href="{{ route('transactions.show', array_merge(['transaction' => $transaction], request()->only(['date_from', 'date_to', 'preset']), ['from' => 'laporan'])) }}"
                    class="card card-hover block p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-[13px] font-semibold text-brand-700">{{ $transaction->invoice_no }}</p>
                            <p class="mt-0.5 text-sm text-ink-muted">{{ $transaction->paid_at?->format('d M Y H:i') }}</p>
                            <p class="mt-0.5 truncate text-sm font-medium text-ink">{{ $transaction->customer_label ?? 'Umum' }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            @if ($transaction->isUnpaid())
                                <x-badge tone="warn">Belum bayar</x-badge>
                            @else
                                <x-badge tone="brand">Lunas</x-badge>
                            @endif
                            @if ($transaction->gymPass)
                                <x-badge>Pass {{ $transaction->gymPass->durationLabel() }}</x-badge>
                            @endif
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-3 gap-2 rounded-xl border border-line bg-canvas px-3 py-2.5 text-center">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-faint">Subtotal</p>
                            <p class="mt-0.5 text-sm font-bold tabular-nums text-ink"><x-money :value="$transaction->grand_total" /></p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-faint">Modal</p>
                            <p class="mt-0.5 text-sm font-bold tabular-nums text-ink-muted"><x-money :value="$transaction->costTotal()" /></p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-faint">Laba</p>
                            <p class="mt-0.5 text-sm font-bold tabular-nums text-brand-700"><x-money :value="$transaction->profitTotal()" /></p>
                        </div>
                    </div>
                </a>
            @empty
                <p class="card p-4 text-sm text-ink-muted">Belum ada penjualan pada rentang ini.</p>
            @endforelse
        </div>

        {{ $transactions->links() }}
    </div>
@endsection
