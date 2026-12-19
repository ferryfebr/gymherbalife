@extends('layouts.app')

@section('header_heading', 'Tambah Produk')
@section('title', 'Tambah Produk')

@section('content')
    <div class="mx-auto w-full max-w-3xl">
        <div class="mb-4">
            <a href="{{ route('admin.products.index') }}" class="text-base font-semibold text-brand-700 hover:text-brand-800">
                &larr; Kembali ke daftar produk
            </a>
        </div>

        <div class="card p-5 sm:p-6">
            <h1 class="text-2xl font-bold text-ink">Tambah Produk</h1>
            <p class="mt-1 text-base text-ink-muted">Isi nama produk, harga jual, modal (HPP), dan stok awal.</p>

            <form method="POST" action="{{ route('admin.products.store') }}" class="mt-5">
                @csrf
                @include('admin.products._form')

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.products.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>
@endsection
