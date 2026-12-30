<?php

namespace App\Modules\Promotions\Enums;

enum CouponUsageStatus: string
{
    case Redeemed = 'redeemed';
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::Redeemed => 'Redeemed',
            self::Released => 'Released',
        };
    }
}
