@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Log Aktivitas</h1>
                <p class="mt-1 text-sm text-ink-muted">Log tidak dapat diubah atau dihapus dari aplikasi.</p>
            </div>
            <a href="{{ route('admin.export', array_merge(['type' => 'activity-logs'], request()->query())) }}"
                class="min-h-11 rounded-md border border-line px-4 py-2 text-center text-sm font-medium text-ink hover:bg-canvas">
                Ekspor CSV
            </a>
        </div>

        <form method="GET" action="{{ route('admin.logs.index') }}"
            class="grid gap-3 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="date_from" class="block text-sm font-medium text-ink">Dari tanggal</label>
                <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}"
                    class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </div>

            <div>
                <label for="date_to" class="block text-sm font-medium text-ink">Sampai tanggal</label>
                <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}"
                    class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </div>

            <div>
                <label for="user_id" class="block text-sm font-medium text-ink">User</label>
                <select id="user_id" name="user_id"
                    class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <option value="">Semua user</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>
                            {{ $user->name }} ({{ $user->username }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="action" class="block text-sm font-medium text-ink">Aksi</label>
                <select id="action" name="action"
                    class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>
                            {{ \App\Support\ActivityAction::label($action) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
                <button type="submit"
                    class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                    Terapkan
                </button>
                <a href="{{ route('admin.logs.index') }}"
                    class="rounded-lg border border-line px-4 py-2 text-sm font-medium text-ink hover:bg-canvas">
                    Reset
                </a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-line bg-surface shadow-sm">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="bg-canvas text-left text-xs font-semibold uppercase tracking-wide text-ink-faint">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-4 py-3 text-ink-muted">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-3 text-ink">
                                {{ $log->user?->name ?? 'Sistem' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="rounded-full bg-canvas px-2 py-0.5 text-xs font-medium text-ink">
                                    {{ \App\Support\ActivityAction::label($log->action) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-ink">
                                <p>{{ $log->description }}</p>

                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-ink-faint">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-sm text-ink-faint">
                                Belum ada log untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $logs->links() }}
    </div>
@endsection

