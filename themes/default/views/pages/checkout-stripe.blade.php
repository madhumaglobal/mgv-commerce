@extends('theme::layouts.storefront')

@section('content')
    <div class="sf-container max-w-lg">
        <h1 class="sf-page-title">Pay with Stripe</h1>
        <p class="mt-2 text-sf-muted">
            Order {{ $order->number }} · {{ $currencySymbol }}{{ \App\Core\Support\Money::format($payment->amount) }}.
            Complete your payment securely with Stripe.
        </p>

        @if (! $publishableKey || ! $clientSecret)
            <div class="sf-card mt-6 p-6 text-sm text-sf-danger">
                Stripe Checkout cannot start because the publishable key or client secret is missing. Check gateway settings.
            </div>
        @else
            <div class="sf-card mt-6 space-y-4 p-6">
                <div id="payment-element" class="dark:rounded-sf dark:bg-white dark:p-4"></div>
                <div id="payment-message" class="hidden text-sm text-sf-danger"></div>
                <button type="button" id="stripe-submit" class="sf-btn w-full justify-center">
                    Pay now
                </button>
                <form method="post" action="{{ route('storefront.checkout.payment.cancel', $payment->intent_id) }}">
                    @csrf
                    <x-theme::button type="submit" variant="secondary" class="w-full justify-center">Cancel payment</x-theme::button>
                </form>
                <a href="{{ route('storefront.checkout.payment.return', $payment->intent_id) }}" class="block text-center text-sm text-sf-muted hover:text-sf-accent">
                    Return without verifying (order stays unpaid)
                </a>
            </div>

            <form id="stripe-verify-form" method="post" action="{{ route('storefront.checkout.payment.stripe.verify', $payment->intent_id) }}" class="hidden">
                @csrf
                <input type="hidden" name="payment_intent_id" id="payment_intent_id" value="{{ $paymentIntentId }}">
            </form>

            <script src="https://js.stripe.com/v3/"></script>
            <script>
                (function () {
                    const stripe = Stripe(@json($publishableKey));
                    const elements = stripe.elements({ clientSecret: @json($clientSecret) });
                    const paymentElement = elements.create('payment');
                    paymentElement.mount('#payment-element');

                    const submit = document.getElementById('stripe-submit');
                    const message = document.getElementById('payment-message');

                    submit.addEventListener('click', async function () {
                        submit.disabled = true;
                        message.classList.add('hidden');

                        const { error, paymentIntent } = await stripe.confirmPayment({
                            elements,
                            redirect: 'if_required',
                        });

                        if (error) {
                            message.textContent = error.message || 'Payment failed.';
                            message.classList.remove('hidden');
                            submit.disabled = false;
                            return;
                        }

                        // Even on browser success, the server must retrieve the PaymentIntent.
                        if (paymentIntent && paymentIntent.id) {
                            document.getElementById('payment_intent_id').value = paymentIntent.id;
                        }
                        document.getElementById('stripe-verify-form').submit();
                    });
                })();
            </script>
        @endif
    </div>
@endsection
