<?php

namespace App\Modules\Api\Http\Resources;

use App\Modules\Api\Support\ApiMoney;
use App\Modules\Promotions\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Coupon
 */
class CouponResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type?->value,
            'value' => ApiMoney::format($this->value),
            'min_subtotal' => ApiMoney::format($this->min_subtotal),
            'max_discount' => ApiMoney::format($this->max_discount),
            'is_active' => (bool) $this->is_active,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'times_used' => (int) $this->times_used,
        ];
    }
}
