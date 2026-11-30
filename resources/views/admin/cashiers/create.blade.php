@extends('layouts.app')

@section('title', 'Tambah Kasir')

@section('content')
    <div class="mx-auto w-full max-w-2xl">
        <div class="card p-5 sm:p-6">
            <h1 class="text-xl font-semibold text-ink">Tambah kasir</h1>
            <p class="mt-1 text-sm text-ink-muted">Akun kasir hanya bisa dibuat oleh owner.</p>

            <form method="POST" action="{{ route('admin.cashiers.store') }}" class="mt-5">
                @csrf
                @include('admin.cashiers._form')

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.cashiers.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan kasir</button>
                </div>
            </form>
        </div>
    </div>
@endsection
