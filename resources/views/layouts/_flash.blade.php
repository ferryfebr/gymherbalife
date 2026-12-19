@if (session('status'))
    <div
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 8000)"
        class="mb-4 flex items-start gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3.5 text-base text-brand-800 shadow-sm"
        role="status"
    >
        <x-icon name="circle" class="mt-0.5 size-4" />
        <span>{{ session('status') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-4 flex items-start gap-2 rounded-xl border border-danger/20 bg-danger-50 px-4 py-3.5 text-base text-danger shadow-sm" role="alert">
        <x-icon name="circle" class="mt-0.5 size-4" />
        <span>{{ session('error') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-danger/20 bg-danger-50 px-4 py-3.5 text-base text-danger shadow-sm" role="alert">
        <p class="font-semibold">Periksa kembali isian Anda.</p>
        <ul class="mt-1 list-inside list-disc space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
