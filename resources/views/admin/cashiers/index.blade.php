@extends('layouts.app')

@section('title', 'Akun Kasir')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Akun Kasir</h1>
                <p class="mt-1 text-sm text-slate-600">Buat, ubah, nonaktifkan, atau reset password akun kasir.</p>
            </div>
            <a href="{{ route('admin.cashiers.create') }}"
                class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                Tambah Kasir
            </a>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Login terakhir</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cashiers as $cashier)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ $cashier->name }}</p>
                                <p class="text-xs text-slate-500">{{ $cashier->email ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $cashier->username }}</td>
                            <td class="px-4 py-3">
                                @if ($cashier->is_active)
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $cashier->last_login_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('admin.cashiers.edit', $cashier) }}"
                                    class="text-sm font-medium text-emerald-700 hover:text-emerald-800">
                                    Ubah
                                </a>
                                @if ($cashier->is_active)
                                    <form method="POST" action="{{ route('admin.cashiers.destroy', $cashier) }}"
                                        class="ml-3 inline" onsubmit="return confirm('Nonaktifkan akun kasir ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-700">
                                            Nonaktifkan
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-sm text-slate-500">
                                Belum ada akun kasir.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $cashiers->links() }}
    </div>
@endsection
