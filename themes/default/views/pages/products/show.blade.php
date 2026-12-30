@extends('theme::layouts.storefront')

@php
    $images = $product->images;
    $primary = $images->firstWhere('is_primary', true) ?? $images->first();
    $activeVariants = $product->variants->where('is_active', true)->values();
    $selected = $selectedVariant;
    $selectedAvailability = $selected
        ? ($availability[$selected->id] ?? ['available' => false, 'label' => 'Unavailable'])
        : ['available' => false, 'label' => 'Unavailable'];
    $money = fn ($amount) => $currencySymbol.\App\Core\Support\Money::format($amount);
    $shownVariant = $selected ?? $product->displayVariant();
    $compareAt = $shownVariant?->compareAtPrice();
    $unit = $product->soldByWeight() ? $product->quantityUnit() : null;
    $canBuy = ($onlineOrdering ?? true) && $selected && ($selectedAvailability['available'] ?? false);
    $crumbCategory = $product->categories->first();
    $crumbs = [$crumbCategory ? [$crumbCategory->name, route('storefront.categories.show', $crumbCategory->slug)] : ['Products', route('storefront.products.index')], [$product->name, null]];
    $tabs = array_filter(['description' => filled($product->description) ? 'Description' : null, 'specifications' => $specifications !== [] ? 'Specifications' : null]);
@endphp

@if ($canBuy)
    @section('sticky-bar', '1')
@endif

@section('content')
    <div class="sf-container">
        @include('theme::partials.breadcrumbs', ['crumbs' => $crumbs])

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:gap-12" data-product>
            <div class="flex flex-col gap-3 lg:sticky lg:top-28 lg:flex-row-reverse lg:self-start" data-product-gallery>
                <div class="group relative aspect-square flex-1 overflow-hidden rounded-sf-lg border border-sf-line bg-sf-subtle">
                    @if ($primary)
                        <button type="button" class="block size-full cursor-zoom-in" data-gallery-zoom aria-label="Enlarge image">
                            <img data-gallery-main src="{{ $primary->url() }}" alt="{{ $primary->alt ?: $product->name }}" class="size-full object-cover">
                            <span class="absolute right-3 bottom-3 flex size-9 items-center justify-center rounded-full bg-white/90 text-gray-800 shadow">@include('theme::partials.icon', ['icon' => 'zoom', 'size' => 'size-4'])</span>
                        </button>
                    @else
                        @include('theme::partials.placeholder', ['name' => $product->name])
                    @endif
                </div>
                @if ($images->count() > 1)
                    <div class="flex gap-2 overflow-x-auto p-0.5 lg:max-h-[36rem] lg:w-20 lg:shrink-0 lg:flex-col lg:overflow-x-visible lg:overflow-y-auto">
                        @foreach ($images as $image)
                            <button type="button" class="size-16 shrink-0 cursor-pointer overflow-hidden rounded-sf border-2 border-transparent opacity-70 transition hover:opacity-100 aria-pressed:border-sf-accent aria-pressed:opacity-100 lg:size-auto lg:aspect-square lg:w-full" data-gallery-thumb data-src="{{ $image->url() }}" data-alt="{{ $image->alt ?: $product->name }}" aria-pressed="{{ $primary && $primary->id === $image->id ? 'true' : 'false' }}" aria-label="View image {{ $loop->iteration }}">
                                <img src="{{ $image->url() }}" alt="" class="size-full object-cover" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex min-w-0 flex-col gap-5">
                <div class="flex flex-col gap-2">
                    @if ($product->brand)
                        <a href="{{ route('storefront.brands.show', $product->brand->slug) }}" class="w-fit text-xs font-semibold tracking-wider text-sf-muted uppercase hover:text-sf-accent">{{ $product->brand->name }}</a>
                    @endif
                    <h1 class="sf-page-title">{{ $product->name }}</h1>
                    <div class="flex flex-wrap items-center gap-3 text-sm text-sf-muted">
                        <span class="sf-status" data-variant-stock data-available="{{ ($selectedAvailability['available'] ?? false) ? '1' : '0' }}">{{ $selectedAvailability['label'] ?? 'Unavailable' }}</span>
                        <span>SKU: <span data-variant-sku>{{ $selected?->sku ?? $product->sku }}</span></span>
                    </div>
                </div>

                @if ($showPrices)
                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1 border-y border-sf-line py-4">
                        <span class="text-3xl font-semibold"><span data-variant-price>{{ $shownVariant ? $money($shownVariant->effectivePrice()) : '—' }}</span>@if ($unit)<span class="text-base font-normal text-sf-muted"> / {{ $unit }}</span>@endif</span>
                        <s class="text-lg text-sf-muted" data-variant-compare @if (! $compareAt) hidden @endif>{{ $compareAt ? $money($compareAt) : '' }}</s>
                    </div>
                @endif

                @if ($product->short_description)
                    <p class="leading-relaxed text-sf-muted">{{ $product->short_description }}</p>
                @endif

                @if ($product->isVariable())
                    @if ($activeVariants->isEmpty())
                        <div class="sf-alert sf-alert-danger">This product currently has no available variants.</div>
                    @else
                        <div data-variant-selector role="group" aria-labelledby="variant-label">
                            <div id="variant-label" class="mb-2.5 text-sm font-semibold">Choose an option</div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($activeVariants as $variant)
                                    @php
                                        $stock = $availability[$variant->id] ?? ['available' => false, 'label' => 'Unavailable'];
                                        $optionLabel = $variant->attributeValues->isNotEmpty()
                                            ? $variant->attributeValues->map(fn ($v) => $v->label)->join(' / ')
                                            : ($variant->name ?: $variant->sku);
                                        $variantCompare = $variant->compareAtPrice();
                                    @endphp
                                    <button
                                        type="button"
                                        class="min-h-10 cursor-pointer rounded-sf border border-sf-line bg-sf-panel px-3.5 py-2 text-sm font-medium transition hover:border-sf-ink/40 aria-pressed:border-sf-accent aria-pressed:bg-sf-accent-soft aria-pressed:text-sf-accent {{ ($stock['available'] ?? false) ? '' : 'text-sf-muted line-through' }}"
                                        data-variant-option
                                        data-variant-id="{{ $variant->id }}"
                                        @if ($showPrices)
                                            data-price="{{ $money($variant->effectivePrice()) }}"
                                            data-compare="{{ $variantCompare ? $money($variantCompare) : '' }}"
                                        @endif
                                        data-sku="{{ $variant->sku }}"
                                        data-available="{{ ($stock['available'] ?? false) ? '1' : '0' }}"
                                        data-stock-label="{{ $stock['label'] ?? 'Unavailable' }}"
                                        aria-pressed="{{ $selected?->id === $variant->id ? 'true' : 'false' }}"
                                    >{{ $optionLabel }}@unless ($stock['available'] ?? false)<span class="sr-only"> ({{ $stock['label'] ?? 'Unavailable' }})</span>@endunless</button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($product->variants->contains('is_active', false))
                        <p class="text-sm text-sf-muted">Some options are temporarily unavailable and are hidden from selection.</p>
                    @endif
                @elseif (! $productAvailable)
                    <div class="sf-alert sf-alert-danger">This product is currently unavailable.</div>
                @endif

                @if (! ($onlineOrdering ?? true))
                    @include('theme::partials.offline-prompt', ['promptClass' => 'sm:flex-col! sm:items-stretch!'])
                @elseif ($canBuy)
                    <form id="add-to-cart" method="post" action="{{ route('storefront.cart.items.store') }}" class="flex flex-col gap-2" data-add-to-cart>
                        @csrf
                        <input type="hidden" name="variant_id" value="{{ $selected->id }}" data-variant-id>
                        <label for="cart-quantity" class="text-sm font-semibold">{{ $unit ? 'Quantity ('.$unit.')' : 'Quantity' }}</label>
                        <div class="flex flex-wrap gap-3">
                            @include('theme::partials.stepper', ['stepperId' => 'cart-quantity', 'stepperValue' => 1, 'stepperMin' => $unit ? '0.001' : '1', 'stepperStep' => $unit ? '0.001' : '1', 'stepperClass' => ''])
                            <button type="submit" class="sf-btn h-12 min-w-44 flex-1 px-8 sm:flex-none">
                                @include('theme::partials.icon', ['icon' => 'cart', 'size' => 'size-4'])
                                Add to cart
                            </button>
                        </div>
                        @error('cart')<p class="sf-error">{{ $message }}</p>@enderror
                    </form>
                @endif

                @if ($policyPages->isNotEmpty())
                    <div class="flex flex-wrap gap-x-6 gap-y-2 rounded-sf border border-sf-line px-4 py-3 text-sm">
                        @if ($policyPages->has('shipping'))
                            <a href="{{ route('storefront.pages.show', 'shipping') }}" class="inline-flex items-center gap-2 text-sf-muted hover:text-sf-accent">@include('theme::partials.icon', ['icon' => 'truck', 'size' => 'size-4'])Shipping information</a>
                        @endif
                        @if ($policyPages->has('returns'))
                            <a href="{{ route('storefront.pages.show', 'returns') }}" class="inline-flex items-center gap-2 text-sf-muted hover:text-sf-accent">@include('theme::partials.icon', ['icon' => 'return', 'size' => 'size-4'])Returns and refunds</a>
                        @endif
                    </div>
                @endif

                @if ($product->categories->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-sf-muted">Categories:</span>
                        @foreach ($product->categories as $category)
                            <a href="{{ route('storefront.categories.show', $category->slug) }}" class="sf-chip px-2.5 py-1 text-xs">{{ $category->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($tabs !== [])
            <section class="mt-12 lg:mt-16" data-tabs>
                <div class="flex gap-6 border-b border-sf-line" role="tablist" aria-label="Product information">
                    @foreach ($tabs as $key => $label)
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}" class="-mb-px cursor-pointer border-b-2 border-transparent pb-3 text-sm font-semibold text-sf-muted transition hover:text-sf-ink aria-selected:border-sf-accent aria-selected:text-sf-ink sm:text-base">{{ $label }}</button>
                    @endforeach
                </div>
                @if (isset($tabs['description']))
                    <div id="panel-description" role="tabpanel" aria-labelledby="tab-description" class="sf-prose max-w-3xl pt-6 text-sf-muted">
                        {!! nl2br(e($product->description)) !!}
                    </div>
                @endif
                @if (isset($tabs['specifications']))
                    <div id="panel-specifications" role="tabpanel" aria-labelledby="tab-specifications" class="max-w-3xl pt-6" @if (isset($tabs['description'])) hidden @endif>
                        <dl class="divide-y divide-sf-line overflow-hidden rounded-sf-lg border border-sf-line text-sm">
                            @foreach ($specifications as $label => $value)
                                <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                                    <dt class="bg-sf-subtle px-4 py-3 font-medium">{{ $label }}</dt>
                                    <dd class="px-4 py-3">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </section>
        @endif

        @if ($product->relatedProducts->isNotEmpty())
            <section class="mt-16">
                <h2 class="sf-section-title mb-6">Related products</h2>
                @include('theme::partials.product-list', ['products' => $product->relatedProducts, 'gridSidebar' => false])
            </section>
        @endif
    </div>

    @if ($canBuy)
        <div class="fixed inset-x-0 bottom-0 z-30 flex items-center gap-3 border-t border-sf-line bg-sf-panel px-4 py-3 shadow-[0_-4px_16px_rgb(0_0_0/0.06)] lg:hidden" data-sticky-cart>
            @if ($showPrices)
                <span class="min-w-0 flex-1 truncate font-semibold" data-variant-price>{{ $money($shownVariant->effectivePrice()) }}</span>
            @else
                <span class="min-w-0 flex-1 truncate font-semibold">{{ $product->name }}</span>
            @endif
            <button type="submit" form="add-to-cart" class="sf-btn">Add to cart</button>
        </div>
    @endif

    @if ($primary)
        <dialog class="sf-lightbox" aria-label="Enlarged product image" data-lightbox>
            <button type="button" class="absolute top-4 right-4 z-10 flex size-11 cursor-pointer items-center justify-center rounded-full bg-white text-gray-900" data-drawer-close aria-label="Close image">@include('theme::partials.icon', ['icon' => 'close'])</button>
            <div class="flex size-full cursor-zoom-out items-center justify-center p-4" data-drawer-close>
                <img alt="" class="max-h-full max-w-full object-contain" data-lightbox-image>
            </div>
        </dialog>
    @endif
@endsection
