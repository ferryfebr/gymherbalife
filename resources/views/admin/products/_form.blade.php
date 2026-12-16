@php
    $isEdit = $product->exists;
@endphp

<div class="grid gap-4 sm:grid-cols-2"
    x-data="{ cost: {{ (int) old('cost', $product->cost ?? 0) }}, price: {{ (int) old('price', $product->price ?? 0) }} }">
    <div class="sm:col-span-2">
        <label for="name" class="label">Nama produk</label>
        <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name', $product->name) }}" class="input">
        @error('name')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="label">Deskripsi (opsional)</label>
        <textarea id="description" name="description" rows="3" maxlength="2000" class="input">{{ old('description', $product->description) }}</textarea>
        @error('description')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="cost" class="label">Harga HPP / modal (Rp)</label>
        <input id="cost" name="cost" type="text" inputmode="numeric" required data-money x-money="cost"
            value="{{ old('cost', $product->cost ?? 0) }}" class="input tabular-nums">
        @error('cost')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="price" class="label">Harga jual (Rp)</label>
        <input id="price" name="price" type="text" inputmode="numeric" required data-money x-money="price"
            value="{{ old('price', $product->price ?? 0) }}" class="input tabular-nums">
        @error('price')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="points" class="label">Poin per item</label>
        <input id="points" name="points" type="number" min="0" step="0.01" required
            value="{{ old('points', $product->points ?? 0) }}" class="input tabular-nums" placeholder="Contoh: 20.00">
        <p class="mt-1 text-xs text-ink-faint">Poin yang didapat customer setiap item terjual.</p>
        @error('points')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2 rounded-lg border border-line bg-brand-50/60 px-4 py-3 text-sm text-ink-muted">
        Laba bersih:
        <span class="font-semibold tabular-nums text-brand-700" x-text="formatMoney(Math.max(0, (Number(price) || 0) - (Number(cost) || 0)))"></span>
         -  Margin:
        <span class="font-semibold tabular-nums text-brand-700"
            x-text="((Number(price) || 0) > 0 ? (((Number(price) || 0) - (Number(cost) || 0)) / (Number(price) || 1) * 100).toFixed(1).replace('.0', '') : '0') + '%'"></span>
    </div>

    @if (! $isEdit)
        <div>
            <label for="stock" class="label">Stok awal</label>
            <input id="stock" name="stock" type="number" required min="0" step="1" value="{{ old('stock', 0) }}" class="input tabular-nums">
            @error('stock')
                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <label class="flex items-start gap-2 text-sm text-ink {{ $isEdit ? 'sm:col-span-2' : '' }}">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $isEdit ? $product->is_active : true)) class="mt-0.5 size-4 rounded border-line text-brand-600">
        <span>Produk aktif dan bisa dijual</span>
    </label>
</div>
