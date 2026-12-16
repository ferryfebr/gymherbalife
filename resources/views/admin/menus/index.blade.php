@extends('layouts.app')

@section('title', 'Menu')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-ink">Menu</h1>
                <p class="mt-1 text-sm text-ink-muted">Menu minuman dengan varian, add-on, dan HPP.</p>
            </div>
            <a href="{{ route('admin.menus.create') }}" class="btn-primary">Tambah menu</a>
        </div>

        <form method="GET" action="{{ route('admin.menus.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="label">Cari menu</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-secondary">Cari</button>
                <a href="{{ route('admin.menus.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Menu</th>
                        <th scope="col">Varian</th>
                        <th scope="col">Add-on</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($menus as $menu)
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $menu->name }}</p>
                                @if ($menu->description)
                                    <p class="mt-0.5 line-clamp-2 text-[13px] text-ink-faint">{{ $menu->description }}</p>
                                @endif
                            </td>
                            <td class="text-ink">{{ $menu->active_variants_count }} aktif / {{ $menu->variants_count }} total</td>
                            <td class="text-ink">{{ $menu->addons_count }}</td>
                            <td>
                                @if ($menu->is_active)
                                    <x-badge tone="brand">Aktif</x-badge>
                                @else
                                    <x-badge>Nonaktif</x-badge>
                                @endif
                                @if ($menu->is_active && $menu->active_variants_count === 0)
                                    <x-badge tone="warn" class="ml-1">Tanpa varian aktif</x-badge>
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
                            <td colspan="5" class="py-6 text-center text-sm text-ink-muted">Belum ada menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $menus->links() }}
    </div>
@endsection
