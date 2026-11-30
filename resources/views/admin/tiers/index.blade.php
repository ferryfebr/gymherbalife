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
                        class="grid gap-3 px-5 py-4 transition-colors hover:bg-canvas sm:grid-cols-[80px_1fr_160px_110px_90px_auto] sm:items-end">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="level-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Level</label>
                            <input id="level-{{ $tier->id }}" name="level" type="number" min="1" max="999" required
                                value="{{ $tier->level }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <div>
                            <label for="name-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Nama</label>
                            <input id="name-{{ $tier->id }}" name="name" type="text" required maxlength="100"
                                value="{{ $tier->name }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <div>
                            <label for="min-spend-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Minimal belanja</label>
                            <input id="min-spend-{{ $tier->id }}" name="min_spend" type="number" min="0" step="1" required
                                value="{{ $tier->min_spend }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <div>
                            <label for="discount-{{ $tier->id }}" class="block text-[13px] font-medium text-ink-muted">Diskon (%)</label>
                            <input id="discount-{{ $tier->id }}" name="discount_percent" type="number" min="0" max="100" step="0.01" required
                                value="{{ (float) $tier->discount_percent }}"
                                class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                        </div>

                        <label class="flex min-h-11 items-center gap-2 text-sm text-ink">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($tier->is_active)
                                class="size-4 rounded border-line text-brand-700">
                            Aktif
                        </label>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit"
                                class="min-h-11 rounded-md border border-line px-3 py-2 text-sm font-medium text-ink hover:bg-canvas">
                                Simpan
                            </button>
                            <button type="submit" form="tier-delete-{{ $tier->id }}"
                                @disabled($tier->members_count > 0)
                                class="min-h-11 rounded-md px-3 py-2 text-sm font-medium text-danger hover:bg-danger-50 disabled:cursor-not-allowed disabled:text-ink-faint">
                                Hapus
                            </button>
                        </div>

                        <p class="text-[13px] text-ink-faint sm:col-span-6">
                            {{ $tier->members_count }} member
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
            <p class="mt-1 text-sm text-ink-muted">Minimal belanja harus naik seiring level.</p>

            <form method="POST" action="{{ route('admin.tiers.store') }}" class="mt-4 grid gap-3 sm:grid-cols-5 sm:items-end">
                @csrf

                <div>
                    <label for="new-level" class="block text-[13px] font-medium text-ink-muted">Level</label>
                    <input id="new-level" name="level" type="number" min="1" max="999" required
                        value="{{ old('level') }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label for="new-name" class="block text-[13px] font-medium text-ink-muted">Nama</label>
                    <input id="new-name" name="name" type="text" required maxlength="100"
                        value="{{ old('name') }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <div>
                    <label for="new-min-spend" class="block text-[13px] font-medium text-ink-muted">Minimal belanja</label>
                    <input id="new-min-spend" name="min_spend" type="number" min="0" step="1" required
                        value="{{ old('min_spend') }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <div>
                    <label for="new-discount" class="block text-[13px] font-medium text-ink-muted">Diskon (%)</label>
                    <input id="new-discount" name="discount_percent" type="number" min="0" max="100" step="0.01" required
                        value="{{ old('discount_percent') }}"
                        class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700 focus:outline-none">
                </div>

                <label class="flex min-h-11 items-center gap-2 text-sm text-ink sm:col-span-4">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                        class="size-4 rounded border-line text-brand-700">
                    Aktif
                </label>

                <div class="sm:col-span-5">
                    <button type="submit"
                        class="min-h-11 rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                        Tambah tier
                    </button>
                </div>
            </form>
        </section>

        <p class="text-[13px] text-ink-faint">
            Perubahan tier hanya berlaku ke transaksi berikutnya. Transaksi lama tidak berubah.
        </p>
    </div>
@endsection
