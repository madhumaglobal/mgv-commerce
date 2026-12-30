<?php

namespace App\Modules\Catalog\Enums;

enum AttributeType: string
{
    case Text = 'text';
    case Number = 'number';
    case Select = 'select';
    case Color = 'color';
    case Boolean = 'boolean';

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
            self::Text => 'Text',
            self::Number => 'Number',
            self::Select => 'Select',
            self::Color => 'Color',
            self::Boolean => 'Boolean',
        };
    }

    public function usesPredefinedValues(): bool
    {
        return match ($this) {
            self::Select, self::Color => true,
            default => false,
        };
    }
}
