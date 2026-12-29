@php
    $isEdit = $product->exists;
    $rowData = [
        'cost' => (int) old('cost', $product->cost ?? 0),
        'price' => (int) old('price', $product->price ?? 0),
        'points' => (float) old('points', $product->points ?? 0),
    ];

    foreach ($tiers ?? [] as $tier) {
        $old = old("tier_prices.{$tier->id}");
        $current = $old ?? (($tierPrices[$tier->id] ?? null)?->price ?? 0);
        $rowData['t'.$tier->id] = (int) $current;
    }
@endphp

<div class="grid gap-4" x-data="{{ \Illuminate\Support\Js::from($rowData) }}">
    <div>
        <label for="name" class="label">Nama Produk</label>
        <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name', $product->name) }}" class="input" placeholder="Contoh: F1 SHAKE">
        @error('name')
            <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="label">Keterangan <span class="font-normal text-ink-faint">(boleh dikosongkan)</span></label>
        <textarea id="description" name="description" rows="2" maxlength="2000" class="input" placeholder="Contoh: VP 23,95. Shake nutrisi Formula 1.">{{ old('description', $product->description) }}</textarea>
        @error('description')
            <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="rounded-2xl border border-brand-200 bg-brand-50/50 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-brand-800">Harga Produk</h2>
                <p class="text-sm text-ink-muted">HPP diisi manual, lalu VP, harga retail, dan harga tiap diskon.</p>
            </div>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <div class="min-w-0">
                <label for="cost" class="label text-sm">HPP (Rp)</label>
                <input id="cost" name="cost" type="text" inputmode="numeric" required data-money x-money="cost"
                    value="{{ old('cost', $product->cost ?? 0) }}" class="input mt-0 w-full min-w-0 text-right font-semibold tabular-nums">
                @error('cost')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="min-w-0">
                <label for="points" class="label text-sm">VP</label>
                <input id="points" name="points" type="number" min="0" step="0.01" required x-model.number="points"
                    value="{{ old('points', $product->points ?? 0) }}" class="input mt-0 w-full min-w-0 text-right font-semibold tabular-nums">
                @error('points')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="min-w-0">
                <label for="price" class="label text-sm">Retail (Rp)</label>
                <input id="price" name="price" type="text" inputmode="numeric" required data-money x-money="price"
                    value="{{ old('price', $product->price ?? 0) }}" class="input mt-0 w-full min-w-0 text-right font-semibold tabular-nums">
                @error('price')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @if (($tiers ?? collect())->isNotEmpty())
            <div class="mt-4 grid grid-cols-1 gap-3 min-[420px]:grid-cols-2 sm:grid-cols-4">
                @foreach ($tiers as $tier)
                    <div class="min-w-0 rounded-xl border border-brand-200 bg-white p-3">
                        <label for="tier-price-{{ $tier->id }}" class="block text-xs font-bold uppercase tracking-wide text-brand-700">
                            Diskon {{ $tier->percentLabel() }}
                        </label>
                        <input id="tier-price-{{ $tier->id }}" type="text" inputmode="numeric" data-money x-money="t{{ $tier->id }}"
                            name="tier_prices[{{ $tier->id }}]"
                            value="{{ old("tier_prices.{$tier->id}", ($tierPrices[$tier->id] ?? null)?->price ?? 0) }}"
                            class="input mt-1.5 w-full min-w-0 border-brand-200 bg-brand-50/40 text-right font-bold tabular-nums">
                        <p class="mt-1.5 text-right text-xs font-bold tabular-nums text-brand-700"
                            x-text="'Hemat ' + formatMoney(Math.max(0, (Number(price) || 0) - (Number(t{{ $tier->id }}) || 0)))"></p>
                        @error("tier_prices.{$tier->id}")
                            <p class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
        @endif
        <p class="mt-3 text-sm text-ink-faint">Kosongkan atau isi 0 pada kolom diskon jika belum diatur. VP boleh diisi 0 jika tidak dipakai.</p>
    </div>

    <div class="rounded-xl border border-brand-200 bg-brand-50/70 px-4 py-3 text-base text-ink-muted">
        Laba bersih:
        <span class="font-bold tabular-nums text-brand-700" x-text="formatMoney(Math.max(0, (Number(price) || 0) - (Number(cost) || 0)))"></span>
        &bull; Margin:
        <span class="font-bold tabular-nums text-brand-700"
            x-text="((Number(price) || 0) > 0 ? (((Number(price) || 0) - (Number(cost) || 0)) / (Number(price) || 1) * 100).toFixed(1).replace('.0', '') : '0') + '%'"></span>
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

    <label class="flex items-start gap-2.5 text-base text-ink">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $isEdit ? $product->is_active : true)) class="mt-1 size-5 rounded border-line text-brand-600">
        <span>Produk aktif dan bisa dijual</span>
    </label>
</div>
