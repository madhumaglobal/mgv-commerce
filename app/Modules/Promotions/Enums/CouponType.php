<?php

namespace App\Modules\Promotions\Enums;

enum CouponType: string
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';
    case FreeShipping = 'free_shipping';

    public function label(): string
    {
        return match ($this) {
            self::Percentage => 'Percentage discount',
            self::Fixed => 'Fixed amount discount',
            self::FreeShipping => 'Free shipping',
        };
    }

    public function requiresValue(): bool
    {
        return $this !== self::FreeShipping;
    }
}
