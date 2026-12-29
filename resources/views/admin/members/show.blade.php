@extends('layouts.app')

@section('header_heading', 'Detail Member')
@section('title', 'Detail Member')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('admin.members.index') }}" class="text-base font-semibold text-brand-700 hover:text-brand-800">
                    &larr; Kembali ke daftar member
                </a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-xl border border-line bg-canvas text-xl font-semibold text-ink-muted">
                        {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold text-ink">{{ $customer->name }}</h1>
                            @if ($customer->memberTier)
                                <x-badge tone="brand">{{ $customer->memberTier->discountLabel() }}</x-badge>
                            @else
                                <x-badge>Tanpa diskon</x-badge>
                            @endif
                        </div>
                        <p class="mt-1 text-base text-ink-muted">{{ $customer->phoneDisplay() }}</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="https://wa.me/{{ $customer->phone }}" target="_blank" rel="noopener noreferrer" class="btn-secondary">
                    WhatsApp
                </a>
                <a href="{{ route('admin.members.edit', $customer) }}" class="btn-primary">
                    <x-icon name="member" class="size-4" />
                    Ubah Data
                </a>
            </div>
        </div>

        <section class="card border-l-4 border-l-brand-700 p-5">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="text-sm text-ink-muted">Total belanja</p>
                    <p class="mt-1 text-xl font-bold tabular-nums text-ink">
                        <x-money :value="$customer->lifetime_spend" />
                    </p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Belanja sebelum aplikasi</p>
                    <p class="mt-1 text-xl font-bold tabular-nums text-ink">
                        <x-money :value="$customer->opening_spend" />
                    </p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Poin {{ $customer->points_year ?? now()->year }}</p>
                    <p class="mt-1 text-xl font-bold tabular-nums text-ink">
                        <x-points :value="$customer->points" />
                    </p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Member sejak</p>
                    <p class="mt-1 text-xl font-bold text-ink">
                        {{ $customer->member_since?->format('d M Y') ?? '-' }}
                    </p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Dibuat oleh</p>
                    <p class="mt-1 text-lg font-semibold text-ink">{{ $customer->creator?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Belum dibayar</p>
                    <p class="mt-1 text-xl font-bold tabular-nums {{ $unpaidTotal > 0 ? 'text-warn' : 'text-ink' }}"><x-money :value="$unpaidTotal" /></p>
                    <p class="mt-1 text-[13px] text-ink-faint">Sudah masuk omset &amp; laba bersih.</p>
                </div>
            </div>

            @if ($customer->notes)
                <div class="mt-4 border-t border-line pt-4">
                    <p class="text-sm text-ink-muted">Catatan</p>
                    <p class="mt-1 max-w-[70ch] text-base text-ink">{{ $customer->notes }}</p>
                </div>
            @endif
        </section>

        <section class="card border-brand-200 p-5 sm:p-6"
            x-data="{ tierId: '{{ $customer->member_tier_id ?? '' }}' }">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="section-title">Atur Diskon Member</h2>
                    <p class="mt-1 text-base text-ink-muted">
                        Pilih diskon untuk {{ $customer->name }}. Diskon berlaku untuk produk dan menu, dipakai di transaksi berikutnya.
                    </p>
                </div>
                <span class="mt-2 inline-flex w-fit rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-base font-bold text-brand-700 sm:mt-0">
                    {{ $customer->memberTier?->discountLabel() ?? 'Tanpa diskon' }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.members.discount.update', $customer) }}" class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                @csrf
                @method('PUT')

                <div>
                    <label for="discount_tier_id" class="label">Diskon yang diberikan</label>
                    <select id="discount_tier_id" name="member_tier_id" x-model="tierId" class="input">
                        <option value="">Tanpa diskon (bukan member)</option>
                        @foreach ($tiers as $tier)
                            <option value="{{ $tier->id }}" @selected((string) $customer->member_tier_id === (string) $tier->id)>
                                {{ $tier->discountLabel() }} — min. belanja Rp {{ number_format($tier->min_spend, 0, ',', '.') }}@if ($tier->qualification_basis->value === 'points') atau {{ rtrim(rtrim(number_format((float) $tier->min_points, 2, ',', '.'), '0'), ',') }} poin @endif @if (! $tier->is_active) (nonaktif)@endif
                            </option>
                        @endforeach
                    </select>
                    @error('member_tier_id')
                        <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary">Simpan Diskon</button>
            </form>
        </section>

        @if ($customer->is_member || $customer->ktp_photo_path)
            <section class="card p-5">
                <div class="flex items-center gap-2">
                    <h2 class="section-title">Foto KTP</h2>
                    <x-badge tone="brand">Member</x-badge>
                </div>
                @if ($customer->ktp_photo_path)
                    <div class="mt-3 overflow-hidden rounded-xl border border-line bg-brand-50">
                        <img src="{{ route('admin.members.ktp', $customer) }}" alt="Foto KTP {{ $customer->name }}"
                            class="mx-auto max-h-72 w-auto object-contain" loading="lazy">
                    </div>
                    <a href="{{ route('admin.members.ktp', $customer) }}" target="_blank" rel="noopener noreferrer"
                        class="btn-secondary mt-3">
                        Lihat KTP
                    </a>
                @else
                    <p class="mt-2 text-base text-ink-muted">KTP belum diunggah untuk member ini.</p>
                    <a href="{{ route('admin.members.edit', $customer) }}" class="btn-secondary btn-sm mt-3">
                        Unggah KTP
                    </a>
                @endif
            </section>
        @endif

        <section class="card">
            <div class="card-header">
                <h2 class="section-title">Riwayat Diskon</h2>
            </div>

            <div class="table-wrap">
                <table class="table min-w-[680px]">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Dari Diskon</th>
                            <th scope="col">Ke Diskon</th>
                            <th scope="col">Alasan</th>
                            <th scope="col">Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($customer->tierHistories as $history)
                            <tr>
                                <td class="whitespace-nowrap text-ink-muted">
                                    {{ $history->created_at?->format('d M Y, H:i') }}
                                </td>
                                <td class="text-ink-muted">{{ $history->fromTier?->discountLabel() ?? '-' }}</td>
                                <td class="font-medium text-ink">{{ $history->toTier?->discountLabel() ?? '-' }}</td>
                                <td class="text-ink-muted">{{ $history->reason->label() }}</td>
                                <td class="text-ink-muted">{{ $history->changedBy?->name ?? 'Sistem' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-base text-ink-muted">
                                    Belum ada riwayat diskon.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="section-title">Riwayat Transaksi</h2>
            </div>
            <div class="table-wrap">
                <table class="table min-w-[620px]">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Nomor Nota</th>
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col">Status Bayar</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td class="whitespace-nowrap text-ink-muted">{{ $transaction->paid_at?->format('d M Y H:i') }}</td>
                                <td><a href="{{ route('transactions.show', $transaction) }}" class="font-mono text-sm font-medium text-brand-700">{{ $transaction->invoice_no }}</a></td>
                                <td class="text-right tabular-nums text-ink"><x-money :value="$transaction->grand_total" /></td>
                                <td>
                                    @if ($transaction->isUnpaid())
                                        <x-badge tone="warn">Belum lunas</x-badge>
                                    @else
                                        <x-badge tone="brand">Lunas</x-badge>
                                    @endif
                                </td>
                                <td>
                                    @if ($transaction->isVoid())
                                        <x-badge tone="danger">Batal</x-badge>
                                    @else
                                        <x-badge>Selesai</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-base text-ink-muted">Belum ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card border-danger/20 p-5">
            <h2 class="section-title">Hapus Pelanggan</h2>
            <p class="mt-1 text-base text-ink-muted">
                Foto KTP ikut dihapus. Pelanggan yang sudah punya transaksi tidak bisa dihapus.
            </p>
            <form method="POST" action="{{ route('admin.members.destroy', $customer) }}" class="mt-3"
                onsubmit="return confirm('Hapus pelanggan ini? Tindakan tidak dapat dibatalkan.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger">Hapus Pelanggan</button>
            </form>
        </section>
    </div>
@endsection
