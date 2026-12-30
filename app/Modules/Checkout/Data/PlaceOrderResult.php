<?php

namespace App\Modules\Checkout\Data;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Data\PaymentIntent;

final class PlaceOrderResult
{
    public function __construct(
        public readonly Order $order,
        public readonly PaymentIntent $payment,
        public readonly bool $wasDuplicate = false,
    ) {}

    public function redirectUrl(): string
    {
        if ($this->payment->redirectUrl) {
            return $this->payment->redirectUrl;
        }

        return route('storefront.checkout.confirmation', $this->order);
    }
}
