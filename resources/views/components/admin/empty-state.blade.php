@props([
    'title' => 'Nothing here yet',
    'description' => 'Data will appear when this module starts recording activity.',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-mgv-muted">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7h18M3 12h18M3 17h12"/></svg>
    </div>
    <h3 class="text-sm font-semibold text-mgv-ink">{{ $title }}</h3>
    <p class="mt-1 max-w-sm text-sm text-mgv-muted">{{ $description }}</p>
    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
