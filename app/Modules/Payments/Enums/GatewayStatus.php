<?php

namespace App\Modules\Payments\Enums;

enum GatewayStatus: string
{
    case Available = 'available';
    case Disabled = 'disabled';
    case Misconfigured = 'misconfigured';
    case Unavailable = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Disabled => 'Disabled',
            self::Misconfigured => 'Misconfigured',
            self::Unavailable => 'Unavailable',
        };
    }

    public function isUsable(): bool
    {
        return $this === self::Available;
    }
}
