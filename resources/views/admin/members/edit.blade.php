@extends('layouts.app')

@section('title', 'Ubah Member')

@section('content')
    <div class="mx-auto w-full max-w-2xl space-y-4">
        <div>
            <h1 class="text-xl font-semibold text-ink sm:text-2xl">Ubah member</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ $customer->name }}  -  {{ $customer->phoneDisplay() }}</p>
        </div>

        <form method="POST" action="{{ route('admin.members.update', $customer) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.members._form')

            <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.members.show', $customer) }}"
                    class="min-h-11 rounded-md border border-line px-4 py-2 text-center text-sm font-medium text-ink hover:bg-canvas">
                    Batal
                </a>
                <button type="submit"
                    class="min-h-11 rounded-md bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                    Simpan perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
