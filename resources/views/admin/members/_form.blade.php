@php
    $isEdit = $customer->exists;
    $currentTierId = old('member_tier_id', $customer->member_tier_id);
@endphp

<div class="space-y-5">
    <section class="rounded-xl border border-line bg-surface p-5">
        <h2 class="text-base font-semibold text-ink">Identitas</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="block text-sm font-medium text-ink">Nama</label>
                <input id="name" name="name" type="text" required maxlength="150"
                    value="{{ old('name', $customer->name) }}"
                    class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                @error('name')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-ink">Nomor HP</label>
                <input id="phone" name="phone" type="tel" required maxlength="20" inputmode="tel"
                    value="{{ old('phone', $isEdit ? $customer->phoneDisplay() : '') }}"
                    placeholder="0812-3456-7890"
                    class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                <p class="mt-1 text-[13px] text-ink-faint">Disimpan dalam format 62xxxxxxxxxx.</p>
                @error('phone')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="member_tier_id" class="block text-sm font-medium text-ink">Tier</label>
                <select id="member_tier_id" name="member_tier_id"
                    class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                    <option value="">
                        @if ($isEdit && $customer->is_member)
                            Tidak diubah
                        @else
                            Belum member
                        @endif
                    </option>
                    @foreach ($tiers as $tier)
                        <option value="{{ $tier->id }}" @selected((string) $currentTierId === (string) $tier->id)>
                            {{ $tier->name }}@if (! $tier->is_active) (nonaktif)@endif
                        </option>
                    @endforeach
                </select>
                @error('member_tier_id')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="notes" class="block text-sm font-medium text-ink">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="1000"
                    class="mt-1 block w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">{{ old('notes', $customer->notes) }}</textarea>
                @error('notes')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    @if (! $isEdit)
        <section class="rounded-xl border border-line bg-surface p-5">
            <h2 class="text-base font-semibold text-ink">Member lama</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Untuk customer yang sudah berbelanja sebelum sistem dipakai. Isi tier dan total belanja sebelumnya.
            </p>

            <div class="mt-4">
                <label for="opening_spend" class="block text-sm font-medium text-ink">Opening spend (Rp)</label>
                <input id="opening_spend" name="opening_spend" type="number" min="0" step="1" inputmode="numeric"
                    value="{{ old('opening_spend', 0) }}"
                    class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none">
                <p class="mt-1 text-[13px] text-ink-faint">
                    Harus diisi bersama tier. Berlaku sebagai akumulasi belanja seumur hidup.
                </p>
                @error('opening_spend')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
        </section>
    @endif

    <section class="rounded-xl border border-line bg-surface p-5">
        <h2 class="text-base font-semibold text-ink">Foto KTP</h2>
        <p class="mt-1 text-sm text-ink-muted">
            Opsional. Format JPG atau PNG, maksimal 4 MB. Foto disimpan privat dan hanya dapat dilihat owner.
        </p>

        @if ($isEdit && $customer->ktp_photo_path)
            <div class="mt-3 overflow-hidden rounded-lg border border-line bg-brand-50">
                <img src="{{ route('admin.members.ktp', $customer) }}" alt="Foto KTP {{ $customer->name }}"
                    class="mx-auto max-h-64 w-auto object-contain" loading="lazy">
            </div>
            <a href="{{ route('admin.members.ktp', $customer) }}" target="_blank" rel="noopener noreferrer"
                class="mt-2 inline-block text-sm font-medium text-brand-700 hover:text-brand-800">
                Lihat foto KTP saat ini
            </a>
        @endif

        <div class="mt-3">
            <label for="ktp_photo" class="block text-sm font-medium text-ink">
                {{ $isEdit && $customer->ktp_photo_path ? 'Ganti foto KTP' : 'Unggah foto KTP' }}
            </label>
            <input id="ktp_photo" name="ktp_photo" type="file" accept="image/jpeg,image/png"
                class="mt-1 block w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink file:mr-3 file:rounded-md file:border-0 file:bg-canvas file:px-3 file:py-2 file:text-sm file:font-medium">
            @error('ktp_photo')
                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>
    </section>
</div>

