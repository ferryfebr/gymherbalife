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
                class="btn-secondary">
                Ekspor CSV
            </a>
        </div>

        <form method="GET" action="{{ route('admin.logs.index') }}"
            class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="min-w-0">
                <label for="date_from" class="label">Dari tanggal</label>
                <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}" class="input">
            </div>

            <div class="min-w-0">
                <label for="date_to" class="label">Sampai tanggal</label>
                <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}" class="input">
            </div>

            <div class="min-w-0">
                <label for="user_id" class="label">User</label>
                <select id="user_id" name="user_id" class="input">
                    <option value="">Semua user</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>
                            {{ $user->name }} ({{ $user->username }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0">
                <label for="action" class="label">Aksi</label>
                <select id="action" name="action" class="input">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>
                            {{ \App\Support\ActivityAction::label($action) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-4">
                <button type="submit" class="btn-primary flex-1 sm:flex-none">Terapkan</button>
                <a href="{{ route('admin.logs.index') }}" class="btn-secondary flex-1 sm:flex-none">Reset</a>
            </div>
        </form>

        <div class="table-wrap hidden md:block">
            <table class="table min-w-[900px]">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">User</th>
                        <th scope="col">Aksi</th>
                        <th scope="col">Deskripsi &amp; Detail Perubahan</th>
                        <th scope="col">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($logs as $log)
                        @php $details = \App\Support\ActivityLogDetails::lines($log->meta); @endphp
                        <tr class="align-top">
                            <td class="whitespace-nowrap text-ink-muted">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="text-ink">
                                {{ $log->user?->name ?? 'Sistem' }}
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="rounded-full bg-canvas px-2 py-0.5 text-xs font-medium text-ink">
                                    {{ \App\Support\ActivityAction::label($log->action) }}
                                </span>
                            </td>
                            <td class="text-ink">
                                <p class="font-medium">{{ $log->description }}</p>
                                @if ($details !== [])
                                    <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-sm text-ink-muted">
                                        @foreach ($details as $detail)
                                            <li>{{ $detail }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-ink-faint">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-sm text-ink-faint">
                                Belum ada log untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            @forelse ($logs as $log)
                @php $details = \App\Support\ActivityLogDetails::lines($log->meta); @endphp
                <article class="card p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm text-ink-muted">{{ $log->created_at?->format('d M Y H:i:s') }}</p>
                            <p class="mt-0.5 font-semibold text-ink">{{ $log->user?->name ?? 'Sistem' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-canvas px-2 py-0.5 text-xs font-medium text-ink">
                            {{ \App\Support\ActivityAction::label($log->action) }}
                        </span>
                    </div>
                    <p class="mt-3 text-base font-medium text-ink">{{ $log->description }}</p>
                    @if ($details !== [])
                        <ul class="mt-2 list-inside list-disc space-y-1 rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm text-ink-muted">
                            @foreach ($details as $detail)
                                <li>{{ $detail }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-2 text-xs text-ink-faint">IP: {{ $log->ip_address ?? '-' }}</p>
                </article>
            @empty
                <p class="card p-4 text-sm text-ink-faint">Belum ada log untuk filter ini.</p>
            @endforelse
        </div>

        {{ $logs->links() }}
    </div>
@endsection
