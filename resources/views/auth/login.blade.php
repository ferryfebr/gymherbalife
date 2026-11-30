@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="rounded-2xl border border-line bg-surface p-6 shadow-sm">
        <div class="mb-5 flex items-center gap-3">
            <span class="flex size-11 items-center justify-center rounded-xl bg-brand-100 text-sm font-bold text-brand-700">HF</span>
            <div>
                <h1 class="text-xl font-semibold text-ink">{{ config('app.name') }}</h1>
                <p class="text-sm text-ink-muted">Masuk untuk melanjutkan.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="username" class="label">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" class="input">
                @error('username')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
                @error('password')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-primary w-full">Masuk</button>
        </form>
    </div>
@endsection
