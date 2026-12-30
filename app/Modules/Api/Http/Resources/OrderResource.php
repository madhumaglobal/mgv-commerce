<?php

namespace App\Modules\Api\Http\Resources;

use App\Modules\Api\Support\ApiMoney;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status?->value,
            'payment_status' => $this->payment_status?->value,
            'payment_method' => $this->payment_method?->value,
            'email' => $this->email,
            'customer_name' => $this->customer_name,
            'currency' => $this->currency,
            'subtotal' => ApiMoney::format($this->subtotal),
            'discount_total' => ApiMoney::format($this->discount_total),
            'tax_total' => ApiMoney::format($this->tax_total),
            'shipping_total' => ApiMoney::format($this->shipping_total),
            'grand_total' => ApiMoney::format($this->grand_total),
            'placed_at' => $this->placed_at?->toIso8601String(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
