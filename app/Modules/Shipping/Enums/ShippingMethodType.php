<?php

namespace App\Modules\Shipping\Enums;

enum ShippingMethodType: string
{
    case FlatRate = 'flat_rate';
    case Free = 'free';
    case WeightBased = 'weight_based';

    public function label(): string
    {
        return match ($this) {
            self::FlatRate => 'Flat rate',
            self::Free => 'Free shipping',
            self::WeightBased => 'Weight-based',
        };
    }
}
