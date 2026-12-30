<?php

namespace App\Modules\Checkout\Contracts;

use App\Modules\Checkout\Data\CheckoutTotals;
use App\Modules\Shipping\Data\ShippingQuoteRequest;
use App\Modules\Tax\Data\TaxAddress;

interface CheckoutTotalsCalculatorContract
{
    /**
     * @param  list<array{unit_price: string, quantity: string|int, tax_class?: string|null, product_id?: string, category_ids?: list<string>, weight?: string}>  $lines
     */
    public function calculate(
        array $lines,
        ?string $couponCode = null,
        ?string $customerId = null,
        ?TaxAddress $taxAddress = null,
        ?ShippingQuoteRequest $shippingRequest = null,
    ): CheckoutTotals;
}
