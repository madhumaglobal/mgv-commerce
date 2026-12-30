@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container max-w-lg">
        <h1 class="sf-page-title">Pay with Razorpay</h1>
        <p class="mt-2 text-sf-muted">
            Order {{ $order->number }} · {{ $currencySymbol }}{{ \App\Core\Support\Money::format($payment->amount) }}.
            Complete your payment securely with Razorpay.
        </p>

        @if (! $keyId || ! $razorpayOrderId)
            <div class="sf-card mt-6 p-6 text-sm text-sf-danger">
                Razorpay Checkout cannot start because the publishable key or order id is missing. Check gateway settings.
            </div>
        @else
            <div class="sf-card mt-6 space-y-4 p-6">
                <button type="button" id="rzp-pay-button" class="sf-btn w-full justify-center">
                    Open Razorpay Checkout
                </button>
                <form method="post" action="{{ route('storefront.checkout.payment.cancel', $payment->intent_id) }}">
                    @csrf
                    <x-theme::button type="submit" variant="secondary" class="w-full justify-center">Cancel payment</x-theme::button>
                </form>
                <a href="{{ route('storefront.checkout.payment.return', $payment->intent_id) }}" class="block text-center text-sm text-sf-muted hover:text-sf-accent">
                    Return without verifying (order stays unpaid)
                </a>
            </div>

            <form id="rzp-verify-form" method="post" action="{{ route('storefront.checkout.payment.razorpay.verify', $payment->intent_id) }}" class="hidden">
                @csrf
                <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
                <input type="hidden" name="razorpay_order_id" id="razorpay_order_id">
                <input type="hidden" name="razorpay_signature" id="razorpay_signature">
            </form>

            <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            <script>
                (function () {
                    const options = {
                        key: @json($keyId),
                        amount: @json((int) $amountSubunits),
                        currency: @json($currency),
                        name: @json($checkout['name'] ?? config('app.name')),
                        description: @json($checkout['description'] ?? ('Order '.$order->number)),
                        order_id: @json($razorpayOrderId),
                        prefill: @json($checkout['prefill'] ?? []),
                        handler: function (response) {
                            document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
                            document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
                            document.getElementById('razorpay_signature').value = response.razorpay_signature;
                            document.getElementById('rzp-verify-form').submit();
                        },
                        modal: {
                            ondismiss: function () {
                                // Leave pending; webhooks / retry can still complete capture.
                            }
                        }
                    };

                    const rzp = new Razorpay(options);
                    rzp.on('payment.failed', function () {
                        window.location = @json(route('storefront.checkout.payment.failed', $payment->intent_id));
                    });

                    document.getElementById('rzp-pay-button').addEventListener('click', function () {
                        rzp.open();
                    });
                })();
            </script>
        @endif
    </div>
@endsection
