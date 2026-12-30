<?php

namespace App\Modules\Cart\Data;

final class CartSummary
{
    /**
     * @param  list<CartLine>  $lines
     * @param  list<string>  $messages
     * @param  array{code: string, label: string, amount: string, type?: string, free_shipping?: bool}|null  $coupon
     */
    public function __construct(
        public readonly string $cartId,
        public readonly array $lines,
        public readonly string $subtotal,
        public readonly string $discount,
        public readonly string $tax,
        public readonly string $shipping,
        public readonly string $grandTotal,
        public readonly string $currency,
        public readonly string $itemCount,
        public readonly ?array $coupon,
        public readonly array $messages,
        public readonly string $taxLabel,
        public readonly string $shippingLabel,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'cart_id' => $this->cartId,
            'lines' => array_map(fn (CartLine $line) => $line->toArray(), $this->lines),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'shipping' => $this->shipping,
            'grand_total' => $this->grandTotal,
            'currency' => $this->currency,
            'item_count' => $this->itemCount,
            'coupon' => $this->coupon,
            'messages' => $this->messages,
            'tax_label' => $this->taxLabel,
            'shipping_label' => $this->shippingLabel,
        ];
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }
}
