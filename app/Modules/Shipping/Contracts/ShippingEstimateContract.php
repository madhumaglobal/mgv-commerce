<?php

namespace App\Modules\Shipping\Contracts;

use App\Modules\Shipping\Data\ShippingEstimate;
use App\Modules\Shipping\Data\ShippingQuoteRequest;

interface ShippingEstimateContract
{
    /**
     * Estimate shipping for a cart/checkout quote. Server-side only.
     */
    public function estimate(string|ShippingQuoteRequest $taxableSubtotal, ?ShippingQuoteRequest $request = null): ShippingEstimate;

    /**
     * @return list<ShippingEstimate>
     */
    public function availableMethods(ShippingQuoteRequest $request): array;
}
