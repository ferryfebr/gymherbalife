@extends('layouts.app')

@section('title', 'Ubah Menu')

@section('content')
    <div class="mx-auto w-full max-w-3xl">
        <div class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6">
            <h1 class="text-xl font-bold tracking-tight text-ink">Ubah Menu</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ $menu->name }}</p>

            <form method="POST" action="{{ route('admin.menus.update', $menu) }}" class="mt-5">
                @csrf
                @method('PUT')
                @include('admin.menus._form')

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.menus.index') }}"
                        class="rounded-lg border border-line px-4 py-2 text-center text-sm font-medium text-ink hover:bg-canvas">
                        Batal
                    </a>
                    <button type="submit"
                        class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
