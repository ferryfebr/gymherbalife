@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengaturan</h1>
            <p class="mt-1 text-sm text-slate-600">Angka awal adalah contoh, silakan sesuaikan dengan kondisi usaha.</p>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Identitas dan Struk</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="store_name" class="block text-sm font-medium text-slate-700">Nama usaha</label>
                    <input id="store_name" name="store_name" type="text" required maxlength="100"
                        value="{{ old('store_name', $values['store_name']) }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>

                <div class="sm:col-span-2">
                    <label for="store_address" class="block text-sm font-medium text-slate-700">Alamat</label>
                    <input id="store_address" name="store_address" type="text" maxlength="255"
                        value="{{ old('store_address', $values['store_address']) }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>

                <div>
                    <label for="store_phone" class="block text-sm font-medium text-slate-700">Telepon</label>
                    <input id="store_phone" name="store_phone" type="text" maxlength="30"
                        value="{{ old('store_phone', $values['store_phone']) }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>

                <div>
                    <label for="receipt_width" class="block text-sm font-medium text-slate-700">Lebar kertas struk</label>
                    <select id="receipt_width" name="receipt_width" required
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                        <option value="32" @selected(old('receipt_width', $values['receipt_width']) === '32')>58 mm (32 karakter)</option>
                        <option value="48" @selected(old('receipt_width', $values['receipt_width']) === '48')>80 mm (48 karakter)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="receipt_footer" class="block text-sm font-medium text-slate-700">Footer struk</label>
                    <input id="receipt_footer" name="receipt_footer" type="text" maxlength="255"
                        value="{{ old('receipt_footer', $values['receipt_footer']) }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Bonus Gym</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="gym_bonus_min_total" class="block text-sm font-medium text-slate-700">Minimal subtotal (Rp)</label>
                    <input id="gym_bonus_min_total" name="gym_bonus_min_total" type="number" min="0" max="1000000000" required
                        value="{{ old('gym_bonus_min_total', $values['gym_bonus_min_total']) }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>

                <div>
                    <label for="gym_close_time" class="block text-sm font-medium text-slate-700">Jam tutup gym</label>
                    <input id="gym_close_time" name="gym_close_time" type="time" required
                        value="{{ old('gym_close_time', $values['gym_close_time']) }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>

                <label class="flex items-start gap-2 text-sm text-slate-700 sm:col-span-2">
                    <input type="hidden" name="gym_bonus_requires_product" value="0">
                    <input type="checkbox" name="gym_bonus_requires_product" value="1"
                        @checked(old('gym_bonus_requires_product', $values['gym_bonus_requires_product']) === '1')
                        class="mt-0.5 size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Pass gym hanya untuk transaksi yang mengandung produk</span>
                </label>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Spend, Stok, dan KTP</h2>

            <div class="mt-4 space-y-3">
                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="hidden" name="spend_includes_menu" value="0">
                    <input type="checkbox" name="spend_includes_menu" value="1"
                        @checked(old('spend_includes_menu', $values['spend_includes_menu']) === '1')
                        class="mt-0.5 size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Spend membership menghitung item menu</span>
                </label>

                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="hidden" name="allow_negative_stock" value="0">
                    <input type="checkbox" name="allow_negative_stock" value="1"
                        @checked(old('allow_negative_stock', $values['allow_negative_stock']) === '1')
                        class="mt-0.5 size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Izinkan stok produk menjadi negatif saat penjualan</span>
                </label>

                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="hidden" name="ktp_required" value="0">
                    <input type="checkbox" name="ktp_required" value="1"
                        @checked(old('ktp_required', $values['ktp_required']) === '1')
                        class="mt-0.5 size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Wajibkan foto KTP saat customer menjadi member</span>
                </label>
            </div>
        </section>

        <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
            <button type="submit"
                class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300">
                Simpan Pengaturan
            </button>
        </div>
    </form>
@endsection
