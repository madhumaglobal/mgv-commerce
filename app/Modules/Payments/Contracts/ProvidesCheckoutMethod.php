<?php

namespace App\Modules\Payments\Contracts;

use App\Modules\Payments\Enums\PaymentMethod;

/**
 * Gateways that appear on storefront checkout must implement this contract.
 * Extension payment packages register via PaymentGatewayRegistry and implement this.
 */
interface ProvidesCheckoutMethod
{
    public function checkoutMethod(): PaymentMethod;

    /**
     * @param  array{amount?: string, shipping_zone_id?: string|null}  $context
     */
    public function isAvailableFor(array $context = []): bool;
}
