@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container">
        <div class="mb-8">
            @include('theme::partials.breadcrumbs', ['crumbs' => [['Cart', null]]])
            <h1 class="sf-page-title">Your cart</h1>
        </div>

        @if (! empty($summary?->messages))
            <div class="mb-6 flex flex-col gap-2">
                @foreach ($summary->messages as $message)
                    <div class="sf-alert sf-alert-warning">{{ $message }}</div>
                @endforeach
            </div>
        @endif

        @if ($summary?->isEmpty())
            <x-theme::empty-state title="Your cart is empty" description="Browse the catalog and add products to get started.">
                <x-theme::button href="{{ route('storefront.products.index') }}">Continue shopping</x-theme::button>
            </x-theme::empty-state>
        @else
            <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div>
                    <ul class="divide-y divide-sf-line border-y border-sf-line">
                        @foreach ($summary->lines as $line)
                            @php $unit = $line->stock['unit'] ?? null; @endphp
                            <li class="flex gap-4 py-5 sm:gap-5">
                                <a href="{{ route('storefront.products.show', $line->productSlug) }}" class="size-20 shrink-0 overflow-hidden rounded-sf border border-sf-line bg-sf-subtle sm:size-28" tabindex="-1" aria-hidden="true">
                                    @if ($line->imageUrl)
                                        <img src="{{ $line->imageUrl }}" alt="" class="size-full object-cover">
                                    @else
                                        <span class="sf-placeholder font-semibold">{{ mb_strtoupper(mb_substr($line->productName, 0, 2)) }}</span>
                                    @endif
                                </a>
                                <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:justify-between">
                                    <div class="min-w-0">
                                        <a href="{{ route('storefront.products.show', $line->productSlug) }}" class="font-medium hover:text-sf-accent">{{ $line->productName }}</a>
                                        @if ($line->variantName)
                                            <div class="mt-0.5 text-sm text-sf-muted">{{ $line->variantName }}</div>
                                        @endif
                                        <div class="mt-0.5 text-xs text-sf-muted">SKU: {{ $line->sku }}</div>
                                        <div class="mt-1 text-sm text-sf-muted">{{ $currencySymbol }}{{ \App\Core\Support\Money::format($line->unitPrice) }}{{ $unit ? ' / '.$unit : ' each' }}</div>
                                        @if ($line->warning)
                                            <p class="mt-2 text-sm text-sf-warning">{{ $line->warning }}</p>
                                        @endif
                                        <div class="mt-3 flex flex-wrap items-center gap-3">
                                            <form method="post" action="{{ route('storefront.cart.items.update', $line->id) }}" class="flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                @include('theme::partials.stepper', [
                                                    'stepperId' => 'cart-item-'.$line->id,
                                                    'stepperValue' => \App\Core\Support\Quantity::format($line->quantity, (bool) $unit),
                                                    'stepperMin' => '0',
                                                    'stepperStep' => $unit ? '0.001' : '1',
                                                    'stepperClass' => 'h-10',
                                                ])
                                                @if ($unit)
                                                    <span class="text-xs text-sf-muted">{{ $unit }}</span>
                                                @endif
                                                <button type="submit" class="cursor-pointer text-sm font-medium text-sf-accent hover:underline" aria-label="Update quantity for {{ $line->productName }}">Update</button>
                                            </form>
                                            <form method="post" action="{{ route('storefront.cart.items.destroy', $line->id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sf-icon-btn size-9 text-sf-muted hover:text-sf-danger" aria-label="Remove {{ $line->productName }}">@include('theme::partials.icon', ['icon' => 'trash', 'size' => 'size-4'])</button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="font-semibold sm:text-right">{{ $currencySymbol }}{{ \App\Core\Support\Money::format($line->lineTotal) }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('storefront.products.index') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium text-sf-muted hover:text-sf-accent">@include('theme::partials.icon', ['icon' => 'left', 'size' => 'size-4'])Continue shopping</a>
                </div>

                <aside class="sf-card p-5 sm:p-6 lg:sticky lg:top-28">
                    <h2 class="text-lg font-semibold">Order summary</h2>
                    <dl class="mt-4 flex flex-col gap-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-sf-muted">Subtotal</dt>
                            <dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($summary->subtotal) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-sf-muted">Discount</dt>
                            <dd>−{{ $currencySymbol }}{{ \App\Core\Support\Money::format($summary->discount) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-sf-muted">{{ $summary->taxLabel }}</dt>
                            <dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($summary->tax) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-sf-muted">{{ $summary->shippingLabel }}</dt>
                            <dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($summary->shipping) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-sf-line pt-4 text-base font-semibold">
                            <dt>Total</dt>
                            <dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($summary->grandTotal) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 border-t border-sf-line pt-5">
                        @if ($summary->coupon)
                            <div class="flex items-start justify-between gap-3 rounded-sf bg-sf-accent-soft px-3 py-2.5 text-sm">
                                <div>
                                    <div class="font-semibold text-sf-accent">{{ $summary->coupon['code'] }}</div>
                                    <div class="text-xs text-sf-muted">{{ $summary->coupon['label'] }} (−{{ $currencySymbol }}{{ \App\Core\Support\Money::format($summary->coupon['amount']) }})</div>
                                </div>
                                <form method="post" action="{{ route('storefront.cart.coupon.destroy') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer text-xs font-medium text-sf-danger hover:underline">Remove coupon</button>
                                </form>
                            </div>
                        @else
                            <form method="post" action="{{ route('storefront.cart.coupon.apply') }}">
                                @csrf
                                <label class="sf-label" for="coupon-code">Coupon code</label>
                                <div class="flex gap-2">
                                    <input id="coupon-code" type="text" name="code" value="{{ old('code') }}" class="sf-input min-w-0" autocomplete="off">
                                    <button type="submit" class="sf-btn-secondary px-4">Apply</button>
                                </div>
                                @error('coupon')<p class="sf-error">{{ $message }}</p>@enderror
                            </form>
                        @endif
                    </div>

                    <x-theme::button href="{{ route('storefront.checkout') }}" class="mt-5 w-full">
                        Checkout
                        @include('theme::partials.icon', ['icon' => 'arrow', 'size' => 'size-4'])
                    </x-theme::button>
                </aside>
            </div>
        @endif
    </div>
@endsection
