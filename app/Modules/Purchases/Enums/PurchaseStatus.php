<?php

namespace App\Modules\Purchases\Enums;

enum PurchaseStatus: string
{
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Cancelled => 'Cancelled',
        };
    }
}
