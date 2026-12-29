@extends('layouts.app')

@section('header_heading', 'Ubah Produk')
@section('title', 'Ubah Produk')

@section('content')
    @php $threshold = $lowStockThreshold; @endphp

    <div class="mx-auto w-full max-w-3xl space-y-5">
        <div>
            <a href="{{ route('admin.products.index') }}" class="text-base font-semibold text-brand-700 hover:text-brand-800">
                &larr; Kembali ke daftar produk
            </a>
        </div>

        <div class="card p-5 sm:p-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-ink">Ubah Produk</h1>
                    <p class="mt-1 text-base text-ink-muted">{{ $product->name }}</p>
                </div>
                <div class="rounded-xl border border-line bg-canvas px-4 py-2.5 text-base text-ink-muted">
                    Stok saat ini
                    <span class="ml-1 text-xl font-bold tabular-nums {{ $product->isLowStock($threshold) ? 'text-warn' : 'text-ink' }}">{{ $product->stock }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.products.update', $product) }}" class="mt-5">
                @csrf
                @method('PUT')
                @include('admin.products._form')

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.products.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>

        <div class="card p-5 sm:p-6">
            <h2 class="text-lg font-semibold text-ink">Tambah atau Kurangi Stok</h2>
            <p class="mt-1 text-base text-ink-muted">Stok tidak boleh di bawah nol. Stok otomatis berkurang saat produk terjual.</p>

            <form method="POST" action="{{ route('admin.products.stock', $product) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="direction" class="label">Pilih</label>
                    <select id="direction" name="direction" class="input">
                        <option value="in" @selected(old('direction', 'in') === 'in')>Tambah stok</option>
                        <option value="out" @selected(old('direction') === 'out')>Kurangi stok</option>
                    </select>
                </div>
                <div>
                    <label for="qty" class="label">Jumlah</label>
                    <input id="qty" name="qty" type="number" min="1" step="1" required value="{{ old('qty') }}" class="input tabular-nums">
                </div>
                <div class="sm:col-span-2">
                    <label for="note" class="label">Catatan</label>
                    <input id="note" name="note" type="text" maxlength="255" required value="{{ old('note') }}" placeholder="Contoh: stok masuk dari supplier" class="input">
                    @error('qty')
                        <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                    @enderror
                    @error('note')
                        <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="btn-primary">Simpan Stok</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-lg font-semibold text-ink">Riwayat Stok</h2>
            </div>
            <div class="table-wrap">
                <table class="table min-w-[680px]">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Jenis</th>
                            <th scope="col" class="text-right">Perubahan</th>
                            <th scope="col" class="text-right">Stok akhir</th>
                            <th scope="col">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($product->stockMovements as $movement)
                            <tr>
                                <td class="whitespace-nowrap text-ink-muted">{{ $movement->created_at?->format('d M Y H:i') }}</td>
                                <td class="whitespace-nowrap text-ink">{{ $movement->type->label() }}</td>
                                <td class="text-right font-semibold tabular-nums {{ $movement->qty < 0 ? 'text-danger' : 'text-brand-700' }}">
                                    {{ $movement->qty > 0 ? '+' : '' }}{{ $movement->qty }}
                                </td>
                                <td class="text-right tabular-nums text-ink">{{ $movement->stock_after }}</td>
                                <td class="text-ink-muted">{{ $movement->note ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-base text-ink-muted">Belum ada pergerakan stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
