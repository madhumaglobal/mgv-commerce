@php
    $image = $product->primaryImage?->url();
    $card = $productCards[$product->id] ?? ['price' => $product->displayPrice(), 'compare_at' => null, 'available' => true, 'quick_add_variant_id' => null];
    $discount = $card['compare_at'] ? (int) round((1 - ((float) $card['price'] / (float) $card['compare_at'])) * 100) : 0;
    $productUrl = route('storefront.products.show', $product->slug);
    $shape = ['square' => 'aspect-square', 'portrait' => 'aspect-[4/5]', 'landscape' => 'aspect-[4/3]'][$appearance['image_shape']];
@endphp
<article class="sf-product-card group">
    <a href="{{ $productUrl }}" class="sf-product-media relative block overflow-hidden bg-sf-subtle {{ $shape }}" tabindex="-1" aria-hidden="true">
        @if ($image)
            <img src="{{ $image }}" alt="" class="size-full object-cover transition duration-300 group-hover:scale-[1.04]" loading="lazy">
        @else
            @include('theme::partials.placeholder', ['name' => $product->name])
        @endif
        <span class="absolute top-2 left-2 flex flex-col items-start gap-1">
            @if (! $card['available'])
                <span class="rounded-sf-sm bg-sf-ink px-2 py-0.5 text-[11px] font-semibold text-sf-canvas">Out of stock</span>
            @elseif ($showPrices && $card['compare_at'])
                <span class="rounded-sf-sm bg-sf-warm px-2 py-0.5 text-[11px] font-semibold text-sf-on-warm">{{ $discount > 0 ? '-'.$discount.'%' : 'Sale' }}</span>
            @endif
        </span>
    </a>
    <div class="sf-product-body flex flex-1 flex-col gap-1 p-3 sm:p-4">
        @if ($product->brand)
            <div class="truncate text-xs font-medium tracking-wide text-sf-muted uppercase">{{ $product->brand->name }}</div>
        @endif
        <h3 class="line-clamp-2 text-sm leading-snug font-medium sm:text-[15px]">
            <a href="{{ $productUrl }}" class="transition-colors hover:text-sf-accent">{{ $product->name }}</a>
        </h3>
        @if ($showPrices)
            <div class="mt-auto flex flex-wrap items-baseline gap-x-2 pt-2">
                @if ($card['price'])
                    <span class="text-sm font-semibold sm:text-base">{{ $currencySymbol }}{{ \App\Core\Support\Money::format($card['price']) }}@if ($product->soldByWeight())<span class="text-xs font-normal text-sf-muted sm:text-sm"> / {{ $product->quantityUnit() }}</span>@endif</span>
                    @if ($card['compare_at'])
                        <s class="text-xs text-sf-muted sm:text-sm"><span class="sr-only">Regular price</span>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($card['compare_at']) }}</s>
                    @endif
                @else
                    <span class="text-sf-muted">—</span>
                @endif
            </div>
        @else
            <div class="mt-auto"></div>
        @endif
        @if (($onlineOrdering ?? true) && $card['available'])
            @if ($card['quick_add_variant_id'])
                <form method="post" action="{{ route('storefront.cart.items.store') }}" class="pt-2">
                    @csrf
                    <input type="hidden" name="variant_id" value="{{ $card['quick_add_variant_id'] }}">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="stay" value="1">
                    <button type="submit" class="sf-btn-secondary min-h-9 w-full px-2 py-1.5 text-xs sm:text-sm" aria-label="Add {{ $product->name }} to cart">
                        @include('theme::partials.icon', ['icon' => 'plus', 'size' => 'size-4'])
                        Add to cart
                    </button>
                </form>
            @elseif ($product->isVariable())
                <div class="pt-2">
                    <a href="{{ $productUrl }}" class="sf-btn-secondary min-h-9 w-full px-2 py-1.5 text-xs sm:text-sm">Choose options</a>
                </div>
            @endif
        @endif
    </div>
</article>
