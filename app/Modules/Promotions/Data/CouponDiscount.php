<?php

namespace App\Modules\Promotions\Data;

final class CouponDiscount
{
    public function __construct(
        public readonly string $code,
        public readonly string $label,
        public readonly string $amount,
        public readonly string $type,
        public readonly bool $freeShipping = false,
        public readonly ?string $couponId = null,
        public readonly string $eligibleSubtotal = '0.0000',
    ) {}

    /**
     * @return array{code: string, label: string, amount: string, type: string, free_shipping: bool}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'label' => $this->label,
            'amount' => $this->amount,
            'type' => $this->type,
            'free_shipping' => $this->freeShipping,
        ];
    }
}
