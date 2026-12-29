@extends('layouts.app')

@section('header_heading', 'Detail transaksi')

@section('title', 'Detail Transaksi')

@section('content')
    <div
        x-data="{
            open: false,
            loading: false,
            receipt: '',
            receiptHtml: '',
            rawbt: '',
            width: 48,
            error: '',
            printSuccessOpen: false,
            markPrinted() {
                this.printSuccessOpen = true;
            },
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
                    this.receiptHtml = data.receipt_html || data.receipt;
                    this.rawbt = data.rawbt_url;
                    this.width = Number(data.width) || 48;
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
        @php
            $fromReport = request('from') === 'laporan';
            $backUrl = $fromReport
                ? route('admin.reports.daily', request()->only(['date_from', 'date_to', 'preset']))
                : route('transactions.index');
            $discountPercent = (float) $transaction->discount_percent_applied;
            if ($discountPercent <= 0 && $transaction->subtotal > 0 && $transaction->discount_total > 0) {
                $discountPercent = round($transaction->discount_total / $transaction->subtotal * 100, 2);
            }
            $discountPercentLabel = rtrim(rtrim(number_format($discountPercent, 2, ',', '.'), '0'), ',');
        @endphp

        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand-800">
                    <x-icon name="arrow-right" class="size-4 rotate-180" />
                    {{ $fromReport ? 'Kembali ke Laporan Penjualan' : 'Kembali ke Riwayat Transaksi' }}
                </a>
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

            <button type="button" x-on:click="showReceipt" class="btn-secondary">
                <x-icon name="print" class="size-4" />
                Lihat Struk
            </button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <section class="stat-card">
                <p class="text-sm text-ink-muted">Customer</p>
                <p class="mt-1 font-medium text-ink">{{ $transaction->customer_label ?? 'Umum' }}</p>
                @if ($transaction->customer)
                    <p class="text-sm text-ink-muted">{{ $transaction->customer->phoneDisplay() }}</p>
                @endif
                @if ($transaction->memberTier)
                    <x-badge tone="brand" class="mt-2">{{ $transaction->memberTier->discountLabel() }}</x-badge>
                @else
                    <x-badge class="mt-2">Tanpa diskon</x-badge>
                @endif
            </section>

            <section class="stat-card">
                <p class="text-sm text-ink-muted">Pembayaran</p>
                <p class="mt-1 font-medium text-ink">{{ $transaction->payment_method?->label() ?? 'Belum dipilih' }}</p>
                @if ($transaction->isUnpaid())
                    <p class="mt-1 text-sm text-ink-muted">Status: {{ $transaction->payment_status->label() }}</p>
                    <p class="mt-2 rounded-xl border border-warn/20 bg-warn-50 px-3 py-2 text-[13px] text-warn">
                        Belum bayar ini sudah tercatat di omset dan sudah dihitung dalam laba bersih.
                    </p>
                @else
                    <p class="mt-1 text-sm text-ink-muted">Status: {{ $transaction->payment_status->label() }}</p>
                @endif
                @if ($transaction->amount_paid !== null)
                    <p class="mt-1 text-sm text-ink-muted">Dibayar <span class="tabular-nums text-ink"><x-money :value="$transaction->amount_paid" /></span></p>
                @endif
                @if ($transaction->change_amount > 0)
                    <p class="mt-1 text-sm text-ink-muted">Kembalian <span class="tabular-nums text-ink"><x-money :value="$transaction->change_amount" /></span></p>
                @endif
            </section>

            <section class="stat-card">
                <p class="text-sm text-ink-muted">Pass gym</p>
                @if ($transaction->gymPass === null)
                    <p class="mt-2 text-sm text-ink-faint">Tidak ada pass.</p>
                @elseif ($transaction->gymPass->status === \App\Enums\GymPassStatus::Void)
                    <x-badge tone="danger" class="mt-1">Pass batal</x-badge>
                @else
                    <p class="mt-1 flex flex-wrap items-center gap-2 font-medium text-ink">
                        Pass {{ $transaction->gymPass->durationLabel() }}
                        @if ($transaction->gymPass->isActiveNow())
                            <x-badge tone="brand">Aktif</x-badge>
                        @else
                            <x-badge>Berakhir</x-badge>
                        @endif
                    </p>
                    <p class="text-sm text-ink-muted">
                        {{ $transaction->gymPass->valid_date->format('d M Y') }} s/d
                        {{ $transaction->gymPass->isMonthly()
                            ? $transaction->gymPass->expires_at->format('d M Y H:i')
                            : $transaction->gymPass->expires_at->format('H:i') }}
                    </p>
                @endif
            </section>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="section-title">Item</h2>
                <span class="text-sm text-ink-faint">{{ $transaction->items->count() }} item</span>
            </div>
            <div class="divide-y divide-line">
                @foreach ($transaction->items as $item)
                    @php
                        $itemCost = ((int) $item->cost_price + (int) $item->addons->sum('cost_price')) * (int) $item->qty;
                        $itemProfit = (int) $item->line_total - $itemCost;
                    @endphp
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
                                    Diskon {{ rtrim(rtrim(number_format((float) $item->discount_percent, 2, ',', '.'), '0'), ',') }}%
                                </p>
                            @endif
                            @if (auth()->user()->isOwner())
                                <p class="mt-1 text-[13px] text-ink-muted">
                                    Modal: <span class="font-medium tabular-nums text-ink"><x-money :value="$itemCost" /></span>
                                    &bull; Laba: <span class="font-semibold tabular-nums {{ $itemProfit < 0 ? 'text-danger' : 'text-brand-700' }}"><x-money :value="$itemProfit" /></span>
                                </p>
                            @endif
                        </div>
                        <p class="shrink-0 font-medium tabular-nums text-ink"><x-money :value="$item->line_total" /></p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card ml-auto w-full max-w-sm p-5">
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-ink-muted">Subtotal</span>
                    <span class="tabular-nums text-ink"><x-money :value="$transaction->subtotal" /></span>
                </div>
                @if ($transaction->discount_total > 0)
                    <div class="flex justify-between">
                        <span class="text-ink-muted">Diskon Member</span>
                        <span class="tabular-nums font-medium text-brand-700">{{ $discountPercentLabel }}%</span>
                    </div>
                @endif
                <div class="flex items-baseline justify-between border-t border-line pt-2">
                    <span class="font-medium text-ink">Total</span>
                    <span class="text-2xl font-semibold tabular-nums text-ink"><x-money :value="$transaction->grand_total" /></span>
                </div>
                @if (auth()->user()->isOwner())
                    @php
                        $totalCost = $transaction->costTotal();
                        $totalProfit = $transaction->profitTotal();
                    @endphp
                    <div class="flex justify-between border-t border-line pt-2">
                        <span class="text-ink-muted">Total Modal</span>
                        <span class="font-semibold tabular-nums text-ink"><x-money :value="$totalCost" /></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-ink-muted">Total Laba</span>
                        <span class="font-semibold tabular-nums {{ $totalProfit < 0 ? 'text-danger' : 'text-brand-700' }}"><x-money :value="$totalProfit" /></span>
                    </div>
                @endif
                @if ($transaction->points_earned > 0)
                    <div class="flex justify-between">
                        <span class="text-ink-muted">Poin didapat</span>
                        <span class="font-medium tabular-nums text-brand-700"><x-points :value="$transaction->points_earned" /></span>
                    </div>
                @endif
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
                <h2 class="section-title">Pelunasan</h2>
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
                            <input id="settle_amount" name="amount_paid" type="text" inputmode="numeric" data-money x-money="paid" class="input tabular-nums">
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
                <h2 class="section-title">Transaksi dibatalkan</h2>
                <p class="mt-1 text-sm text-ink-muted">Alasan: {{ $transaction->void_reason }}</p>
                <p class="text-[13px] text-ink-faint">Oleh {{ $transaction->voidedBy?->name ?? '-' }} pada {{ $transaction->voided_at?->format('d M Y H:i') ?? '-' }}</p>
            </section>
        @elseif (auth()->user()->isOwner())
            <section class="card border-danger/20 p-5">
                <h2 class="section-title">Batalkan transaksi</h2>
                <p class="mt-1 text-base text-ink-muted">Stok dikembalikan, total belanja dihitung ulang, Free Gym dibatalkan, dan diskon member tidak turun.</p>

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
            <div class="w-full max-w-md rounded-xl border border-line bg-surface p-5 shadow-card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">Preview struk</h2>
                        <p class="mt-0.5 text-[13px] text-ink-faint" x-text="loading ? 'Memuat struk...' : (width === 32 ? 'Kertas termal 58 mm Ã‚Â· 32 karakter Ã‚Â· Auto-cut' : 'Kertas termal 80 mm Ã‚Â· 48 karakter Ã‚Â· Auto-cut')"></p>
                    </div>
                    <button type="button" x-on:click="open = false" class="btn-ghost btn-sm btn-icon" aria-label="Tutup">
                        <x-icon name="close" class="size-5" />
                    </button>
                </div>

                <p x-show="loading" class="mt-3 text-sm text-ink-muted">Memuat...</p>
                <p x-show="error" x-text="error" class="mt-3 text-sm text-danger"></p>

                <div x-show="!loading && receipt !== ''" class="receipt-scroll mt-4 max-h-[55vh] overflow-auto rounded-xl bg-canvas px-3 pb-5 pt-4">
                    <div class="receipt-shell"
                        x-bind:style="'--receipt-chars: ' + (width === 32 ? '32ch' : '48ch')">
                        <pre x-html="receiptHtml" class="receipt-print receipt-paper"></pre>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <a x-bind:href="rawbt || '#'" x-bind:class="rawbt ? '' : 'pointer-events-none opacity-50'"
                        x-on:click="markPrinted" class="btn-primary">
                        <x-icon name="print" class="size-4" />
                        Cetak Struk
                    </a>
                    <button type="button" x-on:click="open = false" class="btn-secondary">Kembali</button>
                </div>
            </div>
        </div>

        <div x-show="printSuccessOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/50 p-4"
            x-on:click.self="printSuccessOpen = false" x-on:keydown.escape.window="printSuccessOpen = false">
            <div class="w-full max-w-sm rounded-xl border border-line bg-surface p-5 text-center shadow-card">
                <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                    <x-icon name="check" class="size-6" />
                </span>
                <h2 class="mt-4 text-lg font-semibold text-ink">Struk berhasil dicetak</h2>
                <p class="mt-1 text-sm text-ink-muted">Perintah cetak sudah dikirim ke printer.</p>
                <button type="button" x-on:click="printSuccessOpen = false" class="btn-primary mt-5">Tutup</button>
            </div>
        </div>
    </div>
@endsection
