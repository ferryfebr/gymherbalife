@php
    $isEdit = $product->exists;
@endphp

<div class="grid gap-4 sm:grid-cols-2"
    x-data="{ cost: {{ (int) old('cost', $product->cost ?? 0) }}, price: {{ (int) old('price', $product->price ?? 0) }} }">
    <div class="sm:col-span-2">
        <label for="name" class="label">Nama Produk</label>
        <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name', $product->name) }}" class="input" placeholder="Contoh: F1 SHAKE">
        @error('name')
            <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="label">Keterangan <span class="font-normal text-ink-faint">(boleh dikosongkan)</span></label>
        <textarea id="description" name="description" rows="2" maxlength="2000" class="input" placeholder="Contoh: VP 23,95. Shake nutrisi Formula 1.">{{ old('description', $product->description) }}</textarea>
        @error('description')
            <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="price" class="label">Harga Jual (Rp)</label>
        <input id="price" name="price" type="text" inputmode="numeric" required data-money x-money="price"
            value="{{ old('price', $product->price ?? 0) }}" class="input tabular-nums">
        @error('price')
            <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="cost" class="label">Modal / HPP (Rp)</label>
        <input id="cost" name="cost" type="text" inputmode="numeric" required data-money x-money="cost"
            value="{{ old('cost', $product->cost ?? 0) }}" class="input tabular-nums">
        @error('cost')
            <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2 rounded-xl border border-brand-200 bg-brand-50/70 px-4 py-3 text-base text-ink-muted">
        Laba bersih:
        <span class="font-bold tabular-nums text-brand-700" x-text="formatMoney(Math.max(0, (Number(price) || 0) - (Number(cost) || 0)))"></span>
        &bull; Margin:
        <span class="font-bold tabular-nums text-brand-700"
            x-text="((Number(price) || 0) > 0 ? (((Number(price) || 0) - (Number(cost) || 0)) / (Number(price) || 1) * 100).toFixed(1).replace('.0', '') : '0') + '%'"></span>
    </div>

    <div>
        <label for="points" class="label">Poin per Produk</label>
        <input id="points" name="points" type="number" min="0" step="0.01" required
            value="{{ old('points', $product->points ?? 0) }}" class="input tabular-nums" placeholder="Contoh: 23.95">
        <p class="hint">Isi 0 jika poin tidak dipakai.</p>
        @error('points')
            <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    @if (! $isEdit)
        <div>
            <label for="stock" class="label">Stok Awal</label>
            <input id="stock" name="stock" type="number" required min="0" step="1" value="{{ old('stock', 0) }}" class="input tabular-nums">
            <p class="hint">Stok otomatis berkurang setiap produk terjual.</p>
            @error('stock')
                <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <label class="flex items-start gap-2.5 text-base text-ink {{ $isEdit ? 'sm:col-span-2' : '' }}">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $isEdit ? $product->is_active : true)) class="mt-1 size-5 rounded border-line text-brand-600">
        <span>Produk aktif dan bisa dijual</span>
    </label>
</div>
