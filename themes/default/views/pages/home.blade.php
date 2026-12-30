@extends('theme::layouts.storefront')

@if (collect($sections)->first() && collect($sections)->first()['section']->type->value === 'hero_banner')
    @section('flush', '1')
@endif

@section('content')
    @php $hasHeading = false; @endphp
    <div class="flex flex-col gap-14 sm:gap-20">
        @forelse ($sections as $item)
            @php
                $section = $item['section'];
                $payload = $item['payload'];
                $type = $section->type->value;
            @endphp

            @if ($type === 'hero_banner')
                @php $hasHeading = true; @endphp
                <section class="border-b border-sf-line bg-sf-subtle">
                    <div class="sf-container grid items-center gap-8 py-10 sm:py-14 lg:grid-cols-2 lg:gap-16 lg:py-20">
                        <div class="flex flex-col items-start gap-5">
                            <span class="inline-flex items-center rounded-full bg-sf-warm-soft px-3 py-1 text-xs font-semibold tracking-wide text-sf-warm uppercase">{{ $storeName }}</span>
                            <h1 class="sf-display text-4xl leading-[1.1] font-semibold text-balance sm:text-5xl lg:text-6xl">
                                {{ $payload['heading'] ?: 'Welcome to '.$storeName }}
                            </h1>
                            @if ($heroText = ($payload['subheading'] ?? null) ?: $store?->description)
                                <p class="max-w-xl text-base leading-relaxed text-sf-muted sm:text-lg">{{ $heroText }}</p>
                            @endif
                            <div class="mt-2 flex flex-wrap gap-3">
                                <x-theme::button :href="url($payload['cta_url'] ?: '/products')" class="min-h-12 px-6">
                                    {{ $payload['cta_label'] ?: 'Shop products' }}
                                    @include('theme::partials.icon', ['icon' => 'arrow', 'size' => 'size-4'])
                                </x-theme::button>
                                <x-theme::button href="{{ route('storefront.categories.index') }}" variant="secondary" class="min-h-12 px-6">Browse categories</x-theme::button>
                            </div>
                        </div>
                        <div class="aspect-[4/3] overflow-hidden rounded-sf-lg border border-sf-line bg-sf-panel shadow-sm">
                            @if (! empty($payload['image_url']))
                                <img src="{{ $payload['image_url'] }}" alt="" class="size-full object-cover" fetchpriority="high">
                            @else
                                <div class="relative flex size-full items-center justify-center overflow-hidden bg-sf-accent-soft" aria-hidden="true">
                                    <div class="absolute -top-16 -right-16 size-64 rounded-full bg-sf-accent/15"></div>
                                    <div class="absolute -bottom-20 -left-12 size-72 rounded-full bg-sf-warm/10"></div>
                                    <div class="relative flex size-28 items-center justify-center rounded-full bg-sf-panel text-sf-accent shadow-lg sm:size-36">
                                        @include('theme::partials.icon', ['icon' => 'cart', 'size' => 'size-12 sm:size-16'])
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @elseif (in_array($type, ['featured_products', 'latest_products', 'best_sellers'], true))
                @if (($payload['products'] ?? collect())->isNotEmpty())
                    <section class="sf-container">
                        @include('theme::partials.section-header', ['title' => $payload['title'], 'link' => route('storefront.products.index'), 'linkLabel' => 'View all'])
                        @include('theme::partials.product-list', ['products' => $payload['products'], 'gridSidebar' => false])
                    </section>
                @endif
            @elseif ($type === 'featured_categories')
                @if (($payload['categories'] ?? collect())->isNotEmpty())
                    <section class="sf-container">
                        @include('theme::partials.section-header', ['title' => $payload['title'], 'link' => route('storefront.categories.index'), 'linkLabel' => 'All categories'])
                        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                            @foreach ($payload['categories'] as $category)
                                @include('theme::partials.category-tile', ['tile' => $category, 'detailed' => false])
                            @endforeach
                        </div>
                    </section>
                @endif
            @elseif ($type === 'brand_showcase')
                @if (($payload['brands'] ?? collect())->isNotEmpty())
                    <section class="sf-container">
                        @include('theme::partials.section-header', ['title' => $payload['title'], 'link' => route('storefront.brands.index'), 'linkLabel' => 'All brands'])
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-6">
                            @foreach ($payload['brands'] as $brand)
                                @include('theme::partials.brand-tile', ['tile' => $brand, 'detailed' => false])
                            @endforeach
                        </div>
                    </section>
                @endif
            @elseif ($type === 'promotional_banner' && ! empty($payload['banner']))
                @php $bannerImage = $payload['banner']->imageUrl(); @endphp
                <section class="sf-container">
                    <a href="{{ url($payload['banner']->link_url ?: '/products') }}" class="group relative isolate flex min-h-56 overflow-hidden rounded-sf-lg bg-sf-accent text-sf-on-accent sm:min-h-72">
                        @if ($bannerImage)
                            <img src="{{ $bannerImage }}" alt="" class="absolute inset-0 -z-10 size-full object-cover transition duration-500 group-hover:scale-[1.03]" loading="lazy">
                            <span class="absolute inset-0 -z-10 bg-gradient-to-r from-black/75 via-black/45 to-transparent"></span>
                        @else
                            <span class="absolute -right-10 -bottom-10 -z-10 opacity-15" aria-hidden="true">@include('theme::partials.icon', ['icon' => 'image', 'size' => 'size-56'])</span>
                        @endif
                        <div @class(['flex max-w-2xl flex-col justify-center gap-3 p-7 sm:p-12', 'text-white' => $bannerImage])>
                            <h2 class="sf-display text-2xl font-semibold sm:text-4xl">{{ $payload['title'] ?: $payload['banner']->title }}</h2>
                            @if ($payload['banner']->subtitle)
                                <p class="text-sm opacity-90 sm:text-base">{{ $payload['banner']->subtitle }}</p>
                            @endif
                            @if ($payload['banner']->link_label)
                                <span class="mt-2 inline-flex items-center gap-2 text-sm font-semibold">{{ $payload['banner']->link_label }} @include('theme::partials.icon', ['icon' => 'arrow', 'size' => 'size-4 transition group-hover:translate-x-1'])</span>
                            @endif
                        </div>
                    </a>
                </section>
            @elseif ($type === 'custom_text')
                <section class="sf-container">
                    <div class="mx-auto max-w-3xl">
                        @if (! empty($payload['title']))
                            <h2 class="sf-section-title mb-5">{{ $payload['title'] }}</h2>
                        @endif
                        <div class="sf-prose text-base text-sf-muted sm:text-lg">
                            {!! $payload['body'] !!}
                        </div>
                    </div>
                </section>
            @endif
        @empty
            @php $hasHeading = true; @endphp
            <div class="sf-container">
                <h1 class="sf-page-title mb-6">{{ $storeName }}</h1>
                <x-theme::empty-state title="Welcome" description="Explore our catalog to find what you need.">
                    <x-theme::button href="{{ route('storefront.products.index') }}">Shop products</x-theme::button>
                </x-theme::empty-state>
            </div>
        @endforelse

        @unless ($onlineOrdering ?? true)
            <div class="sf-container">
                @include('theme::partials.offline-prompt')
            </div>
        @endunless
    </div>
    @unless ($hasHeading)
        <h1 class="sr-only">{{ $storeName }}</h1>
    @endunless
@endsection
