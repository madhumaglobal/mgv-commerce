<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => $appearance['color_mode'] === 'dark']) data-color-mode="{{ $appearance['color_mode'] }}" data-card-style="{{ $appearance['card_style'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if (in_array($appearance['color_mode'], ['device', 'toggle'], true))
        <script data-color-mode-init>
            (function () {
                var root = document.documentElement;
                var dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (root.dataset.colorMode === 'toggle') {
                    var saved = null;
                    try { saved = @if ($appearancePreview) null @else localStorage.getItem('mgv-color-mode') @endif; } catch (e) {}
                    dark = saved === 'dark';
                }
                root.classList.toggle('dark', dark);
            })();
        </script>
    @endif
    @php
        $seo = $seo ?? [];
        $pageTitle = trim(($seo['title'] ?? '') !== '' ? $seo['title'].' · '.$storeName : $storeName);
        $description = $seo['description']
            ?? (($store?->seo['meta_description'] ?? null) ?: null)
            ?: ($store?->description ?? 'Shop '.$storeName);
        $canonical = $seo['canonical'] ?? url()->current();
        $assets = ! empty($themeAssets) ? $themeAssets : [
            'themes/default/assets/css/storefront.css',
            'themes/default/assets/js/storefront.js',
        ];
        $extensionCss = $mgvExtensionCss ?? [];
        $extensionJs = $mgvExtensionJs ?? [];
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $description), 160) }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if ($storeFaviconUrl)
        <link rel="icon" href="{{ $storeFaviconUrl }}">
    @endif
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $description), 160) }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:type" content="{{ ($seo['json_ld']['@type'] ?? null) === 'Product' ? 'product' : 'website' }}">
    @if (! empty($seo['og_image']))
        <meta property="og:image" content="{{ $seo['og_image'] }}">
    @endif
    @if ($appearanceFonts !== [])
        @fonts($appearanceFonts)
    @endif
    @vite($assets)
    <style data-appearance-styles>{!! $appearanceCss !!}</style>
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
<body class="storefront-body flex min-h-screen flex-col">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:rounded-sf focus:bg-sf-panel focus:px-4 focus:py-2">Skip to content</a>

@if ($focusedLayout)
    <header class="border-b border-sf-line bg-sf-header text-sf-header-ink">
        <div class="sf-container flex h-16 items-center justify-between gap-4">
            @include('theme::partials.logo')
            <span class="flex shrink-0 items-center gap-2 text-sm font-medium">
                @include('theme::partials.icon', ['icon' => 'lock', 'size' => 'size-4'])
                Secure checkout
            </span>
        </div>
    </header>
@else
    @include('theme::partials.header')
@endif

<main id="main-content" @class(['flex-1', 'pb-16 sm:pb-20', 'pt-6 sm:pt-8' => ! View::hasSection('flush')])>
    @if (session('status'))
        <div @class(['sf-container mb-6', 'pt-6' => View::hasSection('flush')])>
            <div class="sf-alert sf-alert-success flex flex-wrap items-center justify-between gap-3" role="status">
                <span>{{ session('status') }}</span>
                @if (session('show_cart_link') && ($onlineOrdering ?? true))
                    <a href="{{ route('storefront.cart') }}" class="font-semibold underline underline-offset-4">View cart</a>
                @endif
            </div>
        </div>
    @endif
    @if (isset($errors) && $errors->any())
        <div @class(['sf-container mb-6', 'pt-6' => View::hasSection('flush')])>
            <div class="sf-alert sf-alert-danger" role="alert">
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

@if ($focusedLayout)
    <footer class="mt-auto border-t border-sf-line py-6 text-sm text-sf-muted">
        <div class="sf-container flex flex-wrap items-center justify-between gap-2">
            <span>{{ $appearance['footer_copyright'] ?: '© '.date('Y').' '.$storeName }}</span>
            <a href="{{ route('storefront.contact') }}" class="hover:text-sf-ink">Need help? Contact us</a>
        </div>
    </footer>
@else
    @include('theme::partials.footer')

    @if (View::hasSection('sticky-bar'))
        <div class="h-[4.5rem] lg:hidden" aria-hidden="true"></div>
    @endif

    <button type="button" class="fixed right-4 z-30 flex size-11 cursor-pointer items-center justify-center rounded-full border border-sf-line bg-sf-panel text-sf-ink shadow-lg transition hover:border-sf-accent hover:text-sf-accent {{ View::hasSection('sticky-bar') ? 'bottom-24 lg:bottom-6' : 'bottom-6' }}" data-back-to-top aria-label="Back to top" hidden>
        @include('theme::partials.icon', ['icon' => 'up'])
    </button>
@endif
</body>
</html>
