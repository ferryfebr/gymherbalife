@extends('layouts.app')

@section('header_heading', 'Daftar Harga')
@section('title', 'Daftar Harga Produk')

@section('content')
    @php $tierCount = max(1, $tiers->count()); @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('admin.products.index') }}" class="text-base font-semibold text-brand-700 hover:text-brand-800">
                    &larr; Kembali ke daftar produk
                </a>
                <h1 class="mt-2 text-2xl font-bold text-ink">Daftar Harga</h1>
                <p class="mt-1 text-base text-ink-muted">
                    Isi HPP, VP, harga retail, dan harga diskon member. Harga diskon diisi manual sesuai daftar harga.
                </p>
            </div>
            <a href="{{ route('admin.tiers.index') }}" class="btn-secondary">
                Atur Nama Diskon
            </a>
        </div>

        <form method="POST" action="{{ route('admin.products.prices.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="overflow-hidden rounded-2xl border-2 border-brand-200 bg-surface shadow-card">
                <div class="flex flex-col gap-1 bg-brand-700 px-5 py-4 text-white sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-100">Daftar Harga</p>
                        <p class="text-2xl font-extrabold uppercase tracking-wide text-white">Inner Nutrition</p>
                    </div>
                    <p class="text-sm font-semibold uppercase tracking-wider text-brand-100">Herbalife Indonesia</p>
                </div>

                <div class="product-price-head border-b border-brand-200 bg-brand-100 px-4 py-3 text-xs font-extrabold uppercase tracking-wide text-brand-800"
                    style="--tier-count: {{ $tierCount }}">
                    <span>Nama Produk</span>
                    <span class="text-right">HPP (Rp)</span>
                    <span class="text-right">VP</span>
                    <span class="text-right">Retail (Rp)</span>
                    @foreach ($tiers as $tier)
                        <span class="text-right">{{ $tier->percentLabel() }}</span>
                    @endforeach
                </div>

                <div class="divide-y divide-brand-100">
                    @forelse ($products as $product)
                        @php
                            $existingPrices = $product->tierPrices->keyBy('member_tier_id');
                            $rowData = [
                                'cost' => (int) old("rows.{$product->id}.cost", $product->cost),
                                'price' => (int) old("rows.{$product->id}.price", $product->price),
                                'points' => (float) old("rows.{$product->id}.points", $product->points),
                            ];

                            foreach ($tiers as $tier) {
                                $old = old("rows.{$product->id}.tier_prices.{$tier->id}");
                                $current = $old ?? (($existingPrices[$tier->id] ?? null)?->price ?? 0);
                                $rowData['t'.$tier->id] = (int) $current;
                            }
                        @endphp
                        <div class="product-price-grid bg-white p-4" style="--tier-count: {{ $tierCount }}"
                            x-data="{{ \Illuminate\Support\Js::from($rowData) }}">
                            <div class="col-span-1 min-w-0 min-[480px]:col-span-2 sm:col-span-4 xl:col-span-1">
                                <input type="hidden" name="rows[{{ $product->id }}][id]" value="{{ $product->id }}">
                                <p class="font-bold leading-snug text-ink">{{ $product->name }}</p>
                                <p class="mt-0.5 text-xs text-ink-faint">Stok: {{ $product->stock }}</p>
                            </div>

                            <div class="min-w-0">
                                <label for="cost-{{ $product->id }}" class="mb-1 block text-xs font-bold uppercase tracking-wide text-brand-700 xl:hidden">HPP (Rp)</label>
                                <input id="cost-{{ $product->id }}" type="text" inputmode="numeric" required data-money x-money="cost"
                                    name="rows[{{ $product->id }}][cost]"
                                    class="input mt-0 w-full min-w-0 text-right font-semibold tabular-nums">
                            </div>

                            <div class="min-w-0">
                                <label for="points-{{ $product->id }}" class="mb-1 block text-xs font-bold uppercase tracking-wide text-brand-700 xl:hidden">VP</label>
                                <input id="points-{{ $product->id }}" type="number" min="0" step="0.01" required x-model.number="points"
                                    name="rows[{{ $product->id }}][points]"
                                    class="input mt-0 w-full min-w-0 text-right font-semibold tabular-nums">
                            </div>

                            <div class="min-w-0">
                                <label for="price-{{ $product->id }}" class="mb-1 block text-xs font-bold uppercase tracking-wide text-brand-700 xl:hidden">Retail (Rp)</label>
                                <input id="price-{{ $product->id }}" type="text" inputmode="numeric" required data-money x-money="price"
                                    name="rows[{{ $product->id }}][price]"
                                    class="input mt-0 w-full min-w-0 text-right font-semibold tabular-nums">
                            </div>

                            @foreach ($tiers as $tier)
                                <div class="min-w-0 rounded-xl border border-brand-100 bg-brand-50/60 p-2.5 xl:border-0 xl:bg-brand-50/40 xl:p-2">
                                    <label for="tier-{{ $product->id }}-{{ $tier->id }}" class="mb-1 block text-xs font-bold uppercase tracking-wide text-brand-700 xl:hidden">{{ $tier->percentLabel() }}</label>
                                    <input id="tier-{{ $product->id }}-{{ $tier->id }}" type="text" inputmode="numeric" required data-money x-money="t{{ $tier->id }}"
                                        name="rows[{{ $product->id }}][tier_prices][{{ $tier->id }}]"
                                        class="input mt-0 w-full min-w-0 border-brand-200 bg-white text-right font-bold tabular-nums"
                                        aria-label="Harga {{ $tier->percentLabel() }} {{ $product->name }}">
                                    <p class="mt-1 text-right text-[11px] font-bold tabular-nums text-brand-700"
                                        x-text="'Hemat ' + formatMoney(Math.max(0, (Number(price) || 0) - (Number(t{{ $tier->id }}) || 0)))"></p>
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <p class="px-4 py-8 text-center text-base text-ink-muted">Belum ada produk.</p>
                    @endforelse
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-ink-muted">
                    Harga di kolom 25%, 35%, 42%, 50% dipakai langsung saat member dengan diskon tersebut membeli produk.
                </p>
                <button type="submit" class="btn-primary min-h-14 px-8 text-lg">Simpan Daftar Harga</button>
            </div>
        </form>
    </div>
@endsection
