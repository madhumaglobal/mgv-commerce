@php
    $logos = $storeLogoUrl ? ['light' => $storeLogoUrl, 'dark' => $storeLogoUrl] : $defaultLogos[$logoSurface ?? 'header'];
    $logoSize = $storeLogoUrl
        ? ['small' => 'h-8', 'medium' => 'h-10', 'large' => 'h-12'][$appearance['logo_size']]
        : ['small' => 'h-7', 'medium' => 'h-9', 'large' => 'h-11'][$appearance['logo_size']];
    $logoClass = 'w-auto min-w-0 max-w-full object-contain object-left sm:max-w-60 '.$logoSize.($appearance['show_store_name'] ? ' sm:shrink-0' : '');
@endphp
<a href="{{ route('storefront.home') }}" @class(['sf-display flex min-w-0 gap-2.5 text-lg font-semibold sm:text-xl', 'flex-col items-start' => ($logoSurface ?? 'header') === 'footer', 'items-center' => ($logoSurface ?? 'header') !== 'footer']) aria-label="{{ $storeName }}">
    <img src="{{ $logos['light'] }}" alt="" @class([$logoClass, 'dark:hidden' => $logos['dark'] !== $logos['light']])>
    @if ($logos['dark'] !== $logos['light'])
        <img src="{{ $logos['dark'] }}" alt="" class="{{ $logoClass }} hidden dark:block">
    @endif
    @if ($appearance['show_store_name'])
        <span class="truncate">{{ $storeName }}</span>
    @endif
</a>
