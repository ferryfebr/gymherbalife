@if (session('status'))
    <div
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 4000)"
        class="mb-4 border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-700"
        role="status"
    >
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-4 border border-danger/20 bg-danger-50 px-4 py-3 text-sm text-danger" role="alert">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 border border-danger/20 bg-danger-50 px-4 py-3 text-sm text-danger" role="alert">
        <p class="font-semibold">Periksa kembali isian Anda.</p>
        <ul class="mt-1 list-inside list-disc space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
