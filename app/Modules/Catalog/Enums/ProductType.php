<?php

namespace App\Modules\Catalog\Enums;

enum ProductType: string
{
    case Simple = 'simple';
    case Variable = 'variable';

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
            self::Simple => 'Simple',
            self::Variable => 'Variable',
        };
    }
}
