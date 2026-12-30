<?php

namespace App\Modules\Api\Support;

use App\Core\Support\Money;

final class ApiMoney
{
    public static function format(string|int|float|null $amount): ?string
    {
        if ($amount === null) {
            return null;
        }

        return Money::format((string) $amount);
    }
}
