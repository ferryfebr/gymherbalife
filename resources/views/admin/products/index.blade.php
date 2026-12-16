@extends('layouts.app')

@section('title', 'Produk')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-ink">Produk</h1>
                <p class="mt-1 text-sm text-ink-muted">
                    Kelola produk, HPP, harga jual, dan stok.
                    @if ($lowStockCount > 0)
                        <a href="{{ route('admin.products.index', ['low_stock' => 1]) }}" class="font-medium text-warn underline">
                            {{ $lowStockCount }} produk stok menipis
                        </a>
                    @endif
                </p>
            </div>
            <a href="{{ route('admin.products.create') }}" class="btn-primary">Tambah produk</a>
        </div>

        <form method="GET" action="{{ route('admin.products.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="label">Cari nama atau deskripsi</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input">
            </div>

            <label class="flex min-h-11 items-center gap-2 pb-2 text-sm text-ink">
                <input type="hidden" name="low_stock" value="0">
                <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock')) class="size-4 rounded border-line text-brand-600">
                Hanya stok menipis
            </label>

            <div class="flex gap-2">
                <button type="submit" class="btn-secondary">Cari</button>
                <a href="{{ route('admin.products.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Produk</th>
                        <th scope="col" class="text-right">HPP</th>
                        <th scope="col" class="text-right">Harga jual</th>
                        <th scope="col" class="text-right">Poin</th>
                        <th scope="col" class="text-right">Margin</th>
                        <th scope="col" class="text-right">Stok</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $product->name }}</p>
                                @if ($product->description)
                                    <p class="mt-0.5 line-clamp-2 text-[13px] text-ink-faint">{{ $product->description }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink"><x-money :value="$product->cost" /></td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink"><x-money :value="$product->price" /></td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink"><x-points :value="$product->points" /></td>
                            <td class="whitespace-nowrap text-right tabular-nums text-brand-700">
                                {{ rtrim(rtrim(number_format($product->profitMargin(), 1, ',', '.'), '0'), ',') }}%
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <span class="{{ $product->isLowStock($lowStockThreshold ?? 5) ? 'font-semibold text-warn' : 'text-ink' }}">{{ $product->stock }}</span>
                                @if ($product->isLowStock($lowStockThreshold ?? 5))
                                    <span class="ml-1 rounded-md bg-warn-50 px-2 py-0.5 text-xs font-medium text-warn">Stok menipis</span>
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
                            <td colspan="8" class="py-6 text-center text-sm text-ink-muted">Belum ada produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $products->links() }}
    </div>
@endsection
