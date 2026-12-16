@extends('layouts.app')

@section('title', 'Tambah Menu')

@section('content')
    <div class="mx-auto w-full max-w-3xl">
        <div class="card p-5 sm:p-6">
            <h1 class="text-xl font-semibold text-ink">Tambah menu</h1>
            <p class="mt-1 text-sm text-ink-muted">Atur varian dan add-on beserta harganya.</p>

            <form method="POST" action="{{ route('admin.menus.store') }}" class="mt-5">
                @csrf
                @include('admin.menus._form')

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.menus.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan menu</button>
                </div>
            </form>
        </div>
    </div>
@endsection
