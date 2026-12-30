<?php

namespace App\Modules\Api\Observers;

use App\Modules\Api\Contracts\WebhookDispatcherContract;
use App\Modules\Api\Enums\WebhookEventType;
use App\Modules\Catalog\Models\Product;

class ProductWebhookObserver
{
    public function __construct(private readonly WebhookDispatcherContract $webhooks) {}

    public function created(Product $product): void
    {
        $this->webhooks->dispatch(WebhookEventType::ProductCreated, $this->payload($product), 'product.created.'.$product->id);
    }

    public function updated(Product $product): void
    {
        $this->webhooks->dispatch(WebhookEventType::ProductUpdated, $this->payload($product), 'product.updated.'.$product->id.'.'.$product->updated_at?->timestamp);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'status' => $product->status?->value,
            'sku' => $product->sku,
        ];
    }
}
