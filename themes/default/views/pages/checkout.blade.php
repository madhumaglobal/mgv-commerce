@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="sf-page-title">Checkout</h1>
                <p class="mt-2 text-sf-muted">Prices, shipping and tax are confirmed when you place your order.</p>
            </div>
        </div>

        @if ($errors->has('checkout'))
            <div class="mb-6 sf-alert sf-alert-danger">{{ $errors->first('checkout') }}</div>
        @endif

        @if ($summary?->isEmpty())
            <x-theme::empty-state
                title="Your cart is empty"
                description="Add products before starting checkout."
            >
                <x-theme::button href="{{ route('storefront.cart') }}" variant="secondary">Back to cart</x-theme::button>
                <x-theme::button href="{{ route('storefront.products.index') }}">Continue shopping</x-theme::button>
            </x-theme::empty-state>
        @else
        <form method="post" action="{{ route('storefront.checkout.store') }}" class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            @csrf
            <input type="hidden" name="placement_key" value="{{ old('placement_key', $placementKey) }}">
            <input type="hidden" name="coupon_code" value="{{ $summary->coupon['code'] ?? '' }}">

            <div class="space-y-6">
                <section class="sf-card space-y-5 p-5 sm:p-6">
                    <h2 class="flex items-center gap-3 text-lg font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-sf-accent text-sm text-sf-on-accent" aria-hidden="true">1</span>Customer information</h2>
                    @if ($customerLogin ?? true)
                        @guest('customer')
                            <p class="text-sm text-sf-muted">
                                Checking out as a guest.
                                <a href="{{ route('customer.login') }}" class="text-sf-accent underline">Sign in</a>
                                for a faster checkout.
                            </p>
                        @else
                            <p class="text-sm text-sf-muted">Signed in as {{ $customer->email }}.</p>
                        @endguest
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="sf-label" for="customer_name">Full name</label>
                            <input id="customer_name" name="customer_name" class="sf-input" required value="{{ old('customer_name', $customer->name ?? '') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="email">Email</label>
                            <input id="email" type="email" name="email" class="sf-input" required value="{{ old('email', $customer->email ?? '') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="phone">Phone</label>
                            <input id="phone" name="phone" class="sf-input" value="{{ old('phone', $customer->phone ?? '') }}">
                        </div>
                    </div>
                </section>

                <section class="sf-card space-y-5 p-5 sm:p-6">
                    <h2 class="flex items-center gap-3 text-lg font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-sf-accent text-sm text-sf-on-accent" aria-hidden="true">2</span>Billing address</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="sf-label" for="billing_name">Name</label>
                            <input id="billing_name" name="billing[name]" class="sf-input" required value="{{ old('billing.name', $customer->name ?? '') }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="sf-label" for="billing_line1">Address line 1</label>
                            <input id="billing_line1" name="billing[line1]" class="sf-input" required value="{{ old('billing.line1') }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="sf-label" for="billing_line2">Address line 2</label>
                            <input id="billing_line2" name="billing[line2]" class="sf-input" value="{{ old('billing.line2') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="billing_city">City</label>
                            <input id="billing_city" name="billing[city]" class="sf-input" required value="{{ old('billing.city') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="billing_state">State / province</label>
                            <input id="billing_state" name="billing[state]" class="sf-input" value="{{ old('billing.state') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="billing_postal">Postal code</label>
                            <input id="billing_postal" name="billing[postal_code]" class="sf-input" required value="{{ old('billing.postal_code') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="billing_country">Country</label>
                            <input id="billing_country" name="billing[country_code]" class="sf-input" maxlength="2" required value="{{ old('billing.country_code', $selectedCountry) }}">
                        </div>
                    </div>
                </section>

                <section class="sf-card space-y-5 p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="flex items-center gap-3 text-lg font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-sf-accent text-sm text-sf-on-accent" aria-hidden="true">3</span>Shipping address</h2>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="hidden" name="shipping_same_as_billing" value="0">
                            <input type="checkbox" name="shipping_same_as_billing" value="1" @checked(old('shipping_same_as_billing', true)) data-hides="shipping-fields">
                            Same as billing
                        </label>
                    </div>
                    <div id="shipping-fields" class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="sf-label" for="shipping_name">Name</label>
                            <input id="shipping_name" name="shipping[name]" class="sf-input" value="{{ old('shipping.name') }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="sf-label" for="shipping_line1">Address line 1</label>
                            <input id="shipping_line1" name="shipping[line1]" class="sf-input" value="{{ old('shipping.line1') }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="sf-label" for="shipping_line2">Address line 2</label>
                            <input id="shipping_line2" name="shipping[line2]" class="sf-input" value="{{ old('shipping.line2') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="shipping_city">City</label>
                            <input id="shipping_city" name="shipping[city]" class="sf-input" value="{{ old('shipping.city') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="shipping_state">State / province</label>
                            <input id="shipping_state" name="shipping[state]" class="sf-input" value="{{ old('shipping.state', $selectedState) }}">
                        </div>
                        <div>
                            <label class="sf-label" for="shipping_postal">Postal code</label>
                            <input id="shipping_postal" name="shipping[postal_code]" class="sf-input" value="{{ old('shipping.postal_code') }}">
                        </div>
                        <div>
                            <label class="sf-label" for="shipping_country">Country</label>
                            <input id="shipping_country" name="shipping[country_code]" class="sf-input" maxlength="2" value="{{ old('shipping.country_code', $selectedCountry) }}">
                        </div>
                    </div>
                </section>

                <section class="sf-card space-y-5 p-5 sm:p-6">
                    <h2 class="flex items-center gap-3 text-lg font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-sf-accent text-sm text-sf-on-accent" aria-hidden="true">4</span>Shipping method</h2>
                    <div class="space-y-3">
                        @forelse ($totals->availableShippingMethods as $method)
                            <label class="flex cursor-pointer items-start gap-3 rounded-sf border border-sf-line px-4 py-3.5 transition hover:border-sf-ink/30 has-checked:border-sf-accent has-checked:bg-sf-accent-soft">
                                <input
                                    type="radio"
                                    name="shipping_method_id"
                                    value="{{ $method->methodId }}"
                                    @checked(old('shipping_method_id', $selectedShippingMethodId) == $method->methodId)
                                    class="mt-1"
                                >
                                <span class="flex-1">
                                    <span class="block font-medium">{{ $method->label }}</span>
                                    <span class="block text-sm text-sf-muted">{{ $currencySymbol }}{{ \App\Core\Support\Money::format($method->amount) }}</span>
                                </span>
                            </label>
                        @empty
                            <p class="text-sm text-sf-muted">Using store default shipping rates.</p>
                        @endforelse
                    </div>
                </section>

                <section class="sf-card space-y-5 p-5 sm:p-6">
                    <h2 class="flex items-center gap-3 text-lg font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-sf-accent text-sm text-sf-on-accent" aria-hidden="true">5</span>Payment method</h2>
                    <div class="space-y-3">
                        @foreach ($paymentMethods as $method)
                            <label class="flex cursor-pointer items-start gap-3 rounded-sf border border-sf-line px-4 py-3.5 transition hover:border-sf-ink/30 has-checked:border-sf-accent has-checked:bg-sf-accent-soft">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="{{ $method->value }}"
                                    @checked(old('payment_method', 'cod') === $method->value)
                                    class="mt-1"
                                    required
                                >
                                <span>
                                    <span class="block font-medium">{{ $method->label() }}</span>
                                    @if ($method->value === 'cod')
                                        <span class="block text-sm text-sf-muted">Pay when your order arrives.</span>
                                    @elseif ($method->value === 'razorpay')
                                        <span class="block text-sm text-sf-muted">Pay securely with Razorpay.</span>
                                    @elseif ($method->value === 'stripe')
                                        <span class="block text-sm text-sf-muted">Pay securely with Stripe.</span>
                                    @else
                                        <span class="block text-sm text-sf-muted">You will enter your card details on the next step.</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div>
                        <label class="sf-label" for="notes">Order notes</label>
                        <textarea id="notes" name="notes" rows="3" class="sf-input">{{ old('notes') }}</textarea>
                    </div>
                </section>
            </div>

            <aside class="sf-card h-fit space-y-4 p-5 sm:p-6 lg:sticky lg:top-6">
                <h2 class="text-lg font-semibold">Order summary</h2>
                <ul class="space-y-3 text-sm">
                    @foreach ($summary->lines as $line)
                        <li class="flex items-start gap-3 border-b border-sf-line pb-3">
                            <span class="size-12 shrink-0 overflow-hidden rounded-sf border border-sf-line bg-sf-subtle" aria-hidden="true">
                                @if ($line->imageUrl)
                                    <img src="{{ $line->imageUrl }}" alt="" class="size-full object-cover">
                                @else
                                    <span class="sf-placeholder text-xs font-semibold">{{ mb_strtoupper(mb_substr($line->productName, 0, 2)) }}</span>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium">{{ $line->productName }} × {{ \App\Core\Support\Quantity::label($line->quantity, $line->stock['unit'] ?? null) }}</span>
                                @if ($line->variantName)
                                    <span class="text-xs text-sf-muted">{{ $line->variantName }}</span>
                                @endif
                            </span>
                            <span class="font-medium">{{ $currencySymbol }}{{ \App\Core\Support\Money::format($line->lineTotal) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-sf-muted">Subtotal</dt><dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($totals->subtotal) }}</dd></div>
                    @if (! \App\Core\Support\Money::equals($totals->discount, '0'))
                        <div class="flex justify-between"><dt class="text-sf-muted">Discount</dt><dd>−{{ $currencySymbol }}{{ \App\Core\Support\Money::format($totals->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-sf-muted">{{ $totals->taxBreakdown->label }}</dt><dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($totals->tax) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-sf-muted">Shipping</dt><dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($totals->shipping) }}</dd></div>
                    <div class="flex justify-between border-t border-sf-line pt-3 text-base font-semibold"><dt>Total</dt><dd>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($totals->grandTotal) }}</dd></div>
                </dl>
                @if ($totals->taxBreakdown->lines)
                    <div class="rounded-sf bg-sf-subtle px-3 py-2 text-xs text-sf-muted">
                        @foreach ($totals->taxBreakdown->lines as $taxLine)
                            <div>{{ $taxLine->label }}: {{ \App\Core\Support\Money::format($taxLine->rate) }}% on {{ $currencySymbol }}{{ \App\Core\Support\Money::format($taxLine->taxableAmount) }} = {{ $currencySymbol }}{{ \App\Core\Support\Money::format($taxLine->taxAmount) }}</div>
                        @endforeach
                    </div>
                @endif
                <x-theme::button type="submit" class="w-full justify-center">Place order</x-theme::button>
                <a href="{{ route('storefront.cart') }}" class="block text-center text-sm text-sf-muted hover:text-sf-accent">Back to cart</a>
            </aside>
        </form>
        @endif
    </div>
@endsection
