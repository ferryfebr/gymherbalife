@extends('layouts.app')

@section('header_heading', 'Atur Diskon Member')
@section('title', 'Atur Diskon Member')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('admin.settings.edit') }}" class="text-base font-semibold text-brand-700 hover:text-brand-800">
                &larr; Kembali ke pengaturan
            </a>
            <h1 class="mt-2 text-2xl font-bold text-ink">Atur Diskon Member</h1>
            <p class="mt-1 text-base text-ink-muted">
                Atur besar diskon dan batas total belanja. Diskon berlaku otomatis mulai transaksi berikutnya.
            </p>
        </div>

        <div class="rounded-2xl border border-brand-200 bg-brand-50/70 px-4 py-3.5 text-base text-ink-muted">
            <strong class="text-ink">Cara kerja:</strong> ubah nama/besar diskon di sini hanya untuk mengganti nama diskon member.
            Harga produk setelah diskon <strong class="text-ink">tidak dihitung otomatis</strong> — isi harganya manual di
            <a href="{{ route('admin.products.prices') }}" class="font-semibold text-brand-700 underline">Produk → Daftar Harga</a>.
            Perubahan nama diskon tidak menghapus harga yang sudah diinput.
        </div>

        <section class="space-y-4">
            @forelse ($tiers as $tier)
                <div class="card p-5 sm:p-6" x-data="{ basis: '{{ $tier->qualification_basis->value }}' }">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-xl font-bold text-ink">{{ $tier->discountLabel() }}</h2>
                            @if ($tier->is_active)
                                <x-badge tone="brand">Aktif</x-badge>
                            @else
                                <x-badge>Nonaktif</x-badge>
                            @endif
                        </div>
                        <p class="text-base text-ink-muted">{{ $tier->members_count }} member memakai diskon ini</p>
                    </div>

                    <form method="POST" action="{{ route('admin.tiers.update', $tier) }}" class="mt-4">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label for="discount-{{ $tier->id }}" class="label">Nama Diskon (%)</label>
                                <input id="discount-{{ $tier->id }}" name="discount_percent" type="number" min="0" max="100" step="0.01" required
                                    value="{{ (float) $tier->discount_percent }}"
                                    class="input tabular-nums">
                                <p class="hint">Contoh: 35 → nama jadi Diskon 35%. Harga produk tetap.</p>
                            </div>

                            <div>
                                <label for="basis-{{ $tier->id }}" class="label">Syarat Naik Diskon</label>
                                <select id="basis-{{ $tier->id }}" name="qualification_basis" x-model="basis" required class="input">
                                    <option value="spend" @selected($tier->qualification_basis->value === 'spend')>Total belanja</option>
                                    <option value="points" @selected($tier->qualification_basis->value === 'points')>Kumpulkan poin</option>
                                </select>
                            </div>

                            <div x-show="basis === 'spend'">
                                <label for="min-spend-{{ $tier->id }}" class="label">Minimal Total Belanja (Rp)</label>
                                <input id="min-spend-{{ $tier->id }}" name="min_spend" type="text" inputmode="numeric"
                                    value="{{ (int) $tier->min_spend }}" data-money
                                    class="input tabular-nums" x-bind:disabled="basis !== 'spend'">
                            </div>

                            <div x-show="basis === 'points'">
                                <label for="min-points-{{ $tier->id }}" class="label">Minimal Poin</label>
                                <input id="min-points-{{ $tier->id }}" name="min_points" type="number" min="0" step="0.01"
                                    value="{{ (float) $tier->min_points }}"
                                    class="input tabular-nums" x-bind:disabled="basis !== 'points'">
                            </div>
                        </div>

                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <label class="flex min-h-12 items-center gap-2.5 text-base text-ink">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked($tier->is_active)
                                    class="size-5 rounded border-line text-brand-700">
                                Aktifkan diskon ini
                            </label>

                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="btn-primary">Simpan Perubahan</button>
                                <button type="submit" form="tier-delete-{{ $tier->id }}"
                                    @disabled($tier->members_count > 0)
                                    class="btn-danger disabled:cursor-not-allowed disabled:border-line disabled:text-ink-faint">
                                    Hapus
                                </button>
                            </div>
                        </div>

                        @if ($tier->members_count > 0)
                            <p class="mt-2 text-sm text-ink-faint">Diskon tidak bisa dihapus selama masih dipakai member. Nonaktifkan saja.</p>
                        @endif
                    </form>
                </div>
            @empty
                <p class="card p-5 text-base text-ink-muted">Belum ada aturan diskon.</p>
            @endforelse
        </section>

        @foreach ($tiers as $tier)
            <form id="tier-delete-{{ $tier->id }}" method="POST" action="{{ route('admin.tiers.destroy', $tier) }}"
                class="hidden" onsubmit="return confirm('Hapus aturan diskon ini?')">
                @csrf
                @method('DELETE')
            </form>
        @endforeach

        <section class="card p-5 sm:p-6" x-data="{ basis: '{{ old('qualification_basis', 'spend') }}' }">
            <h2 class="text-xl font-bold text-ink">Tambah Aturan Diskon</h2>
            <p class="mt-1 text-base text-ink-muted">Contoh: diskon 20% untuk member yang total belanjanya minimal Rp 1.000.000.</p>

            <form method="POST" action="{{ route('admin.tiers.store') }}" class="mt-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="new-discount" class="label">Nama Diskon (%)</label>
                        <input id="new-discount" name="discount_percent" type="number" min="0" max="100" step="0.01" required
                            value="{{ old('discount_percent') }}"
                            class="input tabular-nums" placeholder="Contoh: 20">
                        <p class="hint">Harga produk setelah diskon diisi manual di Daftar Harga.</p>
                    </div>

                    <div>
                        <label for="new-basis" class="label">Syarat Naik Diskon</label>
                        <select id="new-basis" name="qualification_basis" x-model="basis" required class="input">
                            <option value="spend" @selected(old('qualification_basis', 'spend') === 'spend')>Total belanja</option>
                            <option value="points" @selected(old('qualification_basis') === 'points')>Kumpulkan poin</option>
                        </select>
                    </div>

                    <div x-show="basis === 'spend'">
                        <label for="new-min-spend" class="label">Minimal Total Belanja (Rp)</label>
                        <input id="new-min-spend" name="min_spend" type="text" inputmode="numeric"
                            value="{{ old('min_spend') }}" data-money
                            class="input tabular-nums" x-bind:disabled="basis !== 'spend'">
                    </div>

                    <div x-show="basis === 'points'">
                        <label for="new-min-points" class="label">Minimal Poin</label>
                        <input id="new-min-points" name="min_points" type="number" min="0" step="0.01"
                            value="{{ old('min_points', 0) }}"
                            class="input tabular-nums" x-bind:disabled="basis !== 'points'">
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <label class="flex min-h-12 items-center gap-2.5 text-base text-ink">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                            class="size-5 rounded border-line text-brand-700">
                        Aktifkan diskon ini
                    </label>

                    <button type="submit" class="btn-primary">Tambah Aturan Diskon</button>
                </div>
            </form>
        </section>
    </div>
@endsection
