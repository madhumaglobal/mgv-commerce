<?php

namespace App\Core\Extensions\Enums;

enum ExtensionStatus: string
{
    case Discovered = 'discovered';
    case Installed = 'installed';
    case Active = 'active';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Discovered => 'Discovered',
            self::Installed => 'Installed',
            self::Active => 'Active',
            self::Failed => 'Failed',
        };
    }
}
