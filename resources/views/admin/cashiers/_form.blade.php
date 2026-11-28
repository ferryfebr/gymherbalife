@php
    $isEdit = $cashier->exists;
    $isActive = old('is_active', $isEdit ? $cashier->is_active : true);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="block text-sm font-medium text-slate-700">Nama</label>
        <input id="name" name="name" type="text" required maxlength="100"
            value="{{ old('name', $cashier->name) }}"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
        @error('name')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="username" class="block text-sm font-medium text-slate-700">Username</label>
        <input id="username" name="username" type="text" required maxlength="50"
            value="{{ old('username', $cashier->username) }}"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
        @error('username')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="email" class="block text-sm font-medium text-slate-700">Email (opsional)</label>
        <input id="email" name="email" type="email" maxlength="255"
            value="{{ old('email', $cashier->email) }}"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
        @error('email')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-slate-700">
            {{ $isEdit ? 'Password baru (opsional)' : 'Password' }}
        </label>
        <input id="password" name="password" type="password" @required(! $isEdit) autocomplete="new-password"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
        <p class="mt-1 text-xs text-slate-500">Minimal 10 karakter. Kasir wajib mengganti saat login.</p>
        @error('password')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Ulangi password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" @required(! $isEdit) autocomplete="new-password"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
    </div>

    <label class="flex items-start gap-2 text-sm text-slate-700 sm:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked((bool) $isActive)
            class="mt-0.5 size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
        <span>Akun aktif dan boleh login</span>
    </label>
</div>
