@extends('layouts.app')

@section('header_heading', 'Laporan penjualan harian')

@section('title', 'Laporan Penjualan Harian')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-ink">Penjualan harian</h1>
                <p class="mt-1 text-sm text-ink-muted">Rekap transaksi selesai per hari.</p>
            </div>
            <a href="{{ route('admin.export', array_merge(['type' => 'daily'], request()->query())) }}" class="btn-secondary">Ekspor CSV</a>
        </div>

        <x-date-range-filter :action="route('admin.reports.daily')" :from="$from" :to="$to" :preset="$preset" />

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col" class="text-right">Transaksi</th>
                        <th scope="col" class="text-right">Subtotal</th>
                        <th scope="col" class="text-right">Diskon</th>
                        <th scope="col" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($rows as $row)
                        <tr>
                            <td class="text-ink">{{ \Illuminate\Support\Carbon::parse($row->day)->format('d M Y') }}</td>
                            <td class="text-right tabular-nums text-ink">{{ $row->transaction_count }}</td>
                            <td class="text-right tabular-nums text-ink"><x-money :value="$row->subtotal" /></td>
                            <td class="text-right tabular-nums text-ink"><x-money :value="$row->discount_total" /></td>
                            <td class="text-right font-medium tabular-nums text-ink"><x-money :value="$row->grand_total" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-sm text-ink-muted">Belum ada penjualan pada rentang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
