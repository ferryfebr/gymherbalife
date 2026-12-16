@extends('layouts.app')

@section('title', 'Pengaturan Tier')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('admin.settings.edit') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">
                Kembali ke pengaturan
            </a>
            <h1 class="mt-2 text-xl font-semibold text-ink sm:text-2xl">Pengaturan tier</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Angka awal adalah contoh. Ubah sesuai ketentuan yang berlaku.
            </p>
        </div>

        <section class="rounded-xl border border-line bg-surface">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold text-ink">Daftar tier</h2>
            </div>

            <div class="divide-y divide-line">
                @foreach ($tiers as $tier)
                    <form method="POST" action="{{ route('admin.tiers.update', $tier) }}"
                        class="grid gap-3 px-5 py-4 transition-colors hover:bg-canvas sm:grid-cols-2 sm:items-end xl:grid-cols-[70px_minmax(140px,1fr)_130px_140px_110px_90px_70px_auto]">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="level-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Level</label>
                            <input id="level-{{ $tier->id }}" name="level" type="number" min="1" max="999" required
                                value="{{ $tier->level }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <div>
                            <label for="name-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Nama</label>
                            <input id="name-{{ $tier->id }}" name="name" type="text" required maxlength="100"
                                value="{{ $tier->name }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <div>
                            <label for="basis-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Basis</label>
                            <select id="basis-{{ $tier->id }}" name="qualification_basis" required
                                class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                                @foreach ($bases as $basis)
                                    <option value="{{ $basis->value }}" @selected($tier->qualification_basis === $basis)>{{ $basis->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="min-spend-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Minimal belanja</label>
                            <input id="min-spend-{{ $tier->id }}" name="min_spend" type="text" inputmode="numeric" required data-money
                                value="{{ $tier->min_spend }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <div>
                            <label for="min-points-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Minimal poin</label>
                            <input id="min-points-{{ $tier->id }}" name="min_points" type="number" min="0" step="0.01" required
                                value="{{ $tier->min_points }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <div>
                            <label for="discount-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Diskon (%)</label>
                            <input id="discount-{{ $tier->id }}" name="discount_percent" type="number" min="0" max="100" step="0.01" required
                                value="{{ (float) $tier->discount_percent }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <label class="flex min-h-11 items-center gap-2 text-sm text-ink">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($tier->is_active)
                                class="size-4 rounded border-line text-brand-700">
                            Aktif
                        </label>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit" class="btn-secondary btn-sm">Simpan</button>
                            <button type="submit" form="tier-delete-{{ $tier->id }}"
                                @disabled($tier->members_count > 0)
                                class="btn-danger btn-sm disabled:cursor-not-allowed disabled:border-line disabled:text-ink-faint">
                                Hapus
                            </button>
                        </div>

                        <p class="text-[13px] text-ink-faint sm:col-span-2 xl:col-span-8">
                            {{ $tier->members_count }} member
                            -  Basis menentukan syarat naik tier: minimal belanja atau minimal poin.
                            @if ($tier->members_count > 0)
                                 -  Tier tidak dapat dihapus selama masih memiliki member
                            @endif
                        </p>
                    </form>
                @endforeach
            </div>
        </section>

        @foreach ($tiers as $tier)
            <form id="tier-delete-{{ $tier->id }}" method="POST" action="{{ route('admin.tiers.destroy', $tier) }}"
                class="hidden" onsubmit="return confirm('Hapus tier ini?')">
                @csrf
                @method('DELETE')
            </form>
        @endforeach

        <section class="rounded-xl border border-line bg-surface p-5">
            <h2 class="text-base font-semibold text-ink">Tambah tier</h2>
            <p class="mt-1 text-sm text-ink-muted">Pilih basis syarat naik tier. Ambang batas basis yang sama harus naik seiring level.</p>

            <form method="POST" action="{{ route('admin.tiers.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 sm:items-end">
                @csrf

                <div>
                    <label for="new-level" class="block text-[13px] font-medium text-ink-muted">Level</label>
                    <input id="new-level" name="level" type="number" min="1" max="999" required
                        value="{{ old('level') }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label for="new-name" class="block text-[13px] font-medium text-ink-muted">Nama</label>
                    <input id="new-name" name="name" type="text" required maxlength="100"
                        value="{{ old('name') }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <div>
                    <label for="new-basis" class="block text-[13px] font-medium text-ink-muted">Basis</label>
                    <select id="new-basis" name="qualification_basis" required
                        class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                        @foreach ($bases as $basis)
                            <option value="{{ $basis->value }}" @selected(old('qualification_basis', 'spend') === $basis->value)>{{ $basis->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="new-min-spend" class="block text-[13px] font-medium text-ink-muted">Minimal belanja</label>
                    <input id="new-min-spend" name="min_spend" type="text" inputmode="numeric" required data-money
                        value="{{ old('min_spend') }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <div>
                    <label for="new-min-points" class="block text-[13px] font-medium text-ink-muted">Minimal poin</label>
                    <input id="new-min-points" name="min_points" type="number" min="0" step="0.01" required
                        value="{{ old('min_points', 0) }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <div>
                    <label for="new-discount" class="block text-[13px] font-medium text-ink-muted">Diskon (%)</label>
                    <input id="new-discount" name="discount_percent" type="number" min="0" max="100" step="0.01" required
                        value="{{ old('discount_percent') }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <label class="flex min-h-11 items-center gap-2 text-sm text-ink sm:col-span-2 lg:col-span-4">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                        class="size-4 rounded border-line text-brand-700">
                    Aktif
                </label>

                <div class="sm:col-span-2 lg:col-span-4">
                    <button type="submit" class="btn-primary">Tambah tier</button>
                </div>
            </form>
        </section>

        <p class="text-[13px] text-ink-faint">
            Perubahan tier hanya berlaku ke transaksi berikutnya. Transaksi lama tidak berubah.
        </p>
    </div>
@endsection
