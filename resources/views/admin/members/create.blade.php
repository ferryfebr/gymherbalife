@extends('layouts.app')

@section('header_heading', 'Tambah Member')
@section('title', 'Tambah Member')

@section('content')
    <div class="mx-auto w-full max-w-2xl space-y-4">
        <div>
            <a href="{{ route('admin.members.index') }}" class="text-base font-semibold text-brand-700 hover:text-brand-800">
                &larr; Kembali ke daftar member
            </a>
            <h1 class="mt-2 text-2xl font-bold text-ink">Tambah Member</h1>
            <p class="mt-1 text-base text-ink-muted">Isi nama, nomor HP, dan diskon jika pelanggan adalah member.</p>
        </div>

        <form method="POST" action="{{ route('admin.members.store') }}" enctype="multipart/form-data">
            @csrf
            @include('admin.members._form')

            <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.members.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">Simpan Member</button>
            </div>
        </form>
    </div>
@endsection
