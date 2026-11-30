@extends('layouts.app')

@section('title', 'Detail Member')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('admin.members.index') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">
                    Kembali ke daftar member
                </a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <div class="flex size-12 shrink-0 items-center justify-center rounded-md border border-line bg-canvas text-lg font-semibold text-ink-muted">
                        {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-semibold text-ink sm:text-2xl">{{ $customer->name }}</h1>
                            @if ($customer->memberTier)
                                <x-badge tone="brand">{{ $customer->memberTier->name }}</x-badge>
                            @else
                                <span class="text-sm text-ink-faint">Non-member</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-ink-muted">{{ $customer->phoneDisplay() }}</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="https://wa.me/{{ $customer->phone }}" target="_blank" rel="noopener noreferrer"
                    class="min-h-11 rounded-md border border-line px-4 py-2 text-sm font-medium text-ink hover:bg-canvas">
                    WhatsApp
                </a>
                <a href="{{ route('admin.members.edit', $customer) }}"
                    class="min-h-11 rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                    Ubah
                </a>
            </div>
        </div>

        <section class="rounded-xl border border-line border-l-4 border-l-brand-700 bg-surface p-5">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="text-sm text-ink-muted">Total belanja</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-ink">
                        <x-money :value="$customer->lifetime_spend" />
                    </p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Opening spend</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-ink">
                        <x-money :value="$customer->opening_spend" />
                    </p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Member sejak</p>
                    <p class="mt-1 text-lg font-semibold text-ink">
                        {{ $customer->member_since?->format('d M Y') ?? '-' }}
                    </p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Dibuat oleh</p>
                    <p class="mt-1 text-lg font-semibold text-ink">{{ $customer->creator?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-sm text-ink-muted">Belum dibayar</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums {{ $unpaidTotal > 0 ? 'text-warn' : 'text-ink' }}"><x-money :value="$unpaidTotal" /></p>
                </div>
            </div>

            @if ($customer->notes)
                <div class="mt-4 border-t border-line pt-4">
                    <p class="text-sm text-ink-muted">Catatan</p>
                    <p class="mt-1 max-w-[70ch] text-sm text-ink">{{ $customer->notes }}</p>
                </div>
            @endif
        </section>

        <section class="rounded-xl border border-line bg-surface p-5">
            <h2 class="text-base font-semibold text-ink">Foto KTP</h2>
            @if ($customer->ktp_photo_path)
                <div class="mt-3 overflow-hidden rounded-lg border border-line bg-brand-50">
                    <img src="{{ route('admin.members.ktp', $customer) }}" alt="Foto KTP {{ $customer->name }}"
                        class="mx-auto max-h-72 w-auto object-contain" loading="lazy">
                </div>
                <a href="{{ route('admin.members.ktp', $customer) }}" target="_blank" rel="noopener noreferrer"
                    class="btn-secondary mt-3">
                    Lihat KTP
                </a>
            @else
                <p class="mt-2 text-sm text-ink-faint">KTP belum ada.</p>
            @endif
        </section>

        <section class="rounded-xl border border-line bg-surface">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold text-ink">Riwayat tier</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="text-left text-[13px] font-medium text-ink-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Dari</th>
                            <th scope="col" class="px-4 py-3">Ke</th>
                            <th scope="col" class="px-4 py-3">Alasan</th>
                            <th scope="col" class="px-4 py-3">Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($customer->tierHistories as $history)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-muted">
                                    {{ $history->created_at?->format('d M Y, H:i') }}
                                </td>
                                <td class="px-4 py-3 text-ink-muted">{{ $history->fromTier?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $history->toTier?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $history->reason->label() }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $history->changedBy?->name ?? 'Sistem' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-ink-muted">
                                    Belum ada riwayat tier.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold text-ink">Riwayat transaksi</h2>
            </div>
            <div class="table-wrap border-0 border-t-0">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Invoice</th>
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col">Status bayar</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td class="whitespace-nowrap text-ink-muted">{{ $transaction->paid_at?->format('d M Y H:i') }}</td>
                                <td><a href="{{ route('transactions.show', $transaction) }}" class="font-mono text-[13px] font-medium text-brand-700">{{ $transaction->invoice_no }}</a></td>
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
                                <td colspan="5" class="py-6 text-center text-sm text-ink-muted">Belum ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-danger/20 bg-surface p-5">
            <h2 class="text-base font-semibold text-ink">Hapus customer</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Foto KTP ikut dihapus. Customer dengan transaksi tidak dapat dihapus.
            </p>
            <form method="POST" action="{{ route('admin.members.destroy', $customer) }}" class="mt-3"
                onsubmit="return confirm('Hapus customer ini? Tindakan tidak dapat dibatalkan.')">
                @csrf
                @method('DELETE')
                <button type="submit"
                    class="min-h-11 rounded-md border border-danger px-4 py-2 text-sm font-medium text-danger hover:bg-danger-50">
                    Hapus customer
                </button>
            </form>
        </section>
    </div>
@endsection


