@extends('layouts.app')

@section('header_heading', 'Produk')
@section('title', 'Produk')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">Produk</h1>
                <p class="mt-1 text-base text-ink-muted">
                    Atur harga jual, modal (HPP), dan stok produk.
                    @if ($lowStockCount > 0)
                        <a href="{{ route('admin.products.index', ['low_stock' => 1]) }}" class="font-semibold text-warn underline">
                            {{ $lowStockCount }} produk stoknya menipis
                        </a>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.products.prices') }}" class="btn-secondary border-brand-300 bg-brand-50 font-bold text-brand-800 hover:bg-brand-100">
                    Daftar Harga
                </a>
                <a href="{{ route('admin.products.create') }}" class="btn-primary">+ Tambah Produk</a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.products.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label for="q" class="label">Cari produk</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Ketik nama produk">
            </div>

            <label class="flex min-h-12 items-center gap-2 text-base text-ink">
                <input type="hidden" name="low_stock" value="0">
                <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock')) class="size-5 rounded border-line text-brand-600">
                Hanya stok menipis
            </label>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="btn-secondary flex-1 sm:flex-none">Cari</button>
                <a href="{{ route('admin.products.index') }}" class="btn-secondary flex-1 sm:flex-none">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table min-w-[760px]">
                <thead>
                    <tr>
                        <th scope="col">Produk</th>
                        <th scope="col" class="text-right">Harga Jual</th>
                        <th scope="col" class="text-right">Modal (HPP)</th>
                        <th scope="col" class="text-right">Stok</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <p class="font-semibold text-ink">{{ $product->name }}</p>
                                @if ($product->description)
                                    <p class="mt-0.5 text-sm text-ink-muted">{{ $product->description }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold tabular-nums text-ink"><x-money :value="$product->price" /></td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink-muted"><x-money :value="$product->cost" /></td>
                            <td class="whitespace-nowrap text-right">
                                <span class="font-semibold tabular-nums {{ $product->isLowStock($lowStockThreshold ?? 5) ? 'text-warn' : 'text-ink' }}">{{ $product->stock }}</span>
                                @if ($product->isLowStock($lowStockThreshold ?? 5))
                                    <span class="ml-1 inline-flex rounded-lg bg-warn-50 px-2 py-1 text-[13px] font-semibold text-warn">Stok menipis</span>
                                @endif
                            </td>
                            <td>
                                @if ($product->is_active)
                                    <x-badge tone="brand">Aktif</x-badge>
                                @else
                                    <x-badge>Nonaktif</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn-secondary btn-sm">Ubah</a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-base text-ink-muted">Belum ada produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $products->links() }}
    </div>
@endsection
