<?php

namespace App\Modules\Api\Http\Resources;

use App\Modules\Api\Support\ApiMoney;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'method' => $this->method?->value,
            'status' => $this->status?->value,
            'amount' => ApiMoney::format($this->amount),
            'refunded_amount' => ApiMoney::format($this->refunded_amount),
            'currency' => $this->currency,
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
