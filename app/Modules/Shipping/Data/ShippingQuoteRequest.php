<?php

namespace App\Modules\Shipping\Data;

final class ShippingQuoteRequest
{
    public function __construct(
        public readonly string $subtotal,
        public readonly ?string $countryCode = null,
        public readonly ?string $stateCode = null,
        public readonly string $weight = '0.0000',
        public readonly bool $forceFreeShipping = false,
        public readonly ?string $methodId = null,
    ) {}
}
