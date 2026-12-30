<?php

namespace App\Modules\Catalog\Enums;

enum SoldBy: string
{
    case Piece = 'piece';
    case Weight = 'weight';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Piece => 'Pieces',
            self::Weight => 'Weight',
        };
    }
}
