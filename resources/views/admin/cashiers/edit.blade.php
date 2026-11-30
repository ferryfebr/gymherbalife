@extends('layouts.app')

@section('title', 'Ubah Kasir')

@section('content')
    <div class="mx-auto w-full max-w-2xl">
        <div class="card p-5 sm:p-6">
            <h1 class="text-xl font-semibold text-ink">Ubah kasir</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ $cashier->name }} ({{ $cashier->username }})</p>

            <form method="POST" action="{{ route('admin.cashiers.update', $cashier) }}" class="mt-5">
                @csrf
                @method('PUT')
                @include('admin.cashiers._form')

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.cashiers.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
