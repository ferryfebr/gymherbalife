@php
    $isEdit = $customer->exists;
    $currentTierId = old('member_tier_id', $customer->member_tier_id);
@endphp

<div class="space-y-5" x-data="{ tier: '{{ $currentTierId ?? '' }}' }">
    <section class="card p-5">
        <div class="flex items-center gap-2.5">
            <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-icon name="member" class="size-5" />
            </span>
            <h2 class="section-title">Data Pelanggan</h2>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="label">Nama Lengkap</label>
                <input id="name" name="name" type="text" required maxlength="150"
                    value="{{ old('name', $customer->name) }}" class="input">
                @error('name')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="label">Nomor HP</label>
                <input id="phone" name="phone" type="tel" required maxlength="20" inputmode="tel"
                    value="{{ old('phone', $isEdit ? $customer->phoneDisplay() : '') }}"
                    placeholder="0812-3456-7890" class="input">
                <p class="hint">Boleh pakai tanda strip. Sistem menyimpan format 62xxxxxxxxxx.</p>
                @error('phone')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="member_tier_id" class="label">Diskon Member</label>
                <select id="member_tier_id" name="member_tier_id" x-model="tier" class="input">
                    <option value="">
                        @if ($isEdit && $customer->is_member)
                            Tetap member (tidak diubah)
                        @else
                            Tanpa diskon (pelanggan biasa)
                        @endif
                    </option>
                    @foreach ($tiers as $tier)
                        <option value="{{ $tier->id }}" @selected((string) $currentTierId === (string) $tier->id)>
                            {{ $tier->discountLabel() }} (min. belanja Rp {{ number_format($tier->min_spend, 0, ',', '.') }})@if (! $tier->is_active) (nonaktif)@endif
                        </option>
                    @endforeach
                </select>
                <p class="hint">Diskon berlaku untuk produk dan menu.</p>
                @error('member_tier_id')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="notes" class="label">Catatan <span class="font-normal text-ink-faint">(boleh dikosongkan)</span></label>
                <textarea id="notes" name="notes" rows="2" maxlength="1000" class="input">{{ old('notes', $customer->notes) }}</textarea>
                @error('notes')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    @if (! $isEdit)
        <section class="card p-5">
            <div class="flex items-center gap-2.5">
                <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <x-icon name="clock" class="size-5" />
                </span>
                <h2 class="section-title">Member Lama <span class="text-sm font-normal text-ink-faint">(opsional)</span></h2>
            </div>
            <p class="mt-1 text-base text-ink-muted">
                Untuk pelanggan yang sudah pernah belanja sebelum memakai aplikasi ini. Isi total belanja sebelumnya.
            </p>

            <div class="mt-4">
                <label for="opening_spend" class="label">Total Belanja Sebelumnya (Rp)</label>
                <input id="opening_spend" name="opening_spend" type="text" inputmode="numeric" data-money
                    value="{{ old('opening_spend', 0) }}" class="input tabular-nums">
                <p class="hint">Kosongkan atau isi 0 jika pelanggan baru. Harus diisi bersama pilihan diskon.</p>
                @error('opening_spend')
                    <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        </section>
    @endif

    @php
        $ktpVisibleByDefault = filled($currentTierId)
            || ($isEdit && $customer->ktp_photo_path)
            || $errors->has('ktp_photo');
    @endphp
    <section class="card p-5" x-show="tier !== '' || {{ $ktpVisibleByDefault ? 'true' : 'false' }}" x-cloak>
        <div class="flex items-center gap-2.5">
            <span class="flex size-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                <x-icon name="member" class="size-5" />
            </span>
            <h2 class="section-title">Foto KTP</h2>
            <x-badge tone="brand">Hanya member</x-badge>
        </div>
        <p class="mt-1 text-base text-ink-muted">
            Opsional. Format JPG atau PNG, maksimal 4 MB. Foto hanya bisa dilihat owner.
        </p>

        @if ($isEdit && $customer->ktp_photo_path)
            <div class="mt-3 overflow-hidden rounded-xl border border-line bg-brand-50">
                <img src="{{ route('admin.members.ktp', $customer) }}" alt="Foto KTP {{ $customer->name }}"
                    class="mx-auto max-h-64 w-auto object-contain" loading="lazy">
            </div>
            <a href="{{ route('admin.members.ktp', $customer) }}" target="_blank" rel="noopener noreferrer"
                class="btn-secondary btn-sm mt-2">
                Lihat foto KTP saat ini
            </a>
        @endif

        <div class="mt-3">
            <label for="ktp_photo" class="label">
                {{ $isEdit && $customer->ktp_photo_path ? 'Ganti Foto KTP' : 'Unggah Foto KTP' }}
            </label>
            <input id="ktp_photo" name="ktp_photo" type="file" accept="image/jpeg,image/png"
                class="mt-1.5 block w-full rounded-xl border border-line-strong bg-surface px-3 py-2.5 text-base text-ink shadow-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
            @error('ktp_photo')
                <p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <p class="text-sm text-ink-faint">
        Pelanggan biasa tidak perlu foto KTP. Foto KTP hanya muncul jika pelanggan diberi diskon member.
    </p>
</div>
