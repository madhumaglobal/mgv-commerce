@props([
    'size' => 'md',
])

@php
    $iconSize = match ($size) {
        'sm' => 'size-5',
        'lg' => 'size-12',
        default => 'size-8',
    };
@endphp

<a
    href="{{ app(\App\Services\MgOne\VendorSupportClient::class)->vendorSiteUrl() }}"
    target="_blank"
    rel="noopener noreferrer"
    aria-label="MG website"
    data-vendor-logo
    {{ $attributes->class(['inline-flex shrink-0 items-center justify-center align-middle transition-opacity hover:opacity-80']) }}
>
    <img src="{{ asset(config('mgone.vendor_icon')) }}" alt="" class="{{ $iconSize }} object-contain" width="128" height="128">
</a>
