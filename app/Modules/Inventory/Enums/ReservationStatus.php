<?php

namespace App\Modules\Inventory\Enums;

enum ReservationStatus: string
{
    case Active = 'active';
    case Committed = 'committed';
    case Released = 'released';
}
