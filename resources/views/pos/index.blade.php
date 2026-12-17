@extends('layouts.app')

@section('title', 'Kasir')

@section('content')
    <div
        x-data="posApp({{ \Illuminate\Support\Js::from($items) }}, {{ \Illuminate\Support\Js::from($settings) }})"
        x-on:keydown.escape.window="closeModals()"
        class="pb-28 md:pb-0"
    >
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-ink">Kasir</h1>
                <p class="mt-1 text-sm text-ink-muted">Pilih item, tautkan customer, lalu selesaikan pembayaran.</p>
            </div>
            <div class="text-sm text-ink-faint sm:text-right">
                <p>{{ $settings['store_name'] }}</p>
                <p>Shift {{ $shift->opened_at?->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="mt-4 flex border-b border-line text-sm font-medium md:hidden">
            <button type="button" x-on:click="tab = 'items'"
                class="border-b-2 px-4 py-3"
                x-bind:class="tab === 'items' ? 'border-brand-600 font-semibold text-brand-700' : 'border-transparent text-ink-muted'">
                Item
            </button>
            <button type="button" x-on:click="tab = 'cart'"
                class="border-b-2 px-4 py-3"
                x-bind:class="tab === 'cart' ? 'border-brand-600 font-semibold text-brand-700' : 'border-transparent text-ink-muted'">
                Keranjang (<span x-text="cartCount"></span>)
            </button>
        </div>

        <div class="mt-4 grid gap-5 md:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] md:items-start">
            <section class="space-y-4" x-bind:class="tab === 'items' ? '' : 'hidden md:block'">
                <div class="card p-4">
                    <label for="item-search" class="label">Cari item</label>
                    <input id="item-search" type="search" x-model="search" autocomplete="off"
                        placeholder="Nama atau deskripsi produk/menu" class="input">

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" x-on:click="filter = 'all'"
                            class="btn-secondary btn-sm"
                            x-bind:class="filter === 'all' ? 'border-brand-300 bg-brand-50 font-semibold text-brand-700' : ''">
                            Semua
                        </button>
                        <button type="button" x-on:click="filter = 'product'"
                            class="btn-secondary btn-sm"
                            x-bind:class="filter === 'product' ? 'border-brand-300 bg-brand-50 font-semibold text-brand-700' : ''">
                            Produk
                        </button>
                        <button type="button" x-on:click="filter = 'menu'"
                            class="btn-secondary btn-sm"
                            x-bind:class="filter === 'menu' ? 'border-brand-300 bg-brand-50 font-semibold text-brand-700' : ''">
                            Menu
                        </button>
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <div class="divide-y divide-line">
                        <template x-for="item in filteredItems" :key="item.key">
                            <div class="flex items-start gap-3 px-4 py-3 transition-colors hover:bg-brand-50/60">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-line bg-canvas text-ink-muted">
                                    <x-icon :name="'products'" class="size-5" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium text-ink" x-text="item.name"></p>
                                    <p class="mt-0.5 line-clamp-2 text-[13px] text-ink-faint" x-show="item.description" x-text="item.description"></p>
                                    <p class="mt-1 text-[13px] text-ink-faint">
                                        <template x-if="item.type === 'product'">
                                            <span>Produk  -  Stok <span x-text="item.stock"></span></span>
                                        </template>
                                        <template x-if="item.type === 'menu'">
                                            <span>
                                                Menu  -  <span x-text="item.variants.length"></span> varian
                                                <template x-if="item.addons.length > 0">
                                                    <span>  -  <span x-text="item.addons.length"></span> add-on</span>
                                                </template>
                                            </span>
                                        </template>
                                    </p>
                                </div>

                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-semibold tabular-nums text-ink"
                                        x-text="item.type === 'product'
                                            ? formatMoney(item.price)
                                            : (item.price_from !== null ? 'Mulai ' + formatMoney(item.price_from) : '-')">
                                    </p>
                                </div>

                                <button type="button"
                                    x-on:click="item.type === 'product' ? addProduct(item) : openMenu(item)"
                                    x-bind:disabled="item.type === 'product' && !canAddProduct(item)"
                                    class="btn-secondary btn-sm shrink-0"
                                    x-text="item.type === 'product' ? 'Tambah' : 'Pilih'">
                                </button>
                            </div>
                        </template>

                        <p x-show="filteredItems.length === 0" class="px-4 py-6 text-center text-sm text-ink-muted">
                            Item tidak ditemukan.
                        </p>
                    </div>
                </div>
            </section>

            <aside class="space-y-4 md:sticky md:top-4" x-bind:class="tab === 'cart' ? '' : 'hidden md:block'">
                <button type="button" x-on:click="tab = 'items'" class="btn-secondary btn-sm md:hidden">
                    <x-icon name="arrow-right" class="size-4 rotate-180" />
                    Kembali ke item
                </button>

                <section class="card p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-ink">Customer</h2>
                        <button type="button" x-show="customer === null" x-on:click="openQuickCustomer" class="btn-secondary btn-sm">
                            <x-icon name="member" class="size-4" />
                            Tambah customer
                        </button>
                        <button type="button" x-show="customer !== null" x-on:click="clearCustomer" class="btn-ghost btn-sm">
                            Ganti
                        </button>
                    </div>

                    <template x-if="customer === null">
                        <div class="mt-2">
                            <label for="customer-search" class="label">Cari nama atau HP</label>
                            <input id="customer-search" type="search" x-model="customerQuery"
                                x-on:input.debounce.300ms="searchCustomers" autocomplete="off" class="input">

                            <p x-show="customerSearching" class="mt-1 text-[13px] text-ink-faint">Mencari...</p>

                            <div class="mt-2 divide-y divide-line rounded-lg border border-line" x-show="customerResults.length > 0">
                                <template x-for="result in customerResults" :key="result.id">
                                    <button type="button" x-on:click="selectCustomer(result)"
                                        class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left hover:bg-brand-50">
                                        <span>
                                            <span class="block text-sm font-medium text-ink" x-text="result.name"></span>
                                            <span class="block text-[13px] text-ink-faint" x-text="result.phone_display"></span>
                                        </span>
                                        <span class="text-[13px] text-ink-muted"
                                            x-text="result.is_member ? result.tier + '  -  ' + Number(result.discount_percent) + '%' : 'Non-member'"></span>
                                    </button>
                                </template>
                            </div>

                            <p class="mt-2 text-[13px] text-ink-faint">Tanpa customer. Spend tidak tercatat.</p>
                        </div>
                    </template>

                    <template x-if="customer !== null">
                        <div class="mt-2">
                            <p class="font-medium text-ink" x-text="customer.name"></p>
                            <p class="text-sm text-ink-muted" x-text="customer.phone_display"></p>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                                <span x-show="customer.is_member" class="inline-flex items-center rounded-md border border-brand-200 bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700"
                                    x-text="customer.tier"></span>
                                <span class="text-ink-muted"
                                    x-text="customer.is_member ? 'Diskon ' + Number(customer.discount_percent) + '% untuk produk' : 'Non-member'"></span>
                                <span class="text-ink-faint"
                                    x-text="'Poin ' + Number(customer.points ?? 0).toLocaleString('id-ID', { maximumFractionDigits: 2 })"></span>
                            </div>
                        </div>
                    </template>
                </section>

                <section class="card">
                    <div class="flex items-center justify-between border-b border-line px-4 py-3">
                        <h2 class="text-base font-semibold text-ink">Keranjang</h2>
                        <span class="text-sm text-ink-faint"><span x-text="cartCount"></span> item</span>
                    </div>

                    <div class="divide-y divide-line">
                        <template x-for="line in cart" :key="line.key">
                            <div class="px-4 py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-ink" x-text="line.name"></p>
                                        <p class="text-[13px] text-ink-faint" x-show="line.variantName" x-text="line.variantName"></p>
                                        <p class="text-[13px] text-ink-faint" x-show="line.addons.length > 0"
                                            x-text="line.addons.map(addon => addon.name).join(', ')"></p>
                                    </div>
                                    <p class="shrink-0 text-right text-sm font-semibold tabular-nums text-ink"
                                        x-text="formatMoney(lineData(line).total)"></p>
                                </div>

                                <div class="mt-2 flex items-center justify-between">
                                    <div class="flex items-center gap-1">
                                        <button type="button" x-on:click="decrement(line)" class="btn-secondary btn-sm btn-icon" aria-label="Kurangi jumlah">-</button>
                                        <span class="min-w-8 text-center text-sm tabular-nums" x-text="line.qty"></span>
                                        <button type="button" x-on:click="increment(line)" class="btn-secondary btn-sm btn-icon" aria-label="Tambah jumlah">+</button>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <p class="text-[13px] text-brand-700" x-show="lineData(line).discount > 0"
                                            x-text="'- ' + formatMoney(lineData(line).discount)"></p>
                                        <button type="button" x-on:click="removeLine(line)" class="btn-danger btn-sm">Hapus</button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <p x-show="cart.length === 0" class="px-4 py-6 text-center text-sm text-ink-muted">
                            Keranjang kosong. Pilih item dari daftar.
                        </p>
                    </div>
                </section>

                <section class="card p-4">
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-ink-muted">Subtotal</span>
                            <span class="tabular-nums text-ink" x-text="formatMoney(subtotal)"></span>
                        </div>
                        <div class="flex items-center justify-between" x-show="discountTotal > 0">
                            <span class="text-ink-muted">
                                Diskon <span x-show="customer" x-text="customer ? '(' + Number(customer.discount_percent) + '%)' : ''"></span>
                            </span>
                            <span class="tabular-nums text-brand-700" x-text="'- ' + formatMoney(discountTotal)"></span>
                        </div>
                        <div class="flex items-baseline justify-between border-t border-line pt-3">
                            <span class="text-sm font-medium text-ink">Total</span>
                            <span class="text-2xl font-semibold tabular-nums text-ink" x-text="formatMoney(grandTotal)"></span>
                        </div>
                    </div>

                    <div class="mt-3 border-t border-line pt-3 text-[13px]">
                        <p x-show="cart.length === 0" class="text-ink-faint">Tambahkan item untuk melihat info gym.</p>
                        <template x-if="cart.length > 0">
                            <div class="space-y-1">
                                <p x-show="gymEligible" class="text-brand-700">
                                    Dapat akses gym hari ini sampai {{ $settings['gym_close_time'] }}.
                                </p>
                                <p x-show="!gymEligible && !(settings.gym_requires_product && !hasProduct)" class="text-ink-faint">
                                    Tambah <span x-text="formatMoney(gymRemaining)"></span> untuk akses gym hari ini.
                                </p>
                                <p x-show="!gymEligible && settings.gym_requires_product && !hasProduct" class="text-ink-faint">
                                    Pass gym hanya untuk transaksi berisi produk.
                                </p>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4 border-t border-line pt-4">
                        <p class="label">Status pembayaran</p>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <button type="button" x-on:click="choosePaymentStatus('paid')"
                                class="btn-secondary"
                                x-bind:class="paymentStatus === 'paid' ? 'border-brand-300 bg-brand-50 font-semibold text-brand-700' : ''">
                                Lunas
                            </button>
                            <button type="button" x-on:click="choosePaymentStatus('unpaid')"
                                class="btn-secondary"
                                x-bind:class="paymentStatus === 'unpaid' ? 'border-warn/30 bg-warn-50 font-semibold text-warn' : ''">
                                Bayar nanti
                            </button>
                        </div>

                        <div x-show="paymentStatus === 'paid'" class="mt-4">
                            <p class="label">Metode bayar</p>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                <button type="button" x-on:click="choosePayment('cash')" class="btn-secondary"
                                    x-bind:class="paymentMethod === 'cash' ? 'border-brand-300 bg-brand-50 font-semibold text-brand-700' : ''">Tunai</button>
                                <button type="button" x-on:click="choosePayment('qris')" class="btn-secondary"
                                    x-bind:class="paymentMethod === 'qris' ? 'border-brand-300 bg-brand-50 font-semibold text-brand-700' : ''">QRIS</button>
                                <button type="button" x-on:click="choosePayment('transfer')" class="btn-secondary"
                                    x-bind:class="paymentMethod === 'transfer' ? 'border-brand-300 bg-brand-50 font-semibold text-brand-700' : ''">Transfer</button>
                            </div>

                            <div x-show="paymentMethod === 'cash'" class="mt-3">
                                <label for="amount-paid" class="label">Nominal tunai</label>
                                <input id="amount-paid" type="text" inputmode="numeric" data-money x-money="amountPaid" class="input tabular-nums">

                                <div class="mt-2 flex flex-wrap gap-2">
                                    <button type="button" x-on:click="setExactAmount" class="btn-secondary btn-sm">Uang pas</button>
                                    <button type="button" x-on:click="setAmount(50000)" class="btn-secondary btn-sm">50.000</button>
                                    <button type="button" x-on:click="setAmount(100000)" class="btn-secondary btn-sm">100.000</button>
                                </div>

                                <div class="mt-3 flex items-baseline justify-between">
                                    <span class="text-sm text-ink-muted">Kembalian</span>
                                    <span class="text-xl font-semibold tabular-nums text-ink" x-text="formatMoney(changeAmount)"></span>
                                </div>
                            </div>
                        </div>

                        <p x-show="paymentStatus === 'unpaid'" class="mt-3 rounded-lg border border-warn/20 bg-warn-50 px-3 py-2 text-sm text-warn">
                            Transaksi dicatat belum lunas. Pelunasan dilakukan dari halaman detail transaksi.
                        </p>

                        <div class="mt-3">
                            <label for="transaction-notes" class="label">Catatan (opsional)</label>
                            <input id="transaction-notes" type="text" maxlength="500" x-model="notes" class="input">
                        </div>

                        <p x-show="errorMessage" x-text="errorMessage" class="mt-3 rounded-lg border border-danger/20 bg-danger-50 px-3 py-2 text-sm text-danger"></p>

                        <button type="button" x-on:click="submitCheckout" x-bind:disabled="!canCheckout"
                            class="btn-primary mt-4 w-full"
                            x-text="submitting ? 'Menyimpan...' : 'Selesaikan transaksi'"></button>
                    </div>
                </section>
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface px-4 py-3 md:hidden"
            x-show="tab === 'items'" x-cloak>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[13px] text-ink-faint">Total</p>
                    <p class="text-xl font-semibold tabular-nums text-ink" x-text="formatMoney(grandTotal)"></p>
                </div>
                <button type="button" x-on:click="tab = 'cart'" x-bind:disabled="cart.length === 0" class="btn-primary">
                    Lanjut bayar
                </button>
            </div>
        </div>

        <div x-show="menuOpen" x-cloak class="fixed inset-0 z-40 flex items-end justify-center bg-ink/50 p-4 sm:items-center" x-on:click.self="menuOpen = false">
            <div class="w-full max-w-md rounded-xl border border-line bg-surface p-5 shadow-card">
                <template x-if="selectedMenu">
                    <div>
                        <h2 class="text-lg font-semibold text-ink" x-text="selectedMenu.name"></h2>
                        <p class="mt-1 text-sm text-ink-muted" x-show="selectedMenu.description" x-text="selectedMenu.description"></p>
                        <p class="mt-1 text-sm text-ink-muted">Pilih varian dan add-on.</p>

                        <div class="mt-4">
                            <p class="label">Varian</p>
                            <div class="mt-2 space-y-2">
                                <template x-for="variant in selectedMenu.variants" :key="variant.id">
                                    <label class="flex items-center justify-between gap-3 rounded-lg border border-line px-3 py-2 text-sm">
                                        <span class="flex items-center gap-2">
                                            <input type="radio" :name="'variant-'+selectedMenu.id" :value="variant.id" x-model.number="menuVariantId" class="size-4 border-line text-brand-600">
                                            <span x-text="variant.name"></span>
                                        </span>
                                        <span class="tabular-nums text-ink-muted" x-text="formatMoney(variant.price)"></span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <div class="mt-4" x-show="selectedMenu.addons.length > 0">
                            <p class="label">Add-on</p>
                            <div class="mt-2 space-y-2">
                                <template x-for="addon in selectedMenu.addons" :key="addon.id">
                                    <label class="flex items-center justify-between gap-3 rounded-lg border border-line px-3 py-2 text-sm">
                                        <span class="flex items-center gap-2">
                                            <input type="checkbox" :checked="menuAddonIds.includes(Number(addon.id))" x-on:change="toggleAddon(addon.id)" class="size-4 rounded border-line text-brand-600">
                                            <span x-text="addon.name"></span>
                                        </span>
                                        <span class="tabular-nums text-ink-muted" x-text="formatMoney(addon.price)"></span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-1">
                                <button type="button" x-on:click="menuQty = Math.max(1, menuQty - 1)" class="btn-secondary btn-sm btn-icon" aria-label="Kurangi jumlah">-</button>
                                <span class="min-w-8 text-center text-sm tabular-nums" x-text="menuQty"></span>
                                <button type="button" x-on:click="menuQty++" class="btn-secondary btn-sm btn-icon" aria-label="Tambah jumlah">+</button>
                            </div>
                            <p class="text-lg font-semibold tabular-nums text-ink" x-text="formatMoney(menuPreviewTotal)"></p>
                        </div>

                        <div class="mt-5 flex justify-end gap-2">
                            <button type="button" x-on:click="menuOpen = false" class="btn-secondary">Batal</button>
                            <button type="button" x-on:click="addMenuToCart" x-bind:disabled="selectedVariant === null" class="btn-primary">Tambahkan</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div x-show="quickOpen" x-cloak class="fixed inset-0 z-40 flex items-end justify-center bg-ink/50 p-4 sm:items-center" x-on:click.self="quickOpen = false">
            <div class="w-full max-w-md rounded-xl border border-line bg-surface p-5 shadow-card">
                <h2 class="text-lg font-semibold text-ink">Tambah customer</h2>
                <p class="mt-1 text-sm text-ink-muted">Nama dan nomor HP wajib diisi. Customer biasa tidak memerlukan foto KTP.</p>

                <form x-on:submit.prevent="submitQuickCustomer" class="mt-4 space-y-3">
                    <div>
                        <label for="quick-name" class="label">Nama</label>
                        <input id="quick-name" type="text" x-model="quickForm.name" required maxlength="150" class="input">
                    </div>

                    <div>
                        <label for="quick-phone" class="label">Nomor HP</label>
                        <input id="quick-phone" type="tel" x-model="quickForm.phone" required maxlength="20" inputmode="tel" placeholder="0812-3456-7890" class="input">
                    </div>

                    <p x-show="quickErrors" x-text="quickErrors" class="text-sm text-danger"></p>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" x-on:click="quickOpen = false" class="btn-secondary">Batal</button>
                        <button type="submit" x-bind:disabled="quickSubmitting" class="btn-primary" x-text="quickSubmitting ? 'Menyimpan...' : 'Simpan customer'"></button>
                    </div>
                </form>
            </div>
        </div>

        <div x-show="successOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4" x-on:click.self="successOpen = false">
            <div class="w-full max-w-md rounded-xl border border-line bg-surface p-5 shadow-card">
                <div class="flex items-start gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                        <x-icon name="check" class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-semibold text-ink">Transaksi berhasil disimpan</h2>
                        <p class="mt-0.5 text-[13px] text-ink-faint">Transaksi sudah tercatat di sistem.</p>
                    </div>
                    <button type="button" x-on:click="successOpen = false" class="btn-ghost btn-sm btn-icon" aria-label="Tutup">
                        <x-icon name="close" class="size-5" />
                    </button>
                </div>

                <template x-if="success">
                    <div class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-ink-muted">Invoice</span>
                            <span class="font-mono text-ink" x-text="success.invoice_no"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-ink-muted">Total</span>
                            <span class="font-semibold tabular-nums text-ink" x-text="formatMoney(success.grand_total)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-ink-muted">Status</span>
                            <span class="font-medium" x-bind:class="success.payment_status === 'unpaid' ? 'text-warn' : 'text-brand-700'"
                                x-text="success.payment_status === 'unpaid' ? 'Belum lunas' : 'Lunas'"></span>
                        </div>
                        <div class="flex justify-between" x-show="Number(success.change_amount) > 0">
                            <span class="text-ink-muted">Kembalian</span>
                            <span class="tabular-nums text-ink" x-text="formatMoney(success.change_amount)"></span>
                        </div>
                        <p x-show="success.gym_pass_issued" class="mt-2 rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-brand-700">
                            Akses gym berlaku hari ini sampai {{ $settings['gym_close_time'] }}.
                        </p>

                        <div x-show="success.receipt" class="mt-3">
                            <div class="mb-2 flex items-center justify-between gap-2 text-[11px] font-semibold uppercase tracking-wider text-ink-faint">
                                <span>Preview struk</span>
                                <span x-text="(success && Number(success.receipt_width) === 32 ? '58 mm' : '80 mm') + ' · Auto-cut'"></span>
                            </div>
                            <div class="receipt-scroll max-h-72 overflow-auto rounded-xl bg-canvas px-3 pb-5 pt-4">
                                <div class="receipt-shell">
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
                    <button type="button" x-on:click="newTransaction" class="btn-primary">Transaksi baru</button>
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

