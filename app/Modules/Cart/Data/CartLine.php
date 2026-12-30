<?php

namespace App\Modules\Cart\Data;

final class CartLine
{
    /**
     * @param  array{available: bool, quantity: string|null, label: string}  $stock
     */
    public function __construct(
        public readonly string $id,
        public readonly string $productId,
        public readonly string $variantId,
        public readonly string $productName,
        public readonly ?string $variantName,
        public readonly string $sku,
        public readonly string $quantity,
        public readonly string $unitPrice,
        public readonly string $lineTotal,
        public readonly string $currentUnitPrice,
        public readonly bool $priceChanged,
        public readonly bool $isPurchasable,
        public readonly array $stock,
        public readonly ?string $imageUrl,
        public readonly ?string $productSlug,
        public readonly ?string $warning,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->productId,
            'variant_id' => $this->variantId,
            'product_name' => $this->productName,
            'variant_name' => $this->variantName,
            'sku' => $this->sku,
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice,
            'line_total' => $this->lineTotal,
            'current_unit_price' => $this->currentUnitPrice,
            'price_changed' => $this->priceChanged,
            'is_purchasable' => $this->isPurchasable,
            'stock' => $this->stock,
            'image_url' => $this->imageUrl,
            'product_slug' => $this->productSlug,
            'warning' => $this->warning,
        ];
    }
}
