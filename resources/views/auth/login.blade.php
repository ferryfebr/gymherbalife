@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="rounded-2xl border border-line bg-surface p-6 shadow-card sm:p-7">
        <div class="mb-5 flex items-center gap-3">
            <span class="flex size-12 items-center justify-center rounded-xl bg-brand-100 text-base font-bold text-brand-700">HF</span>
            <div>
                <h1 class="text-xl font-bold text-ink">{{ config('app.name') }}</h1>
                <p class="text-base text-ink-muted">Silakan masuk untuk mulai memakai aplikasi.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="username" class="label">Nama Pengguna</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" class="input" placeholder="Contoh: owner">
                @error('username')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
                @error('password')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-primary min-h-13 w-full text-lg">Masuk</button>
        </form>
    </div>
@endsection
