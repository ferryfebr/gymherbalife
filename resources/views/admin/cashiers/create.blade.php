@extends('layouts.app')

@section('title', 'Tambah Kasir')

@section('content')
    <div class="mx-auto w-full max-w-2xl">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Tambah Kasir</h1>
            <p class="mt-1 text-sm text-slate-600">Akun kasir hanya bisa dibuat oleh owner.</p>

            <form method="POST" action="{{ route('admin.cashiers.store') }}" class="mt-5">
                @csrf
                @include('admin.cashiers._form')

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.cashiers.index') }}"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-center text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        Simpan Kasir
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
