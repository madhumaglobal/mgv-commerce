@props(['tone' => 'neutral'])

@php
    $class = match ($tone) {
        'success' => 'admin-badge-success',
        'warning' => 'admin-badge-warning',
        'danger' => 'admin-badge-danger',
        'soon' => 'admin-badge-soon',
        default => 'admin-badge-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</span>
