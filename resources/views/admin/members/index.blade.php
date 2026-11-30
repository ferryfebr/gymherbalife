@extends('layouts.app')

@section('title', 'Member')

@section('content')
    @php
        $activeTier = $filters['tier'] ?? null;
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-ink sm:text-2xl">Member</h1>
                <p class="mt-1 text-sm text-ink-muted">Data customer dan member berjenjang.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.export', array_merge(['type' => 'members'], request()->query())) }}"
                    class="min-h-11 rounded-md border border-line px-4 py-2 text-center text-sm font-medium text-ink hover:bg-canvas">
                    Ekspor CSV
                </a>
                <form method="POST" action="{{ route('admin.members.reevaluate') }}"
                    onsubmit="return confirm('Evaluasi ulang tier semua customer? Tier hanya dapat naik.')">
                    @csrf
                    <button type="submit"
                        class="min-h-11 rounded-md border border-line px-4 py-2 text-sm font-medium text-ink hover:bg-canvas">
                        Evaluasi tier
                    </button>
                </form>
                <a href="{{ route('admin.members.create') }}"
                    class="min-h-11 rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                    Tambah member
                </a>
            </div>
        </div>

        <div class="overflow-x-auto border-b border-line">
            <nav class="flex min-w-max gap-5 text-sm">
                <a href="{{ route('admin.members.index', array_filter(['q' => $filters['q'] ?? null])) }}"
                    class="border-b-2 pb-2 {{ $activeTier === null ? 'border-brand-700 font-semibold text-ink' : 'border-transparent text-ink-muted' }}">
                    Semua <span class="text-ink-faint">({{ $allCount }})</span>
                </a>
                @foreach ($tiers as $tier)
                    <a href="{{ route('admin.members.index', array_filter(['tier' => $tier->id, 'q' => $filters['q'] ?? null])) }}"
                        class="border-b-2 pb-2 {{ (string) $activeTier === (string) $tier->id ? 'border-brand-700 font-semibold text-ink' : 'border-transparent text-ink-muted' }}">
                        {{ $tier->name }} <span class="text-ink-faint">({{ $tier->members_count }})</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <form method="GET" action="{{ route('admin.members.index') }}" class="flex flex-col gap-2 sm:flex-row">
            @if ($activeTier)
                <input type="hidden" name="tier" value="{{ $activeTier }}">
            @endif
            <div class="flex-1">
                <label for="q" class="block text-sm font-medium text-ink">Cari nama atau nomor HP</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" inputmode="search"
                    class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit"
                    class="min-h-11 rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                    Cari
                </button>
                <a href="{{ route('admin.members.index') }}"
                    class="min-h-11 rounded-md border border-line px-4 py-2 text-sm font-medium text-ink hover:bg-canvas">
                    Reset
                </a>
            </div>
        </form>

        <p class="text-sm text-ink-muted">
            @if ($members->total() > 0)
                Menampilkan {{ $members->firstItem() }}–{{ $members->lastItem() }} dari {{ $members->total() }} customer
            @else
                Tidak ada customer pada filter ini.
            @endif
        </p>

        <div class="hidden overflow-x-auto rounded-xl border border-line bg-surface sm:block">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="text-left text-[13px] font-medium text-ink-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Nama</th>
                        <th scope="col" class="px-4 py-3">Nomor HP</th>
                        <th scope="col" class="px-4 py-3">Tier</th>
                        <th scope="col" class="px-4 py-3 text-right">Total belanja</th>
                        <th scope="col" class="px-4 py-3">Sejak</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($members as $member)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-9 shrink-0 items-center justify-center rounded-md border border-line bg-canvas text-xs font-semibold text-ink-muted">
                                        {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                                    </div>
                                    <a href="{{ route('admin.members.show', $member) }}" class="font-medium text-ink hover:text-brand-700">
                                        {{ $member->name }}
                                    </a>
                                    @if (($member->unpaid_total ?? 0) > 0)
                                        <span class="rounded-md bg-warn-50 px-2 py-0.5 text-xs font-medium text-warn">
                                            Belum bayar <x-money :value="$member->unpaid_total" />
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-ink-muted">{{ $member->phoneDisplay() }}</p>
                                @if ($member->ktp_photo_path === null)
                                    <p class="text-[13px] text-ink-faint">KTP belum ada</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($member->memberTier)
                                    <x-badge tone="brand">{{ $member->memberTier->name }}</x-badge>
                                @else
                                    <span class="text-ink-faint">Non-member</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">
                                <x-money :value="$member->lifetime_spend" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-ink-muted">
                                {{ $member->member_since?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="https://wa.me/{{ $member->phone }}" target="_blank" rel="noopener noreferrer"
                                    class="text-sm font-medium text-brand-700 hover:text-brand-800">
                                    WhatsApp
                                </a>
                                <a href="{{ route('admin.members.show', $member) }}"
                                    class="ml-3 text-sm font-medium text-ink hover:text-brand-700">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-sm text-ink-muted">
                                Belum ada customer. Tambah customer untuk mulai mencatat spend.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="space-y-3 sm:hidden">
            @forelse ($members as $member)
                <div class="rounded-xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-md border border-line bg-canvas text-sm font-semibold text-ink-muted">
                                {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                            </div>
                            <div>
                                <a href="{{ route('admin.members.show', $member) }}" class="font-semibold text-ink">
                                    {{ $member->name }}
                                </a>
                                @if (($member->unpaid_total ?? 0) > 0)
                                    <span class="mt-1 block rounded-md bg-warn-50 px-2 py-0.5 text-xs font-medium text-warn">
                                        Belum bayar <x-money :value="$member->unpaid_total" />
                                    </span>
                                @endif
                                <p class="mt-0.5 text-sm text-ink-muted">{{ $member->phoneDisplay() }}</p>
                                @if ($member->ktp_photo_path === null)
                                    <p class="text-[13px] text-ink-faint">KTP belum ada</p>
                                @endif
                            </div>
                        </div>
                        @if ($member->memberTier)
                            <x-badge tone="brand">{{ $member->memberTier->name }}</x-badge>
                        @else
                            <span class="text-sm text-ink-faint">Non-member</span>
                        @endif
                    </div>

                    <div class="mt-3 flex items-center justify-between text-sm">
                        <span class="text-ink-muted">Total belanja</span>
                        <span class="font-semibold tabular-nums text-ink">
                            <x-money :value="$member->lifetime_spend" />
                        </span>
                    </div>

                    <div class="mt-3 flex gap-4">
                        <a href="https://wa.me/{{ $member->phone }}" target="_blank" rel="noopener noreferrer"
                            class="text-sm font-medium text-brand-700">
                            WhatsApp
                        </a>
                        <a href="{{ route('admin.members.show', $member) }}" class="text-sm font-medium text-ink">
                            Detail
                        </a>
                    </div>
                </div>
            @empty
                <p class="rounded-xl border border-line bg-surface p-4 text-sm text-ink-muted">
                    Belum ada customer. Tambah customer untuk mulai mencatat spend.
                </p>
            @endforelse
        </div>

        {{ $members->links() }}
    </div>
@endsection
