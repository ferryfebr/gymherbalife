@extends('layouts.app')

@section('header_heading', 'Member')
@section('title', 'Member')

@section('content')
    @php
        $activeTier = $filters['tier'] ?? null;
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">Member</h1>
                <p class="mt-1 text-base text-ink-muted">Data pelanggan, total belanja, dan diskon member.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.export', array_merge(['type' => 'members'], request()->query())) }}"
                    class="btn-secondary">
                    <x-icon name="chart" class="size-4" />
                    Ekspor CSV
                </a>
                <a href="{{ route('admin.members.create') }}" class="btn-primary">
                    <x-icon name="member" class="size-4" />
                    Tambah Member
                </a>
            </div>
        </div>

        <div class="overflow-x-auto border-b border-line">
            <nav class="flex min-w-max gap-5 text-base">
                <a href="{{ route('admin.members.index', array_filter(['q' => $filters['q'] ?? null])) }}"
                    class="border-b-2 pb-2.5 {{ $activeTier === null ? 'border-brand-700 font-semibold text-ink' : 'border-transparent text-ink-muted' }}">
                    Semua <span class="text-ink-faint">({{ $allCount }})</span>
                </a>
                @foreach ($tiers as $tier)
                    <a href="{{ route('admin.members.index', array_filter(['tier' => $tier->id, 'q' => $filters['q'] ?? null])) }}"
                        class="border-b-2 pb-2.5 {{ (string) $activeTier === (string) $tier->id ? 'border-brand-700 font-semibold text-ink' : 'border-transparent text-ink-muted' }}">
                        {{ $tier->discountLabel() }} <span class="text-ink-faint">({{ $tier->members_count }})</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <form method="GET" action="{{ route('admin.members.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            @if ($activeTier)
                <input type="hidden" name="tier" value="{{ $activeTier }}">
            @endif
            <div class="min-w-0 flex-1">
                <label for="q" class="label">Cari nama atau nomor HP</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" inputmode="search" class="input" placeholder="Ketik nama atau nomor HP">
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="btn-secondary flex-1 sm:flex-none">
                    <x-icon name="search" class="size-4" />
                    Cari
                </button>
                <a href="{{ route('admin.members.index') }}" class="btn-secondary flex-1 sm:flex-none">Reset</a>
            </div>
        </form>

        <p class="text-base text-ink-muted">
            @if ($members->total() > 0)
                Menampilkan {{ $members->firstItem() }}–{{ $members->lastItem() }} dari {{ $members->total() }} pelanggan
            @else
                Tidak ada pelanggan pada filter ini.
            @endif
        </p>

        <div class="hidden sm:block">
            <div class="table-wrap">
            <table class="table min-w-[780px]">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Nomor HP</th>
                        <th scope="col">Diskon</th>
                        <th scope="col" class="text-right">Total Belanja</th>
                        <th scope="col">Sejak</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($members as $member)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-line bg-canvas text-sm font-semibold text-ink-muted">
                                        {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.members.show', $member) }}" class="font-semibold text-ink hover:text-brand-700">
                                            {{ $member->name }}
                                        </a>
                                        @if (($member->unpaid_total ?? 0) > 0)
                                            <span class="mt-1 block w-fit rounded-lg border border-warn/20 bg-warn-50 px-2 py-0.5 text-sm font-medium text-warn">
                                                Belum bayar <x-money :value="$member->unpaid_total" />
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="text-ink-muted">{{ $member->phoneDisplay() }}</p>
                                @if ($member->is_member && $member->ktp_photo_path === null)
                                    <p class="text-sm text-ink-faint">KTP belum ada</p>
                                @endif
                            </td>
                            <td>
                                @if ($member->memberTier)
                                    <x-badge tone="brand">{{ $member->memberTier->discountLabel() }}</x-badge>
                                @else
                                    <span class="text-ink-faint">Tanpa diskon</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink">
                                <x-money :value="$member->lifetime_spend" />
                            </td>
                            <td class="whitespace-nowrap text-ink-muted">
                                {{ $member->member_since?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="https://wa.me/{{ $member->phone }}" target="_blank" rel="noopener noreferrer"
                                        class="btn-secondary btn-sm">
                                        WhatsApp
                                    </a>
                                    <a href="{{ route('admin.members.show', $member) }}" class="btn-primary btn-sm">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-base text-ink-muted">
                                Belum ada pelanggan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>

        <div class="space-y-3 sm:hidden">
            @forelse ($members as $member)
                <div class="card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-line bg-canvas text-base font-semibold text-ink-muted">
                                {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                            </div>
                            <div>
                                <a href="{{ route('admin.members.show', $member) }}" class="text-base font-semibold text-ink">
                                    {{ $member->name }}
                                </a>
                                @if (($member->unpaid_total ?? 0) > 0)
                                    <span class="mt-1 block w-fit rounded-lg border border-warn/20 bg-warn-50 px-2 py-0.5 text-sm font-medium text-warn">
                                        Belum bayar <x-money :value="$member->unpaid_total" />
                                    </span>
                                @endif
                                <p class="mt-0.5 text-sm text-ink-muted">{{ $member->phoneDisplay() }}</p>
                                @if ($member->is_member && $member->ktp_photo_path === null)
                                    <p class="text-sm text-ink-faint">KTP belum ada</p>
                                @endif
                            </div>
                        </div>
                        @if ($member->memberTier)
                            <x-badge tone="brand">{{ $member->memberTier->discountLabel() }}</x-badge>
                        @else
                            <span class="text-sm text-ink-faint">Tanpa diskon</span>
                        @endif
                    </div>

                    <div class="mt-3 flex items-center justify-between rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-base">
                        <span class="text-ink-muted">Total belanja</span>
                        <span class="font-semibold tabular-nums text-ink">
                            <x-money :value="$member->lifetime_spend" />
                        </span>
                    </div>

                    <div class="mt-3 flex gap-2">
                        <a href="https://wa.me/{{ $member->phone }}" target="_blank" rel="noopener noreferrer"
                            class="btn-secondary btn-sm flex-1">
                            WhatsApp
                        </a>
                        <a href="{{ route('admin.members.show', $member) }}" class="btn-primary btn-sm flex-1">
                            Detail
                        </a>
                    </div>
                </div>
            @empty
                <p class="card p-4 text-base text-ink-muted">
                    Belum ada pelanggan.
                </p>
            @endforelse
        </div>

        {{ $members->links() }}
    </div>
@endsection
