@props(['type' => 'success'])

@php
    $classes = match ($type) {
        'error' => 'border-red-200 bg-red-50 text-mgv-danger',
        'warning' => 'border-amber-200 bg-amber-50 text-mgv-warning',
        'info' => 'border-sky-200 bg-sky-50 text-sky-800',
        default => 'border-emerald-200 bg-emerald-50 text-mgv-success',
    };
@endphp

<div {{ $attributes->merge(['class' => "mb-4 rounded-xl border px-4 py-3 text-sm {$classes}"]) }} role="alert">
    {{ $slot }}
</div>
