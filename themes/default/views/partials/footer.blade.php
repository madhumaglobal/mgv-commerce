@php
    $compact = $appearance['footer_layout'] === 'compact';
    $columns = array_flip($appearance['footer_columns']);
    $footerText = $appearance['footer_description'] ?: ($store?->description ?? '');
    $footerSocial = $appearance['footer_show_social'] && $socialLinks !== [];
    $footerContact = isset($columns['contact']) && $appearance['footer_show_contact'] && (filled($store?->contactEmail) || filled($store?->contactPhone) || $storeAddress !== []);
    $footerHeading = 'mb-3 text-sm font-semibold';
    $footerLink = 'opacity-75 transition hover:opacity-100 hover:underline underline-offset-4';
@endphp

<footer class="mt-auto border-t border-sf-footer-ink/10 bg-sf-footer text-sf-footer-ink" data-footer-layout="{{ $appearance['footer_layout'] }}">
    @if ($compact)
        <div class="sf-container flex flex-col gap-5 py-6 text-sm lg:flex-row lg:items-center lg:justify-between lg:gap-10">
            @if (isset($columns['about']))
                <div class="max-w-md lg:w-64 lg:shrink-0">
                    @include('theme::partials.logo', ['logoSurface' => 'footer'])
                    @if (filled($footerText))
                        <p class="mt-2 opacity-75">{{ Str::limit($footerText, 140) }}</p>
                    @endif
                </div>
            @endif
            <nav class="flex flex-wrap gap-x-5 gap-y-2 lg:flex-1" aria-label="Footer">
                @if (isset($columns['shop']))
                    <a class="{{ $footerLink }}" href="{{ route('storefront.products.index') }}">All products</a>
                    <a class="{{ $footerLink }}" href="{{ route('storefront.categories.index') }}">Categories</a>
                    <a class="{{ $footerLink }}" href="{{ route('storefront.brands.index') }}">Brands</a>
                @endif
                @foreach ($footerPages as $footerPage)
                    <a class="{{ $footerLink }}" href="{{ route('storefront.pages.show', $footerPage->slug) }}">{{ $footerPage->title }}</a>
                @endforeach
                @if (isset($columns['contact']))
                    <a class="{{ $footerLink }}" href="{{ route('storefront.contact') }}">Contact</a>
                    @if ($footerContact)
                        <span class="mt-1 flex basis-full flex-wrap gap-x-5 gap-y-1 text-xs">
                            @if (filled($store?->contactEmail))
                                <a class="{{ $footerLink }}" href="mailto:{{ $store->contactEmail }}">{{ $store->contactEmail }}</a>
                            @endif
                            @if ($storePhoneHref)
                                <a class="{{ $footerLink }}" href="{{ $storePhoneHref }}">{{ $store->contactPhone }}</a>
                            @endif
                            @if ($storeAddress !== [])
                                <span class="opacity-75">{{ implode(', ', $storeAddress) }}</span>
                            @endif
                        </span>
                    @endif
                @endif
            </nav>
            @if ($footerSocial)
                <div class="shrink-0">@include('theme::partials.social-links')</div>
            @endif
        </div>
    @else
        <div class="sf-container flex flex-wrap gap-x-12 gap-y-10 py-12 sm:py-14">
            @if (isset($columns['about']))
                <div class="flex basis-full flex-col gap-4 lg:max-w-sm lg:flex-2 lg:basis-64">
                    @include('theme::partials.logo', ['logoSurface' => 'footer'])
                    @if (filled($footerText))
                        <p class="text-sm leading-relaxed opacity-75">{{ $footerText }}</p>
                    @endif
                    @if ($footerSocial)
                        @include('theme::partials.social-links')
                    @endif
                </div>
            @elseif ($footerSocial)
                <div class="basis-full">
                    @include('theme::partials.social-links')
                </div>
            @endif

            @if (isset($columns['shop']))
                <div class="min-w-36 flex-1 text-sm">
                    <h2 class="{{ $footerHeading }}">Shop</h2>
                    <ul class="flex flex-col gap-2.5">
                        <li><a class="{{ $footerLink }}" href="{{ route('storefront.products.index') }}">All products</a></li>
                        <li><a class="{{ $footerLink }}" href="{{ route('storefront.categories.index') }}">Categories</a></li>
                        <li><a class="{{ $footerLink }}" href="{{ route('storefront.brands.index') }}">Brands</a></li>
                        <li><a class="{{ $footerLink }}" href="{{ route('storefront.contact') }}">Contact</a></li>
                    </ul>
                </div>
            @endif

            @if ($footerPages->isNotEmpty())
                <div class="min-w-36 flex-1 text-sm">
                    <h2 class="{{ $footerHeading }}">Information</h2>
                    <ul class="flex flex-col gap-2.5">
                        @foreach ($footerPages as $footerPage)
                            <li><a class="{{ $footerLink }}" href="{{ route('storefront.pages.show', $footerPage->slug) }}">{{ $footerPage->title }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (isset($columns['contact']) && ($footerContact || ! isset($columns['shop'])))
                <div class="min-w-52 flex-1 text-sm">
                    <h2 class="{{ $footerHeading }}">Contact</h2>
                    <ul class="flex flex-col gap-2.5">
                        @if ($footerContact)
                            @if (filled($store?->contactEmail))
                                <li class="flex gap-2.5">@include('theme::partials.icon', ['icon' => 'mail', 'size' => 'mt-0.5 size-4 opacity-60'])<a class="{{ $footerLink }} break-all" href="mailto:{{ $store->contactEmail }}">{{ $store->contactEmail }}</a></li>
                            @endif
                            @if ($storePhoneHref)
                                <li class="flex gap-2.5">@include('theme::partials.icon', ['icon' => 'phone', 'size' => 'mt-0.5 size-4 opacity-60'])<a class="{{ $footerLink }}" href="{{ $storePhoneHref }}">{{ $store->contactPhone }}</a></li>
                            @endif
                            @if ($storeAddress !== [])
                                <li class="flex gap-2.5">@include('theme::partials.icon', ['icon' => 'pin', 'size' => 'mt-0.5 size-4 opacity-60'])<span class="opacity-75">{!! collect($storeAddress)->map(fn ($line) => e($line))->implode('<br>') !!}</span></li>
                            @endif
                        @else
                            <li><a class="{{ $footerLink }}" href="{{ route('storefront.contact') }}">Send us a message</a></li>
                        @endif
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <div class="border-t border-sf-footer-ink/10">
        <div class="sf-container flex flex-col gap-2 py-5 text-xs sm:flex-row sm:items-center sm:justify-between sm:text-sm">
            <span class="opacity-75">{{ $appearance['footer_copyright'] ?: '© '.date('Y').' '.$storeName }}</span>
            <span>
                Built with
                <a href="{{ $vendorProductUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold hover:underline">MGV Commerce</a>
            </span>
        </div>
    </div>
</footer>
