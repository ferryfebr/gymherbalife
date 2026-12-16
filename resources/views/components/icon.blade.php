@props(['name' => 'circle'])

@php
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'pos' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h10M7 13h4M13 13h4M7 17h10"/>',
        'transactions' => '<path d="M6 3h9l3 3v15H6z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'member' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'products' => '<path d="m21 16-9 5-9-5V8l9-5 9 5z"/><path d="m3.3 7.3 8.7 5 8.7-5M12 22V12"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'stock' => '<path d="M4 7h16v13H4z"/><path d="M9 7V4h6v3M9 12h6"/>',
        'reports' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'logs' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'cashiers' => '<circle cx="9" cy="8" r="3"/><path d="M2 21v-2a6 6 0 0 1 12 0v2"/><path d="M17 8h.01M17 12h.01M19 21v-2a5 5 0 0 0-1-3"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 14l4-4 3 3 5-6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'print' => '<path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/>',
        'close' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'wallet' => '<path d="M3 7h18v12H3z"/><path d="M3 7l2-3h12l2 3M16 13h2"/>',
        'circle' => '<circle cx="12" cy="12" r="9"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
    ];
@endphp

<svg
    {{ $attributes->merge([
        'class' => 'shrink-0',
        'width' => 20,
        'height' => 20,
        'viewBox' => '0 0 24 24',
        'fill' => 'none',
        'stroke' => 'currentColor',
        'stroke-width' => '1.8',
        'stroke-linecap' => 'round',
        'stroke-linejoin' => 'round',
    ]) }}
    aria-hidden="true"
>
    {!! $paths[$name] ?? $paths['circle'] !!}
</svg>
