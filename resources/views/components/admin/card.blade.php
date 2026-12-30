@props([
    'title' => null,
    'description' => null,
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'admin-card']) }}>
    @if ($title || isset($actions))
        <div class="flex items-start justify-between gap-4 border-b border-mgv-line px-5 py-4">
            <div>
                @if (isset($icon))
                    <div class="flex items-center gap-2">
                        {{ $icon }}
                        @if ($title)
                            <h2 class="text-base font-semibold text-mgv-ink">{{ $title }}</h2>
                        @endif
                    </div>
                @elseif ($title)
                    <h2 class="text-base font-semibold text-mgv-ink">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-1 text-sm text-mgv-muted">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div @class(['px-5 py-4' => $padding])>
        {{ $slot }}
    </div>
</div>
