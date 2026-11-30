@extends('layouts.app')

@section('header_heading', 'Detail transaksi')

@section('title', 'Detail Transaksi')

@section('content')
    <div
        x-data="{
            open: false,
            loading: false,
            receipt: '',
            rawbt: '',
            error: '',
            async showReceipt() {
                this.open = true;
                if (this.receipt !== '') return;
                this.loading = true;
                this.error = '';
                try {
                    const response = await fetch('{{ route('transactions.receipt', $transaction) }}', {
                        headers: { Accept: 'application/json' },
                    });
                    const data = await response.json();
                    this.receipt = data.receipt;
                    this.rawbt = data.rawbt_url;
                } catch {
                    this.error = 'Struk gagal dimuat.';
                } finally {
                    this.loading = false;
                }
            },
        }"
        x-on:keydown.escape.window="open = false"
        class="space-y-5"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-brand-700">Kembali ke transaksi</a>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <h1 class="font-mono text-lg font-semibold text-ink sm:text-xl">{{ $transaction->invoice_no }}</h1>
                    @if ($transaction->isVoid())
                        <x-badge tone="danger">Batal</x-badge>
                    @elseif ($transaction->isUnpaid())
                        <x-badge tone="warn">Belum lunas</x-badge>
                    @else
                        <x-badge tone="brand">Lunas</x-badge>
                    @endif
                </div>
                <p class="mt-1 text-sm text-ink-muted">
                    {{ $transaction->paid_at?->format('d M Y H:i') }}  -  Kasir {{ $transaction->cashier?->name ?? '-' }}
                </p>
            </div>

            <button type="button" x-on:click="showReceipt" class="btn-secondary">Cetak struk</button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <section class="card p-5">
                <p class="text-sm text-ink-muted">Customer</p>
                <p class="mt-1 font-medium text-ink">{{ $transaction->customer_label ?? 'Umum' }}</p>
                @if ($transaction->customer)
                    <p class="text-sm text-ink-muted">{{ $transaction->customer->phoneDisplay() }}</p>
                @endif
                @if ($transaction->memberTier)
                    <x-badge tone="brand" class="mt-2">{{ $transaction->memberTier->name }}</x-badge>
                @else
                    <p class="mt-1 text-[13px] text-ink-faint">Non-member</p>
                @endif
            </section>

            <section class="card p-5">
                <p class="text-sm text-ink-muted">Pembayaran</p>
                <p class="mt-1 font-medium text-ink">{{ $transaction->payment_method?->label() ?? 'Belum dipilih' }}</p>
                <p class="mt-1 text-sm text-ink-muted">Status: {{ $transaction->payment_status->label() }}</p>
                @if ($transaction->amount_paid !== null)
                    <p class="mt-1 text-sm text-ink-muted">Dibayar <span class="tabular-nums text-ink"><x-money :value="$transaction->amount_paid" /></span></p>
                @endif
                @if ($transaction->change_amount > 0)
                    <p class="mt-1 text-sm text-ink-muted">Kembalian <span class="tabular-nums text-ink"><x-money :value="$transaction->change_amount" /></span></p>
                @endif
            </section>

            <section class="card p-5">
                <p class="text-sm text-ink-muted">Pass gym</p>
                @if ($transaction->gymPass === null)
                    <p class="mt-1 text-sm text-ink-faint">Tidak ada pass.</p>
                @elseif ($transaction->gymPass->status === \App\Enums\GymPassStatus::Void)
                    <x-badge tone="danger" class="mt-1">Pass batal</x-badge>
                @else
                    <p class="mt-1 font-medium text-ink">Pass aktif</p>
                    <p class="text-sm text-ink-muted">{{ $transaction->gymPass->valid_date->format('d M Y') }} s/d {{ $transaction->gymPass->expires_at->format('H:i') }}</p>
                @endif
            </section>
        </div>

        <section class="card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold text-ink">Item</h2>
            </div>
            <div class="divide-y divide-line">
                @foreach ($transaction->items as $item)
                    <div class="flex items-start justify-between gap-3 px-5 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ $item->name_snapshot }}</p>
                            @if ($item->variant_snapshot)
                                <p class="text-[13px] text-ink-faint">{{ $item->variant_snapshot }}</p>
                            @endif
                            @foreach ($item->addons as $addon)
                                <p class="text-[13px] text-ink-faint">+ {{ $addon->name_snapshot }}</p>
                            @endforeach
                            <p class="mt-1 text-[13px] text-ink-muted">{{ $item->qty }} x <x-money :value="$item->unit_price + $item->addons->sum('price')" /></p>
                            @if ($item->discount_amount > 0)
                                <p class="text-[13px] text-brand-700">
                                    Diskon {{ rtrim(rtrim(number_format((float) $item->discount_percent, 2, ',', '.'), '0'), ',') }}%:
                                    - <x-money :value="$item->discount_amount" />
                                </p>
                            @endif
                        </div>
                        <p class="shrink-0 font-medium tabular-nums text-ink"><x-money :value="$item->line_total" /></p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="ml-auto w-full max-w-sm card p-5">
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-ink-muted">Subtotal</span>
                    <span class="tabular-nums text-ink"><x-money :value="$transaction->subtotal" /></span>
                </div>
                @if ($transaction->discount_total > 0)
                    <div class="flex justify-between">
                        <span class="text-ink-muted">Diskon</span>
                        <span class="tabular-nums text-brand-700">- <x-money :value="$transaction->discount_total" /></span>
                    </div>
                @endif
                <div class="flex items-baseline justify-between border-t border-line pt-2">
                    <span class="font-medium text-ink">Total</span>
                    <span class="text-2xl font-semibold tabular-nums text-ink"><x-money :value="$transaction->grand_total" /></span>
                </div>
                @if ($transaction->isUnpaid())
                    <div class="flex justify-between border-t border-line pt-2 text-warn">
                        <span class="font-medium">Sisa pembayaran</span>
                        <span class="font-semibold tabular-nums"><x-money :value="$transaction->grand_total" /></span>
                    </div>
                @endif
            </div>
        </section>

        @if ($transaction->isUnpaid() && ! $transaction->isVoid())
            <section class="card p-5">
                <h2 class="text-base font-semibold text-ink">Pelunasan</h2>
                <p class="mt-1 text-sm text-ink-muted">Pilih metode pembayaran saat pelunasan.</p>

                <form method="POST" action="{{ route('transactions.settle', $transaction) }}" class="mt-4"
                    x-data="{ method: 'cash', total: {{ (int) $transaction->grand_total }}, paid: {{ (int) $transaction->grand_total }} }">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="settle_method" class="label">Metode</label>
                            <select id="settle_method" name="payment_method" x-model="method" class="input">
                                <option value="cash">Tunai</option>
                                <option value="qris">QRIS</option>
                                <option value="transfer">Transfer</option>
                            </select>
                            @error('payment_method')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div x-show="method === 'cash'">
                            <label for="settle_amount" class="label">Nominal tunai</label>
                            <input id="settle_amount" name="amount_paid" type="number" min="0" step="1" x-model.number="paid" class="input tabular-nums">
                            @error('amount_paid')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex items-end" x-show="method === 'cash'">
                            <p class="text-sm text-ink-muted">
                                Kembalian:
                                <span class="font-semibold tabular-nums text-ink" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, (Number(paid) || 0) - total))"></span>
                            </p>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary mt-4">Tandai lunas</button>
                </form>
            </section>
        @endif

        @if ($transaction->isVoid())
            <section class="card p-5">
                <h2 class="text-base font-semibold text-ink">Transaksi dibatalkan</h2>
                <p class="mt-1 text-sm text-ink-muted">Alasan: {{ $transaction->void_reason }}</p>
                <p class="text-[13px] text-ink-faint">Oleh {{ $transaction->voidedBy?->name ?? '-' }} pada {{ $transaction->voided_at?->format('d M Y H:i') ?? '-' }}</p>
            </section>
        @elseif (auth()->user()->isOwner())
            <section class="card p-5">
                <h2 class="text-base font-semibold text-ink">Batalkan transaksi</h2>
                <p class="mt-1 text-sm text-ink-muted">Stok dikembalikan, spend dihitung ulang, pass gym dibatalkan, dan tier tidak turun.</p>

                <form method="POST" action="{{ route('admin.transactions.void', $transaction) }}" class="mt-3" onsubmit="return confirm('Batalkan transaksi {{ $transaction->invoice_no }}?')">
                    @csrf
                    <label for="void_reason" class="label">Alasan pembatalan</label>
                    <textarea id="void_reason" name="void_reason" rows="2" required maxlength="1000" class="input"></textarea>
                    @error('void_reason')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="btn-danger mt-3">Batalkan transaksi</button>
                </form>
            </section>
        @endif

        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4" x-on:click.self="open = false">
            <div class="w-full max-w-md rounded-xl border border-line bg-surface p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-lg font-semibold text-ink">Preview struk</h2>
                    <button type="button" x-on:click="open = false" class="text-ink-muted hover:text-ink" aria-label="Tutup">
                        <x-icon name="close" class="size-5" />
                    </button>
                </div>

                <p x-show="loading" class="mt-3 text-sm text-ink-muted">Memuat...</p>
                <p x-show="error" x-text="error" class="mt-3 text-sm text-danger"></p>

                <pre x-show="!loading" x-text="receipt" class="receipt-print receipt-paper mt-3 max-h-72 overflow-auto rounded-lg border border-line bg-canvas p-3 text-[12px] leading-5 text-ink"></pre>

                <div class="mt-4 flex flex-wrap justify-end gap-2">
                    <a x-bind:href="rawbt || '#'" x-bind:class="rawbt ? '' : 'pointer-events-none opacity-50'" class="btn-secondary">Cetak RawBT</a>
                    <button type="button" x-on:click="window.print()" class="btn-secondary">Cetak browser</button>
                    <button type="button" x-on:click="open = false" class="btn-primary">Kembali</button>
                </div>
            </div>
        </div>
    </div>
@endsection
