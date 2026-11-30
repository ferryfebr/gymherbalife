@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
    <div class="mx-auto w-full max-w-3xl">
        <div class="card p-5 sm:p-6">
            <h1 class="text-xl font-semibold text-ink">Tambah produk</h1>
            <p class="mt-1 text-sm text-ink-muted">Isi HPP, harga jual, dan stok awal.</p>

            <form method="POST" action="{{ route('admin.products.store') }}" class="mt-5">
                @csrf
                @include('admin.products._form')

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.products.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan produk</button>
                </div>
            </form>
        </div>
    </div>
@endsection
