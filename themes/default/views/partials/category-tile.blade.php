<article class="sf-card group flex flex-col transition hover:border-sf-ink/25">
    <a href="{{ route('storefront.categories.show', $tile->slug) }}" class="block">
        <div class="aspect-[16/10] overflow-hidden bg-sf-subtle">
            @if ($tile->imageUrl())
                <img src="{{ $tile->imageUrl() }}" alt="" class="size-full object-cover transition duration-300 group-hover:scale-[1.04]" loading="lazy">
            @else
                @include('theme::partials.placeholder', ['name' => $tile->name])
            @endif
        </div>
        <div class="flex items-center justify-between gap-3 px-4 py-3.5">
            <span class="font-semibold transition-colors group-hover:text-sf-accent">{{ $tile->name }}</span>
            @include('theme::partials.icon', ['icon' => 'arrow', 'size' => 'size-4 text-sf-muted transition group-hover:translate-x-0.5 group-hover:text-sf-accent'])
        </div>
    </a>
    @if (($detailed ?? false) && ($tile->description || $tile->children->isNotEmpty()))
        <div class="flex flex-col gap-3 px-4 pb-4">
            @if ($tile->description)
                <p class="text-sm text-sf-muted">{{ Str::limit(strip_tags($tile->description), 120) }}</p>
            @endif
            @if ($tile->children->isNotEmpty())
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($tile->children as $child)
                        <a href="{{ route('storefront.categories.show', $child->slug) }}" class="sf-chip px-2.5 py-1 text-xs">{{ $child->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</article>
