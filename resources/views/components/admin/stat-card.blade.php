@props([
    'label',
    'value',
    'hint' => null,
    'available' => true,
])

<div {{ $attributes->merge(['class' => 'admin-card p-5']) }}>
    <p class="text-sm font-medium text-mgv-muted">{{ $label }}</p>
    <p class="mt-2 text-3xl font-semibold tracking-tight text-mgv-ink">{{ $value }}</p>
    @if (! $available)
        <p class="mt-2 text-xs text-mgv-muted">Awaiting commerce data</p>
    @elseif ($hint)
        <p class="mt-2 text-xs text-mgv-muted">{{ $hint }}</p>
    @endif
</div>
