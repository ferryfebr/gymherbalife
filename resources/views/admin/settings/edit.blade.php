@extends('layouts.app')

@section('header_heading', 'Pengaturan Diskon')
@section('title', 'Pengaturan Diskon')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">Pengaturan Diskon</h1>
            <p class="mt-1 text-base text-ink-muted">Atur diskon member, Free Gym, total belanja, dan stok.</p>
        </div>

        <a href="{{ route('admin.tiers.index') }}"
            class="card card-hover block border-brand-200 p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-lg font-bold text-ink">Atur Besar Diskon Member</p>
                    <p class="mt-1 text-base text-ink-muted">Atur besar diskon (25%, 35%, 42%, 50%, dst) dan minimal total belanja.</p>
                </div>
                <x-icon name="arrow-right" class="size-6 text-brand-700" />
            </div>
        </a>

        <section class="card p-5">
            <h2 class="section-title">Free Gym</h2>
            <p class="mt-1 text-base text-ink-muted">
                Pembelian minimal pada satu transaksi mendapat Free Gym 1 hari pada tanggal transaksi.
                Pembelian produk tertentu mendapat Free Gym 1 bulan.
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="gym_bonus_min_total" class="label">Minimal Belanja Free Gym 1 Hari (Rp)</label>
                    <input id="gym_bonus_min_total" name="gym_bonus_min_total" type="text" inputmode="numeric" required data-money
                        value="{{ old('gym_bonus_min_total', $values['gym_bonus_min_total']) }}"
                        class="input tabular-nums">
                    <p class="hint">Berlaku untuk akumulasi belanja dalam 1 transaksi.</p>
                </div>

                <div class="min-w-0">
                    <label for="gym_close_time" class="label">Jam Tutup Gym</label>
                    <input id="gym_close_time" name="gym_close_time" type="time" required
                        value="{{ old('gym_close_time', $values['gym_close_time']) }}"
                        class="input">
                </div>

                <div class="sm:col-span-2">
                    <label for="gym_monthly_product_keywords" class="label">Produk Free Gym 1 Bulan</label>
                    <input id="gym_monthly_product_keywords" name="gym_monthly_product_keywords" type="text" maxlength="255"
                        value="{{ old('gym_monthly_product_keywords', $values['gym_monthly_product_keywords']) }}"
                        class="input" placeholder="Contoh: SHAKE, ALOE, TEA, PPP">
                    <p class="hint">Pisahkan kata kunci dengan koma. Produk yang namanya mengandung salah satu kata kunci mendapat Free Gym 1 bulan.</p>
                </div>

                <label class="flex items-start gap-2.5 text-base text-ink sm:col-span-2">
                    <input type="hidden" name="gym_bonus_requires_product" value="0">
                    <input type="checkbox" name="gym_bonus_requires_product" value="1"
                        @checked(old('gym_bonus_requires_product', $values['gym_bonus_requires_product']) === '1')
                        class="mt-1 size-5 rounded border-line text-brand-600 focus:ring-brand-100">
                    <span>Free Gym 1 hari hanya untuk transaksi yang berisi produk</span>
                </label>
            </div>
        </section>

        <section class="card p-5">
            <h2 class="section-title">Total Belanja, Stok, dan KTP</h2>

            <div class="mt-4 space-y-4">
                <label class="flex items-start gap-2.5 text-base text-ink">
                    <input type="hidden" name="spend_includes_menu" value="0">
                    <input type="checkbox" name="spend_includes_menu" value="1"
                        @checked(old('spend_includes_menu', $values['spend_includes_menu']) === '1')
                        class="mt-1 size-5 rounded border-line text-brand-600 focus:ring-brand-100">
                    <span>Total belanja member juga menghitung pembelian menu</span>
                </label>

                <div>
                    <label for="low_stock_threshold" class="label">Batas Stok Menipis</label>
                    <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="1" max="1000" required
                        value="{{ old('low_stock_threshold', $values['low_stock_threshold']) }}"
                        class="input">
                    <p class="hint">Produk atau menu dianggap menipis jika stok di bawah angka ini.</p>
                </div>

                <label class="flex items-start gap-2.5 text-base text-ink">
                    <input type="hidden" name="ktp_required" value="0">
                    <input type="checkbox" name="ktp_required" value="1"
                        @checked(old('ktp_required', $values['ktp_required']) === '1')
                        class="mt-1 size-5 rounded border-line text-brand-600 focus:ring-brand-100">
                    <span>Wajibkan foto KTP saat pelanggan diberi diskon member</span>
                </label>
            </div>
        </section>

        <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
            <button type="submit" class="btn-primary">Simpan Pengaturan Diskon</button>
        </div>
    </form>
@endsection
