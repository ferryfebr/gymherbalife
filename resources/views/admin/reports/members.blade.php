@extends('layouts.app')

@section('header_heading', 'Laporan member')

@section('title', 'Laporan Member')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-ink sm:text-2xl">Daftar member</h1>
                <p class="mt-1 text-sm text-ink-muted">Data customer dan akumulasi belanja.</p>
            </div>
            <a href="{{ route('admin.export', array_merge(['type' => 'members'], request()->query())) }}"
                class="min-h-11 rounded-md border border-line px-4 py-2 text-center text-sm font-medium text-ink hover:bg-canvas">
                Ekspor CSV
            </a>
        </div>

        <form method="GET" action="{{ route('admin.reports.members') }}" class="grid gap-3 rounded-xl border border-line bg-surface p-4 sm:grid-cols-3 sm:items-end">
            <div class="sm:col-span-2">
                <label for="q" class="block text-sm font-medium text-ink">Cari nama atau HP</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}"
                    class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
            </div>
            <div>
                <label for="tier" class="block text-sm font-medium text-ink">Tier</label>
                <select id="tier" name="tier"
                    class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                    <option value="">Semua tier</option>
                    @foreach ($tiers as $tier)
                        <option value="{{ $tier->id }}" @selected((string) ($filters['tier'] ?? '') === (string) $tier->id)>
                            {{ $tier->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <button type="submit"
                    class="min-h-11 rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                    Terapkan
                </button>
                <a href="{{ route('admin.reports.members') }}"
                    class="ml-2 inline-flex min-h-11 items-center rounded-md border border-line px-4 text-sm font-medium text-ink hover:bg-canvas">
                    Reset
                </a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-line bg-surface">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="text-left text-[13px] font-medium text-ink-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Nama</th>
                        <th scope="col" class="px-4 py-3">Nomor HP</th>
                        <th scope="col" class="px-4 py-3">Tier</th>
                        <th scope="col" class="px-4 py-3 text-right">Total belanja</th>
                        <th scope="col" class="px-4 py-3">Sejak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($members as $member)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink">{{ $member->name }}</td>
                            <td class="px-4 py-3 text-ink-muted">{{ $member->phoneDisplay() }}</td>
                            <td class="px-4 py-3">
                                @if ($member->memberTier)
                                    <x-badge tone="brand">{{ $member->memberTier->name }}</x-badge>
                                @else
                                    <span class="text-ink-faint">Non-member</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-ink"><x-money :value="$member->lifetime_spend" /></td>
                            <td class="px-4 py-3 text-ink-muted">{{ $member->member_since?->format('d M Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-sm text-ink-muted">Belum ada member.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $members->links() }}
    </div>
@endsection
