@props(['value' => 0])

@php
    $formatted = number_format((float) $value, 2, ',', '.');
    $formatted = rtrim(rtrim($formatted, '0'), ',');
@endphp

{{ $formatted }}
