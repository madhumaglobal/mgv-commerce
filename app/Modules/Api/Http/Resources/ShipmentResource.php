<?php

namespace App\Modules\Api\Http\Resources;

use App\Modules\Api\Support\ApiMoney;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Shipment
 */
class ShipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'status' => $this->status?->value,
            'tracking_number' => $this->tracking_number,
            'tracking_url' => $this->tracking_url,
            'provider_key' => $this->provider_key,
            'provider_name' => $this->provider_name,
            'method_name' => $this->method_name,
            'amount' => ApiMoney::format($this->amount),
        ];
    }
}
