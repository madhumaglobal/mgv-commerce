@php
    $layout = $appearance['header_layout'];
    $search = $appearance['search_style'];
    $linkRoutes = [
        'products' => 'storefront.products.index',
        'categories' => 'storefront.categories.index',
        'brands' => 'storefront.brands.index',
        'contact' => 'storefront.contact',
    ];
    $accountUrl = ($customerLogin ?? true) ? (auth('customer')->check() ? route('customer.dashboard') : route('customer.login')) : null;
@endphp

@if ($appearance['announcement_enabled'] && $appearance['announcement_text'] !== '')
    <div class="bg-sf-accent px-4 py-2 text-center text-xs font-medium text-sf-on-accent sm:text-sm">
        @if ($appearance['announcement_link'] !== '')
            <a href="{{ url($appearance['announcement_link']) }}" class="inline-flex items-center gap-1.5 hover:underline">
                {{ $appearance['announcement_text'] }}
                @include('theme::partials.icon', ['icon' => 'arrow', 'size' => 'size-3.5'])
            </a>
        @else
            {{ $appearance['announcement_text'] }}
        @endif
    </div>
@endif

<header @class(['z-40 border-b border-sf-header-ink/10 bg-sf-header text-sf-header-ink', 'sticky top-0' => $appearance['sticky_header'], 'relative' => ! $appearance['sticky_header']]) data-header-layout="{{ $layout }}">
    <div class="sf-container flex h-16 items-center gap-2 lg:h-18 lg:gap-6">
        <button type="button" class="sf-icon-btn -ml-2 lg:hidden" data-drawer-open="mobile-menu" aria-label="Open menu" aria-controls="mobile-menu" aria-expanded="false">
            @include('theme::partials.icon', ['icon' => 'menu'])
        </button>

        @if ($layout === 'centered')
            <nav class="hidden flex-1 lg:flex" aria-label="Main">
                @include('theme::partials.header-links')
            </nav>
            <div class="flex min-w-0 flex-1 justify-center lg:flex-none">
                @include('theme::partials.logo')
            </div>
        @else
            <div class="flex min-w-0 flex-1 lg:flex-none">
                @include('theme::partials.logo')
            </div>
            @if ($layout === 'left')
                <nav class="hidden lg:flex" aria-label="Main">
                    @include('theme::partials.header-links')
                </nav>
            @endif
        @endif

        @if ($search === 'bar' && $layout !== 'centered')
            <form action="{{ route('storefront.search') }}" method="get" role="search" class="relative ml-auto hidden w-full min-w-40 max-w-sm xl:block">
                <label class="sr-only" for="header-search">Search products</label>
                <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 opacity-60">@include('theme::partials.icon', ['icon' => 'search', 'size' => 'size-4'])</span>
                <input id="header-search" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Search products" class="h-10 w-full rounded-sf border border-sf-header-ink/15 bg-sf-header-ink/5 pr-3 pl-9 text-sm outline-none placeholder:text-sf-header-ink/60 focus:border-sf-accent">
            </form>
        @endif

        <div @class(['flex items-center gap-0.5 sm:gap-1', 'ml-auto' => true, 'xl:ml-0' => $search === 'bar' && $layout !== 'centered', 'lg:ml-0 lg:flex-1 lg:justify-end' => $layout === 'centered'])>
            @if ($search !== 'hidden')
                <button type="button" @class(['sf-icon-btn', 'xl:hidden' => $search === 'bar' && $layout !== 'centered', 'lg:hidden' => $search === 'bar' && $layout === 'centered']) data-disclosure="header-search-panel" aria-controls="header-search-panel" aria-expanded="false" aria-label="Search">
                    @include('theme::partials.icon', ['icon' => 'search'])
                </button>
            @endif

            @if ($appearance['color_mode'] === 'toggle')
                <button type="button" class="sf-icon-btn" data-color-toggle aria-label="Switch between light and dark mode">
                    @include('theme::partials.icon', ['icon' => 'moon', 'size' => 'size-5 dark:hidden'])
                    @include('theme::partials.icon', ['icon' => 'sun', 'size' => 'hidden size-5 dark:block'])
                </button>
            @endif

            @if ($accountUrl)
                <a href="{{ $accountUrl }}" class="sf-icon-btn sm:w-auto sm:gap-2 sm:px-2.5" aria-label="Account">
                    @include('theme::partials.icon', ['icon' => 'user'])
                    <span class="hidden text-sm font-medium sm:inline">Account</span>
                </a>
            @endif

            @if ($onlineOrdering ?? true)
                <a href="{{ route('storefront.cart') }}" class="sf-icon-btn" aria-label="Cart{{ $cartCount > 0 ? ', '.$cartCount.' '.Str::plural('item', $cartCount) : '' }}">
                    @include('theme::partials.icon', ['icon' => 'cart'])
                    @if ($cartCount > 0)
                        <span class="absolute top-0.5 right-0 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-sf-accent px-1 text-[10px] leading-none font-semibold text-sf-on-accent" data-cart-count>{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                    @endif
                </a>
            @endif
        </div>
    </div>

    @if ($search === 'bar' && $layout === 'centered')
        <div class="hidden border-t border-sf-header-ink/10 py-2 lg:block">
            <form action="{{ route('storefront.search') }}" method="get" role="search" class="relative mx-auto w-full max-w-lg px-4">
                <label class="sr-only" for="header-search">Search products</label>
                <span class="pointer-events-none absolute top-1/2 left-7 -translate-y-1/2 opacity-60">@include('theme::partials.icon', ['icon' => 'search', 'size' => 'size-4'])</span>
                <input id="header-search" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Search products" class="h-9 w-full rounded-sf border border-sf-header-ink/15 bg-sf-header-ink/5 pr-3 pl-9 text-sm outline-none placeholder:text-sf-header-ink/60 focus:border-sf-accent">
            </form>
        </div>
    @endif

    @if ($layout === 'two_rows' && $headerLinks !== [])
        <nav class="hidden border-t border-sf-header-ink/10 lg:block" aria-label="Main">
            <div class="sf-container flex h-12 items-center">
                @include('theme::partials.header-links')
            </div>
        </nav>
    @endif

    @if ($search !== 'hidden')
        <div id="header-search-panel" class="border-t border-sf-header-ink/10 py-3" data-search-panel hidden>
            <form action="{{ route('storefront.search') }}" method="get" role="search" class="sf-container flex gap-2">
                <label class="sr-only" for="panel-search">Search products</label>
                <input id="panel-search" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Search products" class="sf-input" data-autofocus>
                <button type="submit" class="sf-btn">Search</button>
            </form>
        </div>
    @endif
</header>

<dialog id="mobile-menu" class="sf-drawer" aria-label="Menu">
    <div class="flex h-full flex-col">
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-sf-line px-4">
            <span class="sf-display truncate font-semibold">{{ $storeName }}</span>
            <button type="button" class="sf-icon-btn" data-drawer-close aria-label="Close menu">
                @include('theme::partials.icon', ['icon' => 'close'])
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto p-3" aria-label="Mobile">
            @foreach ($headerLinks as $key => $label)
                <a href="{{ route($linkRoutes[$key]) }}" @class(['flex items-center justify-between rounded-sf px-3 py-3 font-medium', 'bg-sf-accent-soft text-sf-accent' => request()->routeIs($linkRoutes[$key]), 'hover:bg-sf-subtle' => ! request()->routeIs($linkRoutes[$key])])>
                    {{ $label }}
                    @include('theme::partials.icon', ['icon' => 'right', 'size' => 'size-4 opacity-50'])
                </a>
            @endforeach
            @if ($headerCategories->isNotEmpty())
                <div class="mt-4 border-t border-sf-line pt-4">
                    <div class="px-3 pb-2 text-xs font-semibold tracking-wide text-sf-muted uppercase">Shop by category</div>
                    @foreach ($headerCategories as $headerCategory)
                        <a href="{{ route('storefront.categories.show', $headerCategory->slug) }}" class="block rounded-sf px-3 py-2.5 text-sm hover:bg-sf-subtle">{{ $headerCategory->name }}</a>
                    @endforeach
                </div>
            @endif
        </nav>
        @if ($accountUrl)
            <div class="border-t border-sf-line p-3">
                <a href="{{ $accountUrl }}" class="sf-btn-secondary w-full">
                    @include('theme::partials.icon', ['icon' => 'user', 'size' => 'size-4'])
                    Account
                </a>
            </div>
        @endif
    </div>
</dialog>
