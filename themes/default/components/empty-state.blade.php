@props([
    'title' => 'Nothing here yet',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-sf-lg border border-dashed border-sf-line bg-sf-panel px-6 py-14 text-center']) }}>
    <div class="mb-4 flex size-12 items-center justify-center rounded-full bg-sf-subtle text-sf-muted">
        @include('theme::partials.icon', ['icon' => 'box', 'size' => 'size-6'])
    </div>
    <div class="sf-display text-lg font-semibold">{{ $title }}</div>
    @if ($description)
        <p class="mt-1.5 max-w-md text-sm text-sf-muted">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-6 flex flex-wrap justify-center gap-3">{{ $slot }}</div>
    @endif
</div>
