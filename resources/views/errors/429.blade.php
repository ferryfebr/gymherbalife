@extends('layouts.app')

@section('title', 'Terlalu banyak permintaan')

@section('content')
    <div class="mx-auto max-w-lg rounded-xl border border-line bg-surface p-6 text-center">
        <p class="text-sm font-medium text-warn">429</p>
        <h1 class="mt-2 text-xl font-semibold text-ink">Terlalu banyak permintaan</h1>
        <p class="mt-2 text-sm text-ink-muted">Tunggu sebentar lalu coba lagi.</p>
        <a href="{{ route('home') }}"
            class="mt-5 inline-flex min-h-11 items-center rounded-md bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800">
            Kembali
        </a>
    </div>
@endsection
