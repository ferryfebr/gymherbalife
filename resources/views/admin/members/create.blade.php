@extends('layouts.app')

@section('title', 'Tambah Member')

@section('content')
    <div class="mx-auto w-full max-w-2xl space-y-4">
        <div>
            <a href="{{ route('admin.members.index') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">
                Kembali ke daftar member
            </a>
            <h1 class="mt-2 text-xl font-semibold text-ink sm:text-2xl">Tambah member</h1>
            <p class="mt-1 text-sm text-ink-muted">Simpan identitas customer dan data membership bila ada.</p>
        </div>

        <form method="POST" action="{{ route('admin.members.store') }}" enctype="multipart/form-data">
            @csrf
            @include('admin.members._form')

            <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.members.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">Simpan member</button>
            </div>
        </form>
    </div>
@endsection
