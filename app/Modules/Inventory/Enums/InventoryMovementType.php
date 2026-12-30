<?php

namespace App\Modules\Inventory\Enums;

enum InventoryMovementType: string
{
    case Adjustment = 'adjustment';
    case Sale = 'sale';
    case Reservation = 'reservation';
    case ReservationRelease = 'reservation_release';
    case Restoration = 'restoration';
    case Commit = 'commit';

    public function label(): string
    {
        return match ($this) {
            self::Adjustment => 'Adjustment',
            self::Sale => 'Sale',
            self::Reservation => 'Reservation',
            self::ReservationRelease => 'Reservation release',
            self::Restoration => 'Restoration',
            self::Commit => 'Commit reservation',
        };
    }
}
