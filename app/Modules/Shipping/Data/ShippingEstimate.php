<?php

namespace App\Modules\Shipping\Data;

final class ShippingEstimate
{
    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    public function __construct(
        public readonly string $amount,
        public readonly string $label,
        public readonly bool $available = true,
        public readonly ?string $methodId = null,
        public readonly ?string $methodCode = null,
        public readonly ?array $snapshot = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toSnapshot(): array
    {
        return $this->snapshot ?? [
            'amount' => $this->amount,
            'label' => $this->label,
            'method_id' => $this->methodId,
            'method_code' => $this->methodCode,
            'available' => $this->available,
            'calculated_at' => now()->toIso8601String(),
        ];
    }
}
