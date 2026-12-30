<?php

namespace App\Modules\Api\Http\Resources;

use App\Core\Support\Quantity;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InventoryItem
 */
class InventoryItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $onHand = Quantity::of($this->on_hand);
        $reserved = Quantity::of($this->reserved);

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'product_variant_id' => $this->product_variant_id,
            'on_hand' => $onHand,
            'reserved' => $reserved,
            'available' => Quantity::max('0', Quantity::subtract($onHand, $reserved)),
        ];
    }
}
