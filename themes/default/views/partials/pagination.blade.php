@if ($paginator->hasPages())
    @php $pageClass = 'flex size-10 items-center justify-center rounded-sf border text-sm font-medium transition'; @endphp
    <nav aria-label="Pagination" class="flex flex-wrap items-center justify-center gap-1.5">
        @if ($paginator->onFirstPage())
            <span class="{{ $pageClass }} border-sf-line opacity-40" aria-disabled="true"><span class="sr-only">Previous page</span>@include('theme::partials.icon', ['icon' => 'left', 'size' => 'size-4'])</span>
        @else
            <a class="{{ $pageClass }} border-sf-line hover:border-sf-accent hover:text-sf-accent" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">@include('theme::partials.icon', ['icon' => 'left', 'size' => 'size-4'])</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-1 text-sf-muted">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="{{ $pageClass }} border-sf-accent bg-sf-accent text-sf-on-accent" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="{{ $pageClass }} border-sf-line hover:border-sf-accent hover:text-sf-accent max-sm:hidden" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="{{ $pageClass }} border-sf-line hover:border-sf-accent hover:text-sf-accent" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">@include('theme::partials.icon', ['icon' => 'right', 'size' => 'size-4'])</a>
        @else
            <span class="{{ $pageClass }} border-sf-line opacity-40" aria-disabled="true"><span class="sr-only">Next page</span>@include('theme::partials.icon', ['icon' => 'right', 'size' => 'size-4'])</span>
        @endif
    </nav>
@endif
