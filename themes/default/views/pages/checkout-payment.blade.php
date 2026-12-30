@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container max-w-lg">
        <h1 class="sf-page-title">Complete payment</h1>
        <p class="mt-2 text-sf-muted">
            Order {{ $order->number }} · {{ $currencySymbol }}{{ \App\Core\Support\Money::format($payment->amount) }}.
            This simulated gateway only marks the order paid when the server confirm endpoint runs — not when a browser hits a success return URL.
        </p>

        <div class="sf-card mt-6 space-y-3 p-6">
            <form method="post" action="{{ route('storefront.checkout.payment.confirm', $payment->intent_id) }}">
                @csrf
                <x-theme::button type="submit" class="w-full justify-center">Pay now (server confirm)</x-theme::button>
            </form>
            <form method="post" action="{{ route('storefront.checkout.payment.cancel', $payment->intent_id) }}">
                @csrf
                <x-theme::button type="submit" variant="secondary" class="w-full justify-center">Cancel payment</x-theme::button>
            </form>
            <form method="post" action="{{ route('storefront.checkout.payment.fail', $payment->intent_id) }}">
                @csrf
                <x-theme::button type="submit" variant="secondary" class="w-full justify-center">Simulate decline</x-theme::button>
            </form>
            <a href="{{ route('storefront.checkout.payment.return', $payment->intent_id) }}" class="block text-center text-sm text-sf-muted hover:text-sf-accent">
                Return to success URL without confirming
            </a>
        </div>
    </div>
@endsection
