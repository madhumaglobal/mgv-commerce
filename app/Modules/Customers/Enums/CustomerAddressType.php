<?php

namespace App\Modules\Customers\Enums;

enum CustomerAddressType: string
{
    case Billing = 'billing';
    case Shipping = 'shipping';

    public function label(): string
    {
        return match ($this) {
            self::Billing => 'Billing',
            self::Shipping => 'Shipping',
        };
    }
}
