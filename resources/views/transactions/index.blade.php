@extends('layouts.app')

@section('header_heading', 'Riwayat Transaksi')

@section('title', 'Riwayat Transaksi')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-ink">Riwayat Transaksi</h1>
                <p class="mt-1 text-sm text-ink-muted">
                    {{ number_format($totalCount, 0, ',', '.') }} transaksi
                    @if (auth()->user()->isOwner())
                        -  omzet <span class="font-medium tabular-nums text-ink"><x-money :value="$totalAmount" /></span>
                    @endif
                     -  belum lunas <span class="font-medium tabular-nums text-warn"><x-money :value="$unpaidTotal" /></span>
                </p>
                <p class="mt-1 text-[13px] text-ink-faint">
                    Transaksi belum lunas sudah tercatat di omset dan sudah dihitung dalam laba bersih.
                </p>
            </div>

            @if (auth()->user()->isOwner())
                <a href="{{ route('admin.export', array_merge(['type' => 'transactions'], request()->query())) }}" class="btn-secondary">Ekspor CSV</a>
            @endif
        </div>

        <x-date-range-filter :action="route('transactions.index')" :from="$dateFrom" :to="$dateTo" :preset="$preset">
            <div>
                <label for="q" class="label">Cari invoice, nama, atau HP</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input">
            </div>

            <div>
                <label for="payment_method" class="label">Metode bayar</label>
                <select id="payment_method" name="payment_method" class="input">
                    <option value="">Semua metode</option>
                    @foreach (\App\Enums\PaymentMethod::cases() as $method)
                        <option value="{{ $method->value }}" @selected(($filters['payment_method'] ?? '') === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="payment_status" class="label">Status bayar</label>
                <select id="payment_status" name="payment_status" class="input">
                    <option value="">Semua status</option>
                    @foreach (\App\Enums\PaymentStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['payment_status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="label">Status transaksi</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    @foreach (\App\Enums\TransactionStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="customer_type" class="label">Jenis customer</label>
                <select id="customer_type" name="customer_type" class="input">
                    <option value="">Semua customer</option>
                    <option value="member" @selected(($filters['customer_type'] ?? '') === 'member')>Member</option>
                    <option value="general" @selected(($filters['customer_type'] ?? '') === 'general')>Tanpa customer</option>
                </select>
            </div>

            @if (auth()->user()->isOwner())
                <div>
                    <label for="cashier_id" class="label">Kasir</label>
                    <select id="cashier_id" name="cashier_id" class="input">
                        <option value="">Semua kasir</option>
                        @foreach ($cashiers as $cashier)
                            <option value="{{ $cashier->id }}" @selected((string) ($filters['cashier_id'] ?? '') === (string) $cashier->id)>{{ $cashier->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <label class="flex min-h-11 items-center gap-2 text-sm text-ink">
                <input type="hidden" name="gym_pass_today" value="0">
                <input type="checkbox" name="gym_pass_today" value="1" @checked(request()->boolean('gym_pass_today')) class="size-4 rounded border-line text-brand-600">
                Hanya pass gym aktif hari ini
            </label>
        </x-date-range-filter>

        <div class="hidden md:block">
            <div class="table-wrap">
                <table class="table min-w-[860px]">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Invoice</th>
                            <th scope="col">Customer</th>
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col">Pembayaran</th>
                            <th scope="col">Pass gym</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($transactions as $transaction)
                            @php $pass = $transaction->gymPass; @endphp
                            <tr>
                                <td class="whitespace-nowrap text-ink-muted">{{ $transaction->paid_at?->format('d M Y H:i') }}</td>
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('transactions.show', $transaction) }}" class="font-mono text-[13px] font-medium text-brand-700">{{ $transaction->invoice_no }}</a>
                                </td>
                                <td>
                                    <p class="font-medium text-ink">{{ $transaction->customer_label ?? 'Umum' }}</p>
                                    @if ($transaction->memberTier)
                                        <x-badge tone="brand" class="mt-1">{{ $transaction->memberTier->discountLabel() }}</x-badge>
                                    @elseif ($transaction->customer_id === null)
                                        <p class="text-sm text-ink-faint">Tanpa pelanggan</p>
                                    @else
                                        <p class="text-sm text-ink-faint">Tanpa diskon</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink"><x-money :value="$transaction->grand_total" /></td>
                                <td class="whitespace-nowrap">
                                    <p class="text-ink">{{ $transaction->payment_method?->label() ?? '-' }}</p>
                                    @if ($transaction->isUnpaid())
                                        <x-badge tone="warn" class="mt-1">Belum lunas</x-badge>
                                    @else
                                        <x-badge tone="brand" class="mt-1">Lunas</x-badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($pass === null)
                                        <span class="text-ink-faint">-</span>
                                    @elseif ($pass->status === \App\Enums\GymPassStatus::Void)
                                        <x-badge tone="danger">Pass batal</x-badge>
                                    @elseif ($pass->isActiveNow())
                                        <x-badge tone="brand">Pass {{ $pass->durationLabel() }} aktif</x-badge>
                                    @else
                                        <x-badge>Pass {{ $pass->durationLabel() }} berakhir</x-badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($transaction->isVoid())
                                        <x-badge tone="danger">Batal</x-badge>
                                    @else
                                        <x-badge>Selesai</x-badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    <a href="{{ route('transactions.show', $transaction) }}" class="btn-secondary btn-sm">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-6 text-center text-sm text-ink-muted">Belum ada transaksi pada rentang ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-3 md:hidden">
            @forelse ($transactions as $transaction)
                <a href="{{ route('transactions.show', $transaction) }}" class="card card-hover block p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-mono text-[13px] font-medium text-brand-700">{{ $transaction->invoice_no }}</p>
                            <p class="mt-0.5 text-sm text-ink-muted">{{ $transaction->paid_at?->format('d M Y H:i') }}</p>
                            <p class="mt-1 font-medium text-ink">{{ $transaction->customer_label ?? 'Umum' }}</p>
                        </div>
                        @if ($transaction->isVoid())
                            <x-badge tone="danger">Batal</x-badge>
                        @else
                            <x-badge>Selesai</x-badge>
                        @endif
                    </div>
                    <div class="mt-3 flex items-end justify-between rounded-lg border border-line bg-canvas px-3 py-2">
                        <div class="flex flex-wrap gap-1">
                            <x-badge>{{ $transaction->payment_method?->label() ?? '-' }}</x-badge>
                            @if ($transaction->isUnpaid())
                                <x-badge tone="warn">Belum lunas</x-badge>
                            @else
                                <x-badge tone="brand">Lunas</x-badge>
                            @endif
                            @if ($transaction->gymPass?->status === \App\Enums\GymPassStatus::Void)
                                <x-badge tone="danger">Pass batal</x-badge>
                            @elseif ($transaction->gymPass?->isActiveNow())
                                <x-badge tone="brand">Pass {{ $transaction->gymPass->durationLabel() }} aktif</x-badge>
                            @elseif ($transaction->gymPass)
                                <x-badge>Pass {{ $transaction->gymPass->durationLabel() }} berakhir</x-badge>
                            @endif
                        </div>
                        <span class="font-semibold tabular-nums text-ink"><x-money :value="$transaction->grand_total" /></span>
                    </div>
                </a>
            @empty
                <p class="card p-4 text-sm text-ink-muted">Belum ada transaksi pada rentang ini.</p>
            @endforelse
        </div>

        {{ $transactions->links() }}
    </div>
@endsection
