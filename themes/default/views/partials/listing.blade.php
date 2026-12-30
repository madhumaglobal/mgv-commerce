@php
    $sortOptions = [
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'name_asc' => 'Name A–Z',
        'name_desc' => 'Name Z–A',
    ];
    $clearUrl = request()->fullUrlWithQuery(['category' => null, 'brand' => null, 'price_min' => null, 'price_max' => null, 'attrs' => null, 'page' => null]);
    if (! $showPrices) {
        unset($sortOptions['price_asc'], $sortOptions['price_desc']);
    }
    $hasFilters = $showFilters && $facets !== null && (
        $showPrices
        || (! ($hideCategories ?? false) && $facets['categories']->isNotEmpty())
        || (! ($hideBrands ?? false) && $facets['brands']->isNotEmpty())
        || collect($facets['attributes'])->contains(fn ($attribute) => $attribute->values->isNotEmpty() || $attribute->type->value === 'boolean')
    );
@endphp

@unless ($onlineOrdering ?? true)
    @include('theme::partials.offline-prompt', ['promptClass' => 'mb-6'])
@endunless

<div @class(['grid items-start gap-8', 'lg:grid-cols-[15rem_minmax(0,1fr)]' => $hasFilters])>
    @if ($hasFilters)
        <aside id="filters-panel" class="group fixed inset-y-0 left-0 z-50 flex w-[min(22rem,88vw)] -translate-x-full flex-col bg-sf-panel shadow-2xl transition-transform duration-200 data-open:translate-x-0 max-lg:invisible max-lg:data-open:visible lg:sticky lg:top-28 lg:z-auto lg:max-h-[calc(100dvh-8rem)] lg:w-auto lg:translate-x-0 lg:overflow-y-auto lg:bg-transparent lg:shadow-none" aria-label="Filters" data-filters-panel>
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-sf-line px-5 lg:hidden">
                <span class="font-semibold">Filters</span>
                <button type="button" class="sf-icon-btn" data-filters-close aria-label="Close filters">@include('theme::partials.icon', ['icon' => 'close'])</button>
            </div>
            @include('theme::partials.filters', ['filters' => $filters, 'facets' => $facets, 'hideCategories' => $hideCategories ?? false, 'hideBrands' => $hideBrands ?? false, 'clearUrl' => $clearUrl])
        </aside>
        <div class="fixed inset-0 z-40 bg-black/50 lg:hidden" data-filters-backdrop hidden></div>
    @else
        <form id="filters-form" method="get" action="{{ url()->current() }}" hidden>
            @if (filled($filters['q'] ?? null))
                <input type="hidden" name="q" value="{{ $filters['q'] }}">
            @endif
        </form>
    @endif

    <div class="min-w-0">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-sf-line pb-4">
            <div class="flex items-center gap-3">
                @if ($hasFilters)
                    <button type="button" class="sf-btn-secondary min-h-10 px-3 py-2 lg:hidden" data-filters-open aria-controls="filters-panel" aria-expanded="false">
                        @include('theme::partials.icon', ['icon' => 'filter', 'size' => 'size-4'])
                        Filters
                        @if ($activeFilters !== [])
                            <span class="flex size-5 items-center justify-center rounded-full bg-sf-accent text-xs text-sf-on-accent">{{ count($activeFilters) }}</span>
                        @endif
                    </button>
                @endif
                <p class="text-sm text-sf-muted" aria-live="polite">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
            </div>
            <div class="flex min-w-0 items-center gap-2 max-sm:flex-1 max-sm:justify-end">
                <label for="listing-sort" class="text-sm text-sf-muted max-sm:sr-only">Sort by</label>
                <select id="listing-sort" name="sort" form="filters-form" class="sf-input min-h-10 w-auto py-2 pr-8 max-sm:w-36" data-auto-submit>
                    @foreach ($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($activeFilters !== [])
            <div class="mb-5 flex flex-wrap items-center gap-2" aria-label="Active filters">
                @foreach ($activeFilters as $chip)
                    <a href="{{ $chip['url'] }}" class="sf-chip py-1" aria-label="Remove filter {{ $chip['label'] }}">
                        {{ $chip['label'] }}
                        @include('theme::partials.icon', ['icon' => 'close', 'size' => 'size-3.5'])
                    </a>
                @endforeach
                <a href="{{ $clearUrl }}" class="sf-link text-sm">Clear all</a>
            </div>
        @endif

        @include('theme::partials.product-grid', ['products' => $products, 'gridSidebar' => $hasFilters])
    </div>
</div>
