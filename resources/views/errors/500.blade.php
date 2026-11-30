@extends('layouts.app')

@section('title', 'Kesalahan server')

@section('content')
    <div class="mx-auto max-w-lg rounded-xl border border-line bg-surface p-6 text-center">
        <p class="text-sm font-medium text-danger">500</p>
        <h1 class="mt-2 text-xl font-semibold text-ink">Terjadi kesalahan</h1>
        <p class="mt-2 text-sm text-ink-muted">
            Permintaan tidak dapat diproses. Coba lagi. Jika berulang, hubungi owner.
        </p>
        <a href="{{ route('home') }}"
            class="mt-5 inline-flex min-h-11 items-center rounded-md bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">
            Kembali
        </a>
    </div>
@endsection
