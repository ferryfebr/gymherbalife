@extends('layouts.app')

@section('title', 'Ubah Kasir')

@section('content')
    <div class="mx-auto w-full max-w-2xl space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Ubah Kasir</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $cashier->name }} ({{ $cashier->username }})</p>

            <form method="POST" action="{{ route('admin.cashiers.update', $cashier) }}" class="mt-5">
                @csrf
                @method('PUT')
                @include('admin.cashiers._form')

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.cashiers.index') }}"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-center text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Reset Password</h2>
            <p class="mt-1 text-sm text-slate-600">Kasir wajib mengganti password ini saat login berikutnya.</p>

            <form method="POST" action="{{ route('admin.cashiers.reset-password', $cashier) }}" class="mt-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="reset_password" class="block text-sm font-medium text-slate-700">Password baru</label>
                        <input id="reset_password" name="password" type="password" required autocomplete="new-password"
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                        @error('password')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reset_password_confirmation" class="block text-sm font-medium text-slate-700">Ulangi password</label>
                        <input id="reset_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <button type="submit"
                        class="rounded-lg bg-rose-600 px-5 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                        Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
