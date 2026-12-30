<?php

namespace App\Modules\Checkout\Data;

use App\Modules\Shipping\Data\ShippingEstimate;
use App\Modules\Tax\Data\TaxBreakdown;

final class CheckoutTotals
{
    /**
     * @param  array{code: string, label: string, amount: string, type?: string, free_shipping?: bool}|null  $coupon
     * @param  list<ShippingEstimate>  $availableShippingMethods
     */
    public function __construct(
        public readonly string $subtotal,
        public readonly string $discount,
        public readonly string $tax,
        public readonly string $shipping,
        public readonly string $grandTotal,
        public readonly TaxBreakdown $taxBreakdown,
        public readonly ShippingEstimate $shippingEstimate,
        public readonly array $availableShippingMethods,
        public readonly ?array $coupon,
        public readonly ?string $couponError,
    ) {}

    /**
     * Payload frozen onto an order at placement time.
     *
     * @return array<string, mixed>
     */
    public function toOrderSnapshot(): array
    {
        return [
            'subtotal' => $this->subtotal,
            'discount_total' => $this->discount,
            'tax_total' => $this->tax,
            'shipping_total' => $this->shipping,
            'grand_total' => $this->grandTotal,
            'prices_include_tax' => $this->taxBreakdown->pricesIncludeTax,
            'tax_breakdown' => $this->taxBreakdown->toSnapshot(),
            'shipping_method_id' => $this->shippingEstimate->methodId,
            'shipping_method_code' => $this->shippingEstimate->methodCode,
            'shipping_method_name' => $this->shippingEstimate->label,
            'shipping_snapshot' => $this->shippingEstimate->toSnapshot(),
        ];
    }
}
