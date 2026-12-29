@extends('layouts.app')

@section('header_heading', 'Menu')
@section('title', 'Menu')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">Menu</h1>
                <p class="mt-1 text-base text-ink-muted">
                    Atur harga, modal (HPP), dan stok menu makanan & minuman.
                    @if ($lowStockCount > 0)
                        <a href="{{ route('admin.menus.index', ['low_stock' => 1]) }}" class="font-semibold text-warn underline">
                            {{ $lowStockCount }} menu stoknya menipis
                        </a>
                    @endif
                </p>
            </div>
            <a href="{{ route('admin.menus.create') }}" class="btn-primary">+ Tambah Menu</a>
        </div>

        <form method="GET" action="{{ route('admin.menus.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label for="q" class="label">Cari menu</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Ketik nama menu">
            </div>

            <label class="flex min-h-12 items-center gap-2 text-base text-ink">
                <input type="hidden" name="low_stock" value="0">
                <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock')) class="size-5 rounded border-line text-brand-600">
                Hanya stok menipis
            </label>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="btn-secondary flex-1 sm:flex-none">Cari</button>
                <a href="{{ route('admin.menus.index') }}" class="btn-secondary flex-1 sm:flex-none">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table min-w-[760px]">
                <thead>
                    <tr>
                        <th scope="col">Menu</th>
                        <th scope="col" class="text-right">Harga Jual</th>
                        <th scope="col" class="text-right">Modal (HPP)</th>
                        <th scope="col" class="text-right">Stok</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($menus as $menu)
                        <tr>
                            <td>
                                <p class="font-semibold text-ink">{{ $menu->name }}</p>
                                @if ($menu->description)
                                    <p class="mt-0.5 text-sm text-ink-muted">{{ $menu->description }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold tabular-nums text-ink"><x-money :value="$menu->price" /></td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink-muted"><x-money :value="$menu->cost" /></td>
                            <td class="whitespace-nowrap text-right">
                                <span class="font-semibold tabular-nums {{ $menu->isLowStock($lowStockThreshold) ? 'text-warn' : 'text-ink' }}">{{ $menu->stock }}</span>
                                @if ($menu->isLowStock($lowStockThreshold))
                                    <span class="ml-1 inline-flex rounded-lg bg-warn-50 px-2 py-1 text-[13px] font-semibold text-warn">Stok menipis</span>
                                @endif
                            </td>
                            <td>
                                @if ($menu->is_active)
                                    <x-badge tone="brand">Aktif</x-badge>
                                @else
                                    <x-badge>Nonaktif</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.menus.edit', $menu) }}" class="btn-secondary btn-sm">Ubah</a>
                                    <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}" onsubmit="return confirm('Hapus menu ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-base text-ink-muted">Belum ada menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $menus->links() }}
    </div>
@endsection
