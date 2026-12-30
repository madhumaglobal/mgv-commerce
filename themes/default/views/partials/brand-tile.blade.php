<a href="{{ route('storefront.brands.show', $tile->slug) }}" class="sf-card group flex flex-col items-center gap-3 p-5 text-center transition hover:border-sf-ink/25">
    <span class="block size-20 overflow-hidden rounded-full bg-sf-subtle">
        @if ($tile->imageUrl())
            <img src="{{ $tile->imageUrl() }}" alt="" class="size-full object-contain p-2" loading="lazy">
        @else
            <span class="sf-placeholder text-xl font-semibold" aria-hidden="true">{{ mb_strtoupper(mb_substr($tile->name, 0, 2)) }}</span>
        @endif
    </span>
    <span class="font-semibold transition-colors group-hover:text-sf-accent">{{ $tile->name }}</span>
    @if (($detailed ?? false) && $tile->description)
        <span class="line-clamp-2 text-sm text-sf-muted">{{ Str::limit(strip_tags($tile->description), 80) }}</span>
    @endif
</a>
