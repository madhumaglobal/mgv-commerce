<?php

namespace App\Modules\Shipping\Services;

use App\Core\Support\Money;
use App\Modules\Shipping\Contracts\ShippingEstimateContract;
use App\Modules\Shipping\Data\ShippingEstimate;
use App\Modules\Store\Contracts\StoreSettingsContract;

class FlatRateShippingEstimator implements ShippingEstimateContract
{
    public function estimate(string $taxableSubtotal): ShippingEstimate
    {
        $subtotal = Money::of($taxableSubtotal);

        if (! Money::isLessThan(Money::zero(), $subtotal) && Money::equals($subtotal, Money::zero())) {
            return new ShippingEstimate(Money::zero(), 'Shipping', available: true);
        }

        $rate = Money::of((string) config('mgv.shipping.flat_rate', '5.0000'));
        $freeFrom = config('mgv.shipping.free_from');

        if (is_numeric($freeFrom) || (is_string($freeFrom) && $freeFrom !== '')) {
            if (Money::isGreaterThanOrEqual($subtotal, Money::of((string) $freeFrom))) {
                return new ShippingEstimate(Money::zero(), 'Free shipping', available: true);
            }
        }

        try {
            $orders = app(StoreSettingsContract::class)->current()->orders;
            if (isset($orders['flat_shipping_rate']) && is_numeric($orders['flat_shipping_rate'])) {
                $rate = Money::of((string) $orders['flat_shipping_rate']);
            }
        } catch (\Throwable) {
            // Fall back to config.
        }

        return new ShippingEstimate($rate, 'Flat rate shipping', available: true);
    }
}
