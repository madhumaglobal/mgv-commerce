<?php

namespace App\Core\Extensions\Enums;

enum ExtensionType: string
{
    case Payment = 'payment';
    case Shipping = 'shipping';
    case Marketing = 'marketing';
    case Analytics = 'analytics';
    case Integration = 'integration';
    case Utility = 'utility';

    public function label(): string
    {
        return match ($this) {
            self::Payment => 'Payment',
            self::Shipping => 'Shipping',
            self::Marketing => 'Marketing',
            self::Analytics => 'Analytics',
            self::Integration => 'Integration',
            self::Utility => 'Utility',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
