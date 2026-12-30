@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container max-w-3xl">
        <div class="mb-8 text-center">
            <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-sf-success/10 text-sf-success">@include('theme::partials.icon', ['icon' => 'check', 'size' => 'size-7'])</span>
            <h1 class="sf-page-title">Thank you for your order</h1>
            <p class="mt-2 text-sf-muted">Order <span class="font-medium text-sf-ink">{{ $order->number }}</span> has been recorded.</p>
        </div>

        <div class="sf-card space-y-6 p-5 sm:p-7">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-sf-muted">Status</dt><dd class="font-medium">{{ $order->status->label() }}</dd></div>
                <div><dt class="text-sf-muted">Payment</dt><dd class="font-medium">{{ $order->payment_method?->label() }} · {{ $order->payment_status?->label() }}</dd></div>
                <div><dt class="text-sf-muted">Email</dt><dd>{{ $order->email }}</dd></div>
                <div><dt class="text-sf-muted">Total</dt><dd class="font-medium">{{ $currencySymbol }}{{ \App\Core\Support\Money::format($order->grand_total) }}</dd></div>
            </dl>

            <div>
                <h2 class="mb-2 text-base font-semibold">Items</h2>
                <ul class="space-y-2 text-sm">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 border-b border-sf-line pb-2">
                            <span>{{ $item->name }} × {{ $item->formattedQuantity() }}</span>
                            <span>{{ $currencySymbol }}{{ \App\Core\Support\Money::format($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="grid gap-4 rounded-sf bg-sf-subtle p-4 text-sm sm:grid-cols-2">
                <div>
                    <h3 class="font-semibold">Billing</h3>
                    <p class="mt-1 text-sf-muted whitespace-pre-line">@include('theme::pages.partials.address', ['address' => $order->billing_address])</p>
                </div>
                <div>
                    <h3 class="font-semibold">Shipping</h3>
                    <p class="mt-1 text-sf-muted whitespace-pre-line">@include('theme::pages.partials.address', ['address' => $order->shipping_address])</p>
                    <p class="mt-2">{{ $order->shipping_method_name }} · {{ $currencySymbol }}{{ \App\Core\Support\Money::format($order->shipping_total) }}</p>
                </div>
            </div>

            @if ($order->payment_status?->value === 'pending' && $order->payment_method?->value === 'card' && $order->latestPayment?->intent_id)
                <x-theme::button href="{{ route('storefront.checkout.payment.simulate', $order->latestPayment->intent_id) }}">
                    Continue to payment
                </x-theme::button>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <x-theme::button href="{{ route('storefront.products.index') }}">Continue shopping</x-theme::button>
            <x-theme::button href="{{ route('storefront.home') }}" variant="secondary">Home</x-theme::button>
        </div>
    </div>
@endsection
