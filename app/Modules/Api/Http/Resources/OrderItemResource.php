<?php

namespace App\Modules\Api\Http\Resources;

use App\Core\Support\Quantity;
use App\Modules\Api\Support\ApiMoney;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_variant_id' => $this->product_variant_id,
            'name' => $this->name,
            'sku' => $this->sku,
            'quantity' => Quantity::of($this->quantity),
            'unit_price' => ApiMoney::format($this->unit_price),
            'line_total' => ApiMoney::format($this->line_total),
        ];
    }
}
