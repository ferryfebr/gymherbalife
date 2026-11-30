@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">Pengaturan</h1>
            <p class="mt-1 text-sm text-ink-muted">Angka awal adalah contoh, silakan sesuaikan dengan kondisi usaha.</p>
        </div>

        <a href="{{ route('admin.tiers.index') }}"
            class="block rounded-xl border border-line bg-surface p-5 hover:border-brand-100">
            <p class="text-base font-semibold text-ink">Pengaturan tier</p>
            <p class="mt-1 text-sm text-ink-muted">Atur level, minimal belanja, dan diskon member.</p>
        </a>

        <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
            <h2 class="text-base font-semibold text-ink">Identitas dan Struk</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="store_name" class="block text-sm font-medium text-ink">Nama usaha</label>
                    <input id="store_name" name="store_name" type="text" required maxlength="100"
                        value="{{ old('store_name', $values['store_name']) }}"
                        class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                </div>

                <div class="sm:col-span-2">
                    <label for="store_address" class="block text-sm font-medium text-ink">Alamat</label>
                    <input id="store_address" name="store_address" type="text" maxlength="255"
                        value="{{ old('store_address', $values['store_address']) }}"
                        class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                </div>

                <div>
                    <label for="store_phone" class="block text-sm font-medium text-ink">Telepon</label>
                    <input id="store_phone" name="store_phone" type="text" maxlength="30"
                        value="{{ old('store_phone', $values['store_phone']) }}"
                        class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                </div>

                <div>
                    <label for="receipt_width" class="block text-sm font-medium text-ink">Lebar kertas struk</label>
                    <select id="receipt_width" name="receipt_width" required
                        class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                        <option value="32" @selected(old('receipt_width', $values['receipt_width']) === '32')>58 mm (32 karakter)</option>
                        <option value="48" @selected(old('receipt_width', $values['receipt_width']) === '48')>80 mm (48 karakter)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="receipt_footer" class="block text-sm font-medium text-ink">Footer struk</label>
                    <input id="receipt_footer" name="receipt_footer" type="text" maxlength="255"
                        value="{{ old('receipt_footer', $values['receipt_footer']) }}"
                        class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
            <h2 class="text-base font-semibold text-ink">Bonus Gym</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="gym_bonus_min_total" class="block text-sm font-medium text-ink">Minimal subtotal (Rp)</label>
                    <input id="gym_bonus_min_total" name="gym_bonus_min_total" type="number" min="0" max="1000000000" required
                        value="{{ old('gym_bonus_min_total', $values['gym_bonus_min_total']) }}"
                        class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                </div>

                <div>
                    <label for="gym_close_time" class="block text-sm font-medium text-ink">Jam tutup gym</label>
                    <input id="gym_close_time" name="gym_close_time" type="time" required
                        value="{{ old('gym_close_time', $values['gym_close_time']) }}"
                        class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                </div>

                <label class="flex items-start gap-2 text-sm text-ink sm:col-span-2">
                    <input type="hidden" name="gym_bonus_requires_product" value="0">
                    <input type="checkbox" name="gym_bonus_requires_product" value="1"
                        @checked(old('gym_bonus_requires_product', $values['gym_bonus_requires_product']) === '1')
                        class="mt-0.5 size-4 rounded border-line text-brand-600 focus:ring-brand-100">
                    <span>Pass gym hanya untuk transaksi yang mengandung produk</span>
                </label>
            </div>
        </section>

        <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
            <h2 class="text-base font-semibold text-ink">Spend, Stok, dan KTP</h2>

            <div class="mt-4 space-y-3">
                <label class="flex items-start gap-2 text-sm text-ink">
                    <input type="hidden" name="spend_includes_menu" value="0">
                    <input type="checkbox" name="spend_includes_menu" value="1"
                        @checked(old('spend_includes_menu', $values['spend_includes_menu']) === '1')
                        class="mt-0.5 size-4 rounded border-line text-brand-600 focus:ring-brand-100">
                    <span>Spend membership menghitung item menu</span>
                </label>

                <div>
                    <label for="low_stock_threshold" class="block text-sm font-medium text-ink">Batas stok menipis</label>
                    <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="1" max="1000" required
                        value="{{ old('low_stock_threshold', $values['low_stock_threshold']) }}"
                        class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <p class="mt-1 text-xs text-ink-faint">Produk dianggap menipis jika stok di bawah angka ini.</p>
                </div>

                <label class="flex items-start gap-2 text-sm text-ink">
                    <input type="hidden" name="ktp_required" value="0">
                    <input type="checkbox" name="ktp_required" value="1"
                        @checked(old('ktp_required', $values['ktp_required']) === '1')
                        class="mt-0.5 size-4 rounded border-line text-brand-600 focus:ring-brand-100">
                    <span>Wajibkan foto KTP saat customer menjadi member</span>
                </label>
            </div>
        </section>

        <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
            <button type="submit"
                class="rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-100">
                Simpan Pengaturan
            </button>
        </div>
    </form>
@endsection

