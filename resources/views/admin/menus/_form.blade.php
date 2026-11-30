@php
    $isEdit = $menu->exists;
    $variantRows = collect(old('variants', $initialVariants))
        ->map(fn ($row) => [
            'id' => $row['id'] ?? null,
            'name' => $row['name'] ?? '',
            'price' => (int) ($row['price'] ?? 0),
            'cost' => (int) ($row['cost'] ?? 0),
            'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOL),
        ])
        ->values();
    $addonRows = collect(old('addons', $initialAddons))
        ->map(fn ($row) => [
            'id' => $row['id'] ?? null,
            'name' => $row['name'] ?? '',
            'price' => (int) ($row['price'] ?? 0),
            'cost' => (int) ($row['cost'] ?? 0),
            'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOL),
        ])
        ->values();
@endphp

<div x-data="menuOptionsForm({{ \Illuminate\Support\Js::from($variantRows) }}, {{ \Illuminate\Support\Js::from($addonRows) }})"
    class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="name" class="block text-sm font-medium text-ink">Nama menu</label>
            <input id="name" name="name" type="text" required maxlength="150"
                value="{{ old('name', $menu->name) }}"
                class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">
        </div>

        <div class="sm:col-span-2">
            <label for="description" class="block text-sm font-medium text-ink">Deskripsi (opsional)</label>
            <textarea id="description" name="description" rows="2" maxlength="2000"
                class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm shadow-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-100">{{ old('description', $menu->description) }}</textarea>
        </div>

        <label class="flex items-start gap-2 text-sm text-ink sm:col-span-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1"
                @checked(old('is_active', $isEdit ? $menu->is_active : true))
                class="mt-0.5 size-4 rounded border-line text-brand-600 focus:ring-brand-100">
            <span>Menu aktif dan bisa dijual</span>
        </label>
    </div>

    <section class="rounded-xl border border-line p-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink">Varian</h2>
                <p class="text-sm text-ink-muted">Pilih satu varian per item. Minimal satu varian aktif untuk menu aktif.</p>
            </div>
            <button type="button" x-on:click="addVariant"
                class="rounded-lg border border-brand-100 px-3 py-1.5 text-sm font-medium text-brand-700 hover:bg-brand-50">
                Tambah Varian
            </button>
        </div>

        <div class="mt-3 space-y-3">
            <template x-for="(variant, index) in variants" :key="index">
                <div class="grid gap-2 rounded-lg bg-canvas p-3 sm:grid-cols-[1fr_120px_120px_auto_auto] sm:items-end">
                    <input type="hidden" :name="`variants[${index}][id]`" :value="variant.id ?? ''">

                    <div>
                        <label class="block text-xs font-medium text-ink-muted">Nama varian</label>
                        <input type="text" required maxlength="150" x-model="variant.name"
                            :name="`variants[${index}][name]`"
                            class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-ink-muted">Harga (Rp)</label>
                        <input type="number" required min="0" step="1" x-model.number="variant.price"
                            :name="`variants[${index}][price]`"
                            class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-ink-muted">HPP (Rp)</label>
                        <input type="number" min="0" step="1" x-model.number="variant.cost"
                            :name="`variants[${index}][cost]`"
                            class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    </div>

                    <label class="flex items-center gap-2 pb-2 text-sm text-ink">
                        <input type="hidden" :name="`variants[${index}][is_active]`" value="0">
                        <input type="checkbox" value="1" x-model="variant.is_active"
                            :name="`variants[${index}][is_active]`"
                            class="size-4 rounded border-line text-brand-600">
                        Aktif
                    </label>

                    <button type="button" x-on:click="removeVariant(index)" x-show="variants.length > 1"
                        class="pb-2 text-sm font-medium text-danger hover:text-danger">
                        Hapus
                    </button>
                </div>
            </template>
        </div>
    </section>

    <section class="rounded-xl border border-line p-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink">Add-on</h2>
                <p class="text-sm text-ink-muted">Opsional, boleh lebih dari satu.</p>
            </div>
            <button type="button" x-on:click="addAddon"
                class="rounded-lg border border-brand-100 px-3 py-1.5 text-sm font-medium text-brand-700 hover:bg-brand-50">
                Tambah Add-on
            </button>
        </div>

        <div class="mt-3 space-y-3">
            <template x-for="(addon, index) in addons" :key="index">
                <div class="grid gap-2 rounded-lg bg-canvas p-3 sm:grid-cols-[1fr_120px_120px_auto_auto] sm:items-end">
                    <input type="hidden" :name="`addons[${index}][id]`" :value="addon.id ?? ''">

                    <div>
                        <label class="block text-xs font-medium text-ink-muted">Nama add-on</label>
                        <input type="text" required maxlength="150" x-model="addon.name"
                            :name="`addons[${index}][name]`"
                            class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-ink-muted">Harga (Rp)</label>
                        <input type="number" required min="0" step="1" x-model.number="addon.price"
                            :name="`addons[${index}][price]`"
                            class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-ink-muted">HPP (Rp)</label>
                        <input type="number" min="0" step="1" x-model.number="addon.cost"
                            :name="`addons[${index}][cost]`"
                            class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    </div>

                    <label class="flex items-center gap-2 pb-2 text-sm text-ink">
                        <input type="hidden" :name="`addons[${index}][is_active]`" value="0">
                        <input type="checkbox" value="1" x-model="addon.is_active"
                            :name="`addons[${index}][is_active]`"
                            class="size-4 rounded border-line text-brand-600">
                        Aktif
                    </label>

                    <button type="button" x-on:click="removeAddon(index)"
                        class="pb-2 text-sm font-medium text-danger hover:text-danger">
                        Hapus
                    </button>
                </div>
            </template>

            <p x-show="addons.length === 0" class="text-sm text-ink-faint">Belum ada add-on.</p>
        </div>
    </section>
</div>
