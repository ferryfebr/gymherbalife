@extends('layouts.app')

@section('header_heading', 'Laporan produk terlaris')

@section('title', 'Produk Terlaris')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-ink">Produk terlaris</h1>
                <p class="mt-1 text-sm text-ink-muted">Berdasarkan transaksi selesai.</p>
            </div>
            <a href="{{ route('admin.export', array_merge(['type' => 'top-products'], request()->query())) }}" class="btn-secondary">Ekspor CSV</a>
        </div>

        <x-date-range-filter :action="route('admin.reports.top-products')" :from="$from" :to="$to" :preset="$preset" />

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Produk</th>
                        <th scope="col" class="text-right">Terjual</th>
                        <th scope="col" class="text-right">Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($rows as $row)
                        <tr>
                            <td class="text-ink">{{ $row->name_snapshot }}</td>
                            <td class="text-right tabular-nums text-ink">{{ $row->qty }}</td>
                            <td class="text-right tabular-nums text-ink"><x-money :value="$row->total" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-sm text-ink-muted">Belum ada penjualan produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
