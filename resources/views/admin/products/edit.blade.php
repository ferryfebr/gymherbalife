@extends('layouts.app')

@section('title', 'Ubah Produk')

@section('content')
    @php $threshold = $lowStockThreshold; @endphp

    <div class="mx-auto w-full max-w-3xl space-y-5">
        <div class="card p-5 sm:p-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-ink">Ubah produk</h1>
                    <p class="mt-1 text-sm text-ink-muted">{{ $product->name }}</p>
                </div>
                <div class="text-sm text-ink-muted">
                    Stok saat ini
                    <span class="font-semibold tabular-nums {{ $product->isLowStock($threshold) ? 'text-warn' : 'text-ink' }}">{{ $product->stock }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.products.update', $product) }}" class="mt-5">
                @csrf
                @method('PUT')
                @include('admin.products._form')

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.products.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>

        <div class="card p-5 sm:p-6">
            <h2 class="text-base font-semibold text-ink">Ubah stok</h2>
            <p class="mt-1 text-sm text-ink-muted">Tambah atau kurangi stok. Stok tidak boleh di bawah nol.</p>

            <form method="POST" action="{{ route('admin.products.stock', $product) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="direction" class="label">Jenis</label>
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
                    <label for="note" class="label">Keterangan</label>
                    <input id="note" name="note" type="text" maxlength="255" required value="{{ old('note') }}" placeholder="Contoh: stok masuk dari supplier" class="input">
                    @error('qty')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                    @error('note')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="btn-primary">Simpan stok</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold text-ink">Riwayat stok</h2>
            </div>
            <div class="table-wrap border-0 border-t-0">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Jenis</th>
                            <th scope="col" class="text-right">Perubahan</th>
                            <th scope="col" class="text-right">Stok akhir</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($product->stockMovements as $movement)
                            <tr>
                                <td class="whitespace-nowrap text-ink-muted">{{ $movement->created_at?->format('d M Y H:i') }}</td>
                                <td class="whitespace-nowrap text-ink">{{ $movement->type->label() }}</td>
                                <td class="text-right font-medium tabular-nums {{ $movement->qty < 0 ? 'text-danger' : 'text-brand-700' }}">
                                    {{ $movement->qty > 0 ? '+' : '' }}{{ $movement->qty }}
                                </td>
                                <td class="text-right tabular-nums text-ink">{{ $movement->stock_after }}</td>
                                <td class="text-ink-muted">{{ $movement->note ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-sm text-ink-muted">Belum ada pergerakan stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

