@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container max-w-lg">
      <div class="sf-card p-6 text-center sm:p-8">
        <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-sf-danger/10 text-sf-danger">@include('theme::partials.icon', ['icon' => 'close', 'size' => 'size-7'])</span>
        <h1 class="sf-page-title">
            {{ $result === 'cancelled' ? 'Payment cancelled' : 'Payment failed' }}
        </h1>
        <p class="mt-2 text-sf-muted">
            Order {{ $payment->order->number }} remains unpaid.
            @if ($payment->failure_reason)
                {{ $payment->failure_reason }}
            @endif
        </p>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <x-theme::button href="{{ route('storefront.checkout.confirmation', $payment->order) }}">View order</x-theme::button>
            <x-theme::button href="{{ route('storefront.cart') }}" variant="secondary">Back to cart</x-theme::button>
        </div>
      </div>
    </div>
@endsection
