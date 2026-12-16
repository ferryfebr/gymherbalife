@php
    $isEdit = $cashier->exists;
    $isActive = old('is_active', $isEdit ? $cashier->is_active : true);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="label">Nama</label>
        <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $cashier->name) }}" class="input">
        @error('name')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="username" class="label">Username</label>
        <input id="username" name="username" type="text" required maxlength="50" value="{{ old('username', $cashier->username) }}" class="input">
        @error('username')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="email" class="label">Email (opsional)</label>
        <input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $cashier->email) }}" class="input">
        @error('email')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="label">{{ $isEdit ? 'Password baru (opsional)' : 'Password' }}</label>
        <input id="password" name="password" type="password" @required(! $isEdit) autocomplete="new-password" class="input">
        <p class="mt-1 text-xs text-ink-faint">Minimal 10 karakter. Kasir dapat langsung login dengan password ini.</p>
        @error('password')
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="label">Ulangi password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" @required(! $isEdit) autocomplete="new-password" class="input">
    </div>

    <label class="flex items-start gap-2 text-sm text-ink sm:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked((bool) $isActive) class="mt-0.5 size-4 rounded border-line text-brand-600">
        <span>Akun aktif dan boleh login</span>
    </label>
</div>
