<nav aria-label="Breadcrumb" class="mb-4 text-sm text-sf-muted">
    <ol class="flex flex-wrap items-center gap-1.5">
        <li><a href="{{ route('storefront.home') }}" class="hover:text-sf-accent">Home</a></li>
        @foreach ($crumbs as [$crumbLabel, $crumbUrl])
            <li class="flex min-w-0 items-center gap-1.5">
                @include('theme::partials.icon', ['icon' => 'right', 'size' => 'size-3.5 opacity-60'])
                @if ($crumbUrl)
                    <a href="{{ $crumbUrl }}" class="hover:text-sf-accent">{{ $crumbLabel }}</a>
                @else
                    <span class="line-clamp-1 text-sf-ink" aria-current="page">{{ $crumbLabel }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
