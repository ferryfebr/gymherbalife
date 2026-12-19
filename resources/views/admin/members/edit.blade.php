@extends('layouts.app')

@section('header_heading', 'Ubah Member')
@section('title', 'Ubah Member')

@section('content')
    <div class="mx-auto w-full max-w-2xl space-y-4">
        <div>
            <a href="{{ route('admin.members.show', $customer) }}" class="text-base font-semibold text-brand-700 hover:text-brand-800">
                &larr; Kembali ke detail member
            </a>
            <h1 class="mt-2 text-2xl font-bold text-ink">Ubah Member</h1>
            <p class="mt-1 text-base text-ink-muted">{{ $customer->name }} &bull; {{ $customer->phoneDisplay() }}</p>
        </div>

        <form method="POST" action="{{ route('admin.members.update', $customer) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.members._form')

            <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.members.show', $customer) }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
@endsection
