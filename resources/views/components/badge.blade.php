@props(['tone' => 'neutral'])

@php
    $toneClasses = match ($tone) {
        'brand' => 'border-brand-200 bg-brand-50 text-brand-700',
        'danger' => 'border-danger/20 bg-danger-50 text-danger',
        'warn' => 'border-warn/20 bg-warn-50 text-warn',
        'success' => 'border-brand-200 bg-brand-50 text-brand-700',
        default => 'border-line bg-canvas text-ink-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-lg border px-2.5 py-1 text-[13px] font-semibold {$toneClasses}"]) }}>
    {{ $slot }}
</span>
