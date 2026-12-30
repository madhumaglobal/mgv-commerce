<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seo = $seo ?? [];
        $pageTitle = trim(($seo['title'] ?? '') !== '' ? $seo['title'].' · '.$storeName : $storeName);
        $description = $seo['description']
            ?? (($store?->seo['meta_description'] ?? null) ?: null)
            ?: ($store?->description ?? 'Shop '.$storeName);
        $canonical = $seo['canonical'] ?? url()->current();
        $assets = ! empty($themeAssets) ? $themeAssets : [
            'themes/starter/assets/css/storefront.css',
            'themes/starter/assets/js/storefront.js',
        ];
        $extensionCss = $mgvExtensionCss ?? [];
        $extensionJs = $mgvExtensionJs ?? [];
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $description), 160) }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $description), 160) }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:type" content="{{ ($seo['json_ld']['@type'] ?? null) === 'Product' ? 'product' : 'website' }}">
    @if (! empty($seo['og_image']))
        <meta property="og:image" content="{{ $seo['og_image'] }}">
    @endif
    @fonts(['instrument-sans', 'fraunces'])
    @vite($assets)
    @foreach ($extensionCss as $href)
        <link rel="stylesheet" href="{{ $href }}">
    @endforeach
    @foreach ($extensionJs as $src)
        <script src="{{ $src }}" defer></script>
    @endforeach
    @if (! empty($seo['json_ld']))
        <script type="application/ld+json">{!! json_encode($seo['json_ld'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
</head>
<body class="storefront-body min-h-screen flex flex-col">
<header class="border-b border-sf-line bg-white/90 backdrop-blur sticky top-0 z-40">
    <div class="sf-container flex items-center justify-between gap-4 py-4">
        <div>
            <a href="{{ route('storefront.home') }}" class="sf-display text-xl font-semibold tracking-tight sm:text-2xl">{{ $storeName }}</a>
            <div class="text-xs font-medium uppercase tracking-wide text-sf-accent">Starter theme</div>
        </div>
        <form action="{{ route('storefront.search') }}" method="get" class="hidden flex-1 max-w-md md:block">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products" class="sf-input">
        </form>
        <nav class="hidden items-center gap-5 text-sm font-medium lg:flex">
            <a href="{{ route('storefront.products.index') }}" class="hover:text-sf-accent">Products</a>
            <a href="{{ route('storefront.categories.index') }}" class="hover:text-sf-accent">Categories</a>
            <a href="{{ route('storefront.brands.index') }}" class="hover:text-sf-accent">Brands</a>
            @if ($onlineOrdering ?? true)
                <a href="{{ route('storefront.cart') }}" class="hover:text-sf-accent">Cart</a>
            @endif
            <a href="{{ route('storefront.contact') }}" class="hover:text-sf-accent">Contact</a>
            @if ($customerLogin ?? true)
                @auth('customer')
                    <a href="{{ route('customer.dashboard') }}" class="sf-btn-secondary py-2">Account</a>
                @else
                    <a href="{{ route('customer.login') }}" class="sf-btn-secondary py-2">Account</a>
                @endauth
            @endif
        </nav>
        <button type="button" class="sf-btn-secondary lg:hidden" data-nav-toggle aria-label="Menu">Menu</button>
    </div>
    <div class="sf-container hidden border-t border-sf-line py-3 lg:hidden" data-nav-panel>
        <form action="{{ route('storefront.search') }}" method="get" class="mb-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products" class="sf-input">
        </form>
        <div class="flex flex-col gap-3 text-sm font-medium">
            <a href="{{ route('storefront.products.index') }}">Products</a>
            <a href="{{ route('storefront.categories.index') }}">Categories</a>
            <a href="{{ route('storefront.brands.index') }}">Brands</a>
            @if ($onlineOrdering ?? true)
                <a href="{{ route('storefront.cart') }}">Cart</a>
            @endif
            <a href="{{ route('storefront.contact') }}">Contact</a>
            @if ($customerLogin ?? true)
                <a href="{{ auth('customer')->check() ? route('customer.dashboard') : route('customer.login') }}">Account</a>
            @endif
        </div>
    </div>
</header>

<main class="flex-1 py-8 sm:py-10">
    @if (session('status'))
        <div class="sf-container mb-6">
            <div class="rounded-xl border border-sf-accent/20 bg-sf-accent-soft px-4 py-3 text-sm text-sf-accent">{{ session('status') }}</div>
        </div>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="sf-container mb-6">
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
    @yield('content')
</main>

<footer class="mt-auto border-t border-sf-line bg-white py-10">
    <div class="sf-container grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <div class="sf-display text-lg font-semibold">{{ $storeName }}</div>
            @if (filled($store?->description))
                <p class="mt-2 text-sm text-sf-muted">{{ $store->description }}</p>
            @endif
        </div>
        <div class="text-sm">
            <div class="font-semibold">Shop</div>
            <div class="mt-2 flex flex-col gap-2 text-sf-muted">
                <a href="{{ route('storefront.products.index') }}">All products</a>
                <a href="{{ route('storefront.categories.index') }}">Categories</a>
                <a href="{{ route('storefront.brands.index') }}">Brands</a>
                <a href="{{ route('storefront.contact') }}">Contact</a>
                <a href="{{ route('storefront.pages.show', 'about') }}">About</a>
                <a href="{{ route('storefront.pages.show', 'privacy') }}">Privacy</a>
                <a href="{{ route('storefront.pages.show', 'terms') }}">Terms</a>
                <a href="{{ route('storefront.pages.show', 'shipping') }}">Shipping</a>
                <a href="{{ route('storefront.pages.show', 'returns') }}">Returns</a>
            </div>
        </div>
        <div class="text-sm text-sf-muted">
            @if ($store?->contactEmail)
                <div>{{ $store->contactEmail }}</div>
            @endif
            @if ($store?->contactPhone)
                <div class="mt-1">{{ $store->contactPhone }}</div>
            @endif
            <div class="mt-4 flex items-center gap-2">© {{ date('Y') }} <x-vendor-logo size="sm" /></div>
            <div class="mt-2">
                Build with
                <a href="{{ app(\App\Services\MgOne\VendorOfferCatalog::class)->vendor()['product_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-sf-ink hover:underline">MGV Commerce</a>
            </div>
        </div>
    </div>
</footer>
</body>
</html>
