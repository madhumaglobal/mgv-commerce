<?php

namespace App\Modules\Inventory\Enums;

enum StockReductionPolicy: string
{
    case OnPlace = 'on_place';
    case OnPayment = 'on_payment';

    public function label(): string
    {
        return match ($this) {
            self::OnPlace => 'Reduce stock when the order is placed',
            self::OnPayment => 'Reserve on place; reduce when payment is captured',
        };
    }
}
