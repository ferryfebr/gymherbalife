@extends('layouts.auth')

@section('title', 'Ganti Password')

@section('content')
    <div class="rounded-2xl border border-line bg-surface p-6 shadow-sm">
        <h1 class="text-xl font-semibold text-ink">Ganti password</h1>
        <p class="mt-1 text-sm text-ink-muted">
            @if (auth()->user()->isOwner())
                Minimal 12 karakter.
            @else
                Minimal 10 karakter.
            @endif
        </p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="label">Password saat ini</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input">
                @error('current_password')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label">Password baru</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                @error('password')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="label">Ulangi password baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>

            <button type="submit" class="btn-primary w-full">Simpan password</button>
        </form>
    </div>
@endsection
