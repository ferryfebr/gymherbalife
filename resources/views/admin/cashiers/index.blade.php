@extends('layouts.app')

@section('title', 'Akun Kasir')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-ink">Akun kasir</h1>
                <p class="mt-1 text-sm text-ink-muted">Buat, ubah, nonaktifkan, atau ganti password akun kasir.</p>
            </div>
            <a href="{{ route('admin.cashiers.create') }}" class="btn-primary">Tambah kasir</a>
        </div>

        <div class="table-wrap">
            <table class="table min-w-[680px]">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Username</th>
                        <th scope="col">Status</th>
                        <th scope="col">Login terakhir</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($cashiers as $cashier)
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $cashier->name }}</p>
                                <p class="text-xs text-ink-faint">{{ $cashier->email ?? '-' }}</p>
                            </td>
                            <td class="text-ink">{{ $cashier->username }}</td>
                            <td>
                                @if ($cashier->is_active)
                                    <x-badge tone="brand">Aktif</x-badge>
                                @else
                                    <x-badge>Nonaktif</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-ink-muted">{{ $cashier->last_login_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.cashiers.edit', $cashier) }}" class="btn-secondary btn-sm">Ubah</a>
                                    @if ($cashier->is_active)
                                        <form method="POST" action="{{ route('admin.cashiers.destroy', $cashier) }}" onsubmit="return confirm('Nonaktifkan akun kasir ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger btn-sm">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-sm text-ink-muted">Belum ada akun kasir.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $cashiers->links() }}
    </div>
@endsection
