@extends('layouts.app')

@section('title', 'Kasir')

@section('content')
    <div
        x-data="posApp({{ \Illuminate\Support\Js::from($items) }}, {{ \Illuminate\Support\Js::from($settings) }})"
        x-on:keydown.escape.window="closeModals()"
        class="pb-48 md:pb-0"
    >
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink sm:text-3xl">Kasir</h1>
                <p class="mt-1 text-base text-ink-muted">Pilih produk atau menu, lalu selesaikan pembayaran.</p>
            </div>
            <div class="text-sm text-ink-faint sm:text-right">
                <p class="font-medium text-ink-muted">{{ $settings['store_name'] }}</p>
                <p>Kas dibuka {{ $shift->opened_at?->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="mt-4 flex gap-2 rounded-xl border border-line bg-surface p-1.5 text-base font-semibold md:hidden">
            <button type="button" x-on:click="tab = 'items'"
                class="min-h-12 flex-1 rounded-lg px-3 py-2.5"
                x-bind:class="tab === 'items' ? 'bg-brand-700 text-white' : 'text-ink-muted'">
                1. Pilih Item
            </button>
            <button type="button" x-on:click="tab = 'cart'"
                class="min-h-12 flex-1 rounded-lg px-3 py-2.5"
                x-bind:class="tab === 'cart' ? 'bg-brand-700 text-white' : 'text-ink-muted'">
                2. Pesanan (<span x-text="cartCount"></span>)
            </button>
        </div>

        <div class="mt-4 grid gap-5 md:h-[calc(100vh-215px)] md:min-h-[420px] md:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] md:items-stretch md:overflow-hidden">
            <section class="space-y-4 md:h-full md:overflow-y-auto md:pr-2 md:pb-2" x-bind:class="tab === 'items' ? '' : 'hidden md:block'">
                <div class="card p-4 sm:p-5">
                    <label for="item-search" class="label text-lg">Cari Produk atau Menu</label>
                    <input id="item-search" type="search" x-model="search" autocomplete="off"
                        placeholder="Contoh: shake, teh, dimsum" class="input">

                    <div class="mt-3 grid grid-cols-3 gap-2">
                        <button type="button" x-on:click="filter = 'all'"
                            class="btn-secondary"
                            x-bind:class="filter === 'all' ? 'border-brand-500 bg-brand-50 font-semibold text-brand-700' : ''">
                            Semua
                        </button>
                        <button type="button" x-on:click="filter = 'product'"
                            class="btn-secondary"
                            x-bind:class="filter === 'product' ? 'border-brand-500 bg-brand-50 font-semibold text-brand-700' : ''">
                            Produk
                        </button>
                        <button type="button" x-on:click="filter = 'menu'"
                            class="btn-secondary"
                            x-bind:class="filter === 'menu' ? 'border-brand-500 bg-brand-50 font-semibold text-brand-700' : ''">
                            Menu
                        </button>
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <div class="divide-y divide-line">
                        <template x-for="item in filteredItems" :key="item.key">
                            <div class="flex flex-col gap-3 px-4 py-4 transition-colors hover:bg-brand-50/60 sm:flex-row sm:items-center">
                                <div class="flex min-w-0 flex-1 items-start gap-3">
                                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-line bg-canvas text-brand-700">
                                        <x-icon :name="'products'" class="size-5" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold leading-snug text-ink" x-text="item.name"></p>
                                        <p class="mt-0.5 text-sm text-ink-muted" x-show="item.description" x-text="item.description"></p>
                                        <p class="mt-1.5 text-sm font-medium"
                                            x-bind:class="Number(item.stock) > 0 ? 'text-ink-muted' : 'text-danger'">
                                            <span x-text="item.type === 'product' ? 'Produk' : 'Menu'"></span>
                                            &bull;
                                            <span x-show="Number(item.stock) > 0">Stok tersisa <span x-text="item.stock"></span></span>
                                            <span x-show="Number(item.stock) <= 0">Stok habis</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-3 sm:flex-col sm:items-end sm:justify-center">
                                    <p class="text-lg font-bold tabular-nums text-ink" x-text="formatMoney(item.price)"></p>
                                    <button type="button"
                                        x-on:click="addItem(item)"
                                        x-bind:disabled="!canAddItem(item)"
                                        class="btn-primary btn-sm min-w-24"
                                        x-text="canAddItem(item) ? '+ Tambah' : (Number(item.stock) > 0 ? 'Maksimal' : 'Habis')">
                                    </button>
                                </div>
                            </div>
                        </template>

                        <p x-show="filteredItems.length === 0" class="px-4 py-8 text-center text-base text-ink-muted">
                            Item tidak ditemukan. Coba kata lain.
                        </p>
                    </div>
                </div>
            </section>

            <aside class="space-y-4 md:h-full md:overflow-y-auto md:pr-1 md:pb-2" x-bind:class="tab === 'cart' ? '' : 'hidden md:block'">
                <button type="button" x-on:click="tab = 'items'" class="btn-secondary w-full md:hidden">
                    <x-icon name="arrow-right" class="size-4 rotate-180" />
                    Kembali pilih item
                </button>

                <section class="card p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold text-ink">Pelanggan <span class="text-sm font-normal text-ink-faint">(opsional)</span></h2>
                        <button type="button" x-show="customer === null" x-on:click="openQuickCustomer" class="btn-secondary btn-sm">
                            <x-icon name="member" class="size-4" />
                            Pelanggan Baru
                        </button>
                        <button type="button" x-show="customer !== null" x-on:click="clearCustomer" class="btn-secondary btn-sm">
                            Ganti
                        </button>
                    </div>

                    <template x-if="customer === null">
                        <div class="mt-3">
                            <label for="customer-search" class="label">Cari nama atau nomor HP</label>
                            <input id="customer-search" type="search" x-model="customerQuery"
                                x-on:input.debounce.300ms="searchCustomers" autocomplete="off"
                                placeholder="Ketik nama atau nomor HP" class="input">

                            <p x-show="customerSearching" class="mt-2 text-sm text-ink-faint">Mencari...</p>

                            <div class="mt-2 divide-y divide-line overflow-hidden rounded-xl border border-line" x-show="customerResults.length > 0">
                                <template x-for="result in customerResults" :key="result.id">
                                    <button type="button" x-on:click="selectCustomer(result)"
                                        class="flex min-h-14 w-full items-center justify-between gap-2 px-3 py-2.5 text-left hover:bg-brand-50">
                                        <span>
                                            <span class="block text-base font-semibold text-ink" x-text="result.name"></span>
                                            <span class="block text-sm text-ink-muted" x-text="result.phone_display"></span>
                                        </span>
                                        <span class="rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-sm font-semibold text-brand-700"
                                            x-text="result.is_member ? (result.tier || ('Diskon ' + Number(result.discount_percent) + '%')) : 'Tanpa diskon'"></span>
                                    </button>
                                </template>
                            </div>

                            <p class="mt-2 text-sm text-ink-faint">Boleh tidak memilih pelanggan. Diskon member berlaku untuk produk dan menu.</p>
                        </div>
                    </template>

                    <template x-if="customer !== null">
                        <div class="mt-3 rounded-xl border border-brand-200 bg-brand-50/70 p-3.5">
                            <p class="text-base font-semibold text-ink" x-text="customer.name"></p>
                            <p class="text-sm text-ink-muted" x-text="customer.phone_display"></p>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                                <span x-show="customer.is_member" class="inline-flex items-center rounded-lg border border-brand-200 bg-surface px-2.5 py-1 text-sm font-semibold text-brand-700"
                                    x-text="customer.tier || ('Diskon ' + Number(customer.discount_percent) + '%')"></span>
                                <span class="text-ink-muted"
                                    x-text="customer.is_member && Number(customer.discount_percent) > 0 ? 'Diskon ' + Number(customer.discount_percent) + '% untuk produk & menu' : 'Tanpa diskon'"></span>
                            </div>
                        </div>
                    </template>
                </section>

                <section class="card">
                    <div class="flex items-center justify-between border-b border-line px-4 py-3.5 sm:px-5">
                        <h2 class="text-lg font-semibold text-ink">Pesanan</h2>
                        <span class="text-sm text-ink-faint"><span x-text="cartCount"></span> item</span>
                    </div>

                    <div class="divide-y divide-line">
                        <template x-for="line in cart" :key="line.key">
                            <div class="px-4 py-4 sm:px-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold leading-snug text-ink" x-text="line.name"></p>
                                        <p class="text-sm text-ink-faint" x-text="formatMoney(line.unitPrice) + ' / item'"></p>
                                    </div>
                                    <p class="shrink-0 text-right text-base font-bold tabular-nums text-ink"
                                        x-text="formatMoney(lineData(line).total)"></p>
                                </div>

                                <div class="mt-3 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <button type="button" x-on:click="decrement(line)" class="btn-secondary btn-icon" aria-label="Kurangi jumlah">&minus;</button>
                                        <span class="min-w-9 text-center text-lg font-semibold tabular-nums" x-text="line.qty"></span>
                                        <button type="button" x-on:click="increment(line)" class="btn-secondary btn-icon" aria-label="Tambah jumlah">+</button>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-semibold text-brand-700" x-show="lineData(line).discount > 0"
                                            x-text="'- ' + formatMoney(lineData(line).discount)"></p>
                                        <button type="button" x-on:click="removeLine(line)" class="btn-danger btn-sm">Hapus</button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <p x-show="cart.length === 0" class="px-4 py-8 text-center text-base text-ink-muted">
                            Belum ada pesanan. Pilih item di daftar sebelah kiri.
                        </p>
                    </div>
                </section>

                <section class="card p-4 sm:p-5">
                    <div class="space-y-2.5 text-base">
                        <div class="flex items-center justify-between">
                            <span class="text-ink-muted">Subtotal</span>
                            <span class="tabular-nums text-ink" x-text="formatMoney(subtotal)"></span>
                        </div>
                        <div class="flex items-center justify-between" x-show="discountTotal > 0">
                            <span class="text-ink-muted">
                                Diskon <span x-show="customer" x-text="customer ? '(' + Number(customer.discount_percent) + '%)' : ''"></span>
                            </span>
                            <span class="font-semibold tabular-nums text-brand-700" x-text="'- ' + formatMoney(discountTotal)"></span>
                        </div>
                        <div class="flex items-baseline justify-between border-t border-line pt-3">
                            <span class="text-base font-semibold text-ink">Total Bayar</span>
                            <span class="text-3xl font-bold tabular-nums text-ink" x-text="formatMoney(grandTotal)"></span>
                        </div>
                    </div>

                    <div class="mt-3 border-t border-line pt-3 text-sm">
                        <p x-show="cart.length === 0" class="text-ink-faint">Tambahkan item untuk melihat info gym.</p>
                        <template x-if="cart.length > 0">
                            <div class="space-y-1">
                                <p x-show="gymMonthlyEligible" class="font-semibold text-brand-700">
                                    Free Gym 1 bulan.
                                </p>
                                <p x-show="!gymMonthlyEligible && gymDailyEligible" class="font-semibold text-brand-700">
                                    Free Gym 1 hari, berlaku hari ini sampai jam {{ $settings['gym_close_time'] }}.
                                </p>
                                <p x-show="!gymEligible && !(settings.gym_requires_product && !hasProduct)" class="text-ink-muted">
                                    Tambah <span class="font-semibold" x-text="formatMoney(gymRemaining)"></span> lagi untuk dapat Free Gym 1 hari.
                                </p>
                                <p x-show="!gymEligible && settings.gym_requires_product && !hasProduct" class="text-ink-muted">
                                    Free Gym 1 hari hanya untuk transaksi yang berisi produk.
                                </p>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4 border-t border-line pt-4">
                        <p class="label text-lg">Pembayaran</p>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <button type="button" x-on:click="choosePaymentStatus('paid')"
                                class="btn-secondary"
                                x-bind:class="paymentStatus === 'paid' ? 'border-brand-500 bg-brand-50 font-semibold text-brand-700' : ''">
                                Sudah Bayar
                            </button>
                            <button type="button" x-on:click="choosePaymentStatus('unpaid')"
                                class="btn-secondary"
                                x-bind:class="paymentStatus === 'unpaid' ? 'border-warn/40 bg-warn-50 font-semibold text-warn' : ''">
                                Bayar Nanti
                            </button>
                        </div>

                        <div x-show="paymentStatus === 'paid'" class="mt-4">
                            <p class="label">Cara Bayar</p>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                <button type="button" x-on:click="choosePayment('cash')" class="btn-secondary px-2"
                                    x-bind:class="paymentMethod === 'cash' ? 'border-brand-500 bg-brand-50 font-semibold text-brand-700' : ''">Tunai</button>
                                <button type="button" x-on:click="choosePayment('qris')" class="btn-secondary px-2"
                                    x-bind:class="paymentMethod === 'qris' ? 'border-brand-500 bg-brand-50 font-semibold text-brand-700' : ''">QRIS</button>
                                <button type="button" x-on:click="choosePayment('transfer')" class="btn-secondary px-2"
                                    x-bind:class="paymentMethod === 'transfer' ? 'border-brand-500 bg-brand-50 font-semibold text-brand-700' : ''">Transfer</button>
                            </div>

                            <div x-show="paymentMethod === 'cash'" class="mt-4">
                                <label for="amount-paid" class="label">Uang Diterima (Rp)</label>
                                <input id="amount-paid" type="text" inputmode="numeric" data-money x-money="amountPaid" class="input tabular-nums">
                                <p class="hint">Tulis uang yang diberikan pembeli.</p>

                                <div class="mt-2 flex flex-wrap gap-2">
                                    <button type="button" x-on:click="setExactAmount" class="btn-secondary btn-sm">Uang Pas</button>
                                    <button type="button" x-on:click="setAmount(50000)" class="btn-secondary btn-sm">50.000</button>
                                    <button type="button" x-on:click="setAmount(100000)" class="btn-secondary btn-sm">100.000</button>
                                    <button type="button" x-on:click="setAmount(200000)" class="btn-secondary btn-sm">200.000</button>
                                </div>

                                <div class="mt-3 flex items-baseline justify-between rounded-xl bg-brand-50 px-3.5 py-3">
                                    <span class="text-base font-medium text-ink-muted">Kembalian</span>
                                    <span class="text-2xl font-bold tabular-nums text-ink" x-text="formatMoney(changeAmount)"></span>
                                </div>
                            </div>
                        </div>

                        <p x-show="paymentStatus === 'unpaid'" class="mt-3 rounded-xl border border-warn/20 bg-warn-50 px-3.5 py-3 text-sm text-warn">
                            Pesanan dicatat belum dibayar. Pembayaran bisa dilunasi nanti dari halaman Riwayat Transaksi.
                        </p>

                        <div class="mt-3">
                            <label for="transaction-notes" class="label">Catatan (boleh dikosongkan)</label>
                            <input id="transaction-notes" type="text" maxlength="500" x-model="notes" class="input">
                        </div>

                        <p x-show="errorMessage" x-text="errorMessage" class="mt-3 rounded-xl border border-danger/20 bg-danger-50 px-3.5 py-3 text-sm font-medium text-danger"></p>

                        <button type="button" x-on:click="submitCheckout" x-bind:disabled="!canCheckout"
                            class="btn-primary mt-4 min-h-14 w-full text-lg"
                            x-text="submitting ? 'Menyimpan...' : 'Selesaikan Pembayaran'"></button>
                    </div>
                </section>
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-20 border-t border-line bg-surface px-4 py-3 shadow-[0_-8px_24px_-16px_rgba(43,26,34,0.35)] md:hidden"
            x-show="tab === 'items'" x-cloak>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-ink-faint">Total</p>
                    <p class="text-2xl font-bold tabular-nums text-ink" x-text="formatMoney(grandTotal)"></p>
                </div>
                <button type="button" x-on:click="tab = 'cart'" x-bind:disabled="cart.length === 0" class="btn-primary min-h-13 px-5">
                    Lanjut Bayar
                </button>
            </div>
        </div>

        <div x-show="quickOpen" x-cloak class="fixed inset-0 z-40 flex items-end justify-center bg-ink/50 p-4 sm:items-center" x-on:click.self="quickOpen = false">
            <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6">
                <h2 class="text-xl font-semibold text-ink">Tambah Pelanggan Baru</h2>
                <p class="mt-1 text-sm text-ink-muted">Isi nama dan nomor HP. Pelanggan baru belum punya diskon.</p>

                <form x-on:submit.prevent="submitQuickCustomer" class="mt-4 space-y-3">
                    <div>
                        <label for="quick-name" class="label">Nama Pelanggan</label>
                        <input id="quick-name" type="text" x-model="quickForm.name" required maxlength="150" class="input">
                    </div>

                    <div>
                        <label for="quick-phone" class="label">Nomor HP</label>
                        <input id="quick-phone" type="tel" x-model="quickForm.phone" required maxlength="20" inputmode="tel" placeholder="0812-3456-7890" class="input">
                    </div>

                    <p x-show="quickErrors" x-text="quickErrors" class="text-sm font-medium text-danger"></p>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" x-on:click="quickOpen = false" class="btn-secondary">Batal</button>
                        <button type="submit" x-bind:disabled="quickSubmitting" class="btn-primary" x-text="quickSubmitting ? 'Menyimpan...' : 'Simpan Pelanggan'"></button>
                    </div>
                </form>
            </div>
        </div>

        <div x-show="successOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4" x-on:click.self="successOpen = false">
            <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-5 shadow-card sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                        <x-icon name="check" class="size-6" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-xl font-semibold text-ink">Pembayaran berhasil</h2>
                        <p class="mt-0.5 text-sm text-ink-faint">Transaksi sudah tersimpan.</p>
                    </div>
                    <button type="button" x-on:click="successOpen = false" class="btn-ghost btn-sm btn-icon" aria-label="Tutup">
                        <x-icon name="close" class="size-5" />
                    </button>
                </div>

                <template x-if="success">
                    <div class="mt-4 space-y-2.5 text-base">
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-muted">Nomor Nota</span>
                            <span class="font-mono font-semibold text-ink" x-text="success.invoice_no"></span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-muted">Total Bayar</span>
                            <span class="text-lg font-bold tabular-nums text-ink" x-text="formatMoney(success.grand_total)"></span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-muted">Status</span>
                            <span class="font-semibold" x-bind:class="success.payment_status === 'unpaid' ? 'text-warn' : 'text-brand-700'"
                                x-text="success.payment_status === 'unpaid' ? 'Belum dibayar' : 'Sudah dibayar'"></span>
                        </div>
                        <div class="flex justify-between gap-3" x-show="Number(success.change_amount) > 0">
                            <span class="text-ink-muted">Kembalian</span>
                            <span class="font-semibold tabular-nums text-ink" x-text="formatMoney(success.change_amount)"></span>
                        </div>
                        <p x-show="success.gym_pass_issued" class="mt-2 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-3 text-sm font-medium text-brand-700">
                            <span x-show="success.gym_pass_kind === 'monthly'">
                                Free Gym 1 bulan berlaku sampai
                                <span x-text="success.gym_pass_expires_at ? new Date(success.gym_pass_expires_at).toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' }) + ' ' + new Date(success.gym_pass_expires_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '-'"></span>.
                            </span>
                            <span x-show="success.gym_pass_kind !== 'monthly'">
                                Free Gym 1 hari berlaku hari ini sampai jam {{ $settings['gym_close_time'] }}.
                            </span>
                        </p>

                        <div x-show="success.receipt" class="mt-3">
                            <div class="mb-2 flex items-center justify-between gap-2 text-[13px] font-semibold uppercase tracking-wide text-ink-faint">
                                <span>Lihat Struk</span>
                                <span x-text="(success && Number(success.receipt_width) === 32 ? '58 mm' : '80 mm') + ' Â· Auto-cut'"></span>
                            </div>
                            <div class="receipt-scroll max-h-72 overflow-auto rounded-xl bg-canvas px-3 pb-5 pt-4">
                                <div class="receipt-shell"
                                    x-bind:style="'--receipt-chars: ' + (Number(success && success.receipt_width) === 32 ? '32ch' : '48ch')">
                                    <pre x-html="success.receipt_html || success.receipt" class="receipt-print receipt-paper"></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <a x-bind:href="success && success.rawbt_url ? success.rawbt_url : '#'"
                        x-bind:class="success && success.rawbt_url ? '' : 'pointer-events-none opacity-50'"
                        x-on:click="markPrinted"
                        class="btn-secondary">
                        <x-icon name="print" class="size-4" />
                        Cetak Struk
                    </a>
                    <button type="button" x-on:click="successOpen = false" class="btn-secondary">Tutup</button>
                    <button type="button" x-on:click="newTransaction" class="btn-primary">Transaksi Baru</button>
                </div>
            </div>
        </div>

        <div x-show="printSuccessOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/50 p-4"
            x-on:click.self="printSuccessOpen = false" x-on:keydown.escape.window="printSuccessOpen = false">
            <div class="w-full max-w-sm rounded-2xl border border-line bg-surface p-6 text-center shadow-card">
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
