@props([
    'tone' => 'accent',
])

@php
    $classes = match ($tone) {
        'success' => 'sf-status sf-status-success',
        'danger' => 'sf-status sf-status-danger',
        default => 'sf-badge',
    };
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
