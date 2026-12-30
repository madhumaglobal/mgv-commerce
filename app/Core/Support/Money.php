<?php

declare(strict_types=1);

namespace App\Core\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Decimal money helper. Never accepts PHP floats for calculations.
 */
final class Money
{
    public const SCALE = 4;

    public const DISPLAY_SCALE = 2;

    public const INPUT_PATTERN = '/^\d+(\.\d{1,2})?$/';

    public static function of(string|int $amount): string
    {
        try {
            return (string) BigDecimal::of((string) $amount)
                ->toScale(self::SCALE, RoundingMode::HalfUp);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Invalid monetary amount.', 0, $e);
        }
    }

    public static function normalize(?string $amount): ?string
    {
        if ($amount === null || trim($amount) === '') {
            return null;
        }

        return self::of($amount);
    }

    public static function compare(string $left, string $right): int
    {
        return BigDecimal::of(self::of($left))->compareTo(BigDecimal::of(self::of($right)));
    }

    public static function isLessThan(string $left, string $right): bool
    {
        return self::compare($left, $right) < 0;
    }

    public static function isGreaterThanOrEqual(string $left, string $right): bool
    {
        return self::compare($left, $right) >= 0;
    }

    public static function equals(string $left, string $right): bool
    {
        return self::compare($left, $right) === 0;
    }

    public static function zero(): string
    {
        return self::of('0');
    }

    public static function add(string ...$amounts): string
    {
        $total = BigDecimal::zero();

        foreach ($amounts as $amount) {
            $total = $total->plus(self::of($amount));
        }

        return (string) $total->toScale(self::SCALE, RoundingMode::HalfUp);
    }

    public static function subtract(string $left, string $right): string
    {
        return (string) BigDecimal::of(self::of($left))
            ->minus(self::of($right))
            ->toScale(self::SCALE, RoundingMode::HalfUp);
    }

    public static function multiply(string $amount, string|int $multiplier): string
    {
        return (string) BigDecimal::of(self::of($amount))
            ->multipliedBy((string) $multiplier)
            ->toScale(self::SCALE, RoundingMode::HalfUp);
    }

    /**
     * Calculate amount * (ratePercent / 100).
     */
    public static function percentOf(string $amount, string|int $ratePercent): string
    {
        return (string) BigDecimal::of(self::of($amount))
            ->multipliedBy((string) $ratePercent)
            ->dividedBy('100', self::SCALE, RoundingMode::HalfUp)
            ->toScale(self::SCALE, RoundingMode::HalfUp);
    }

    public static function max(string $left, string $right): string
    {
        return self::isLessThan($left, $right) ? self::of($right) : self::of($left);
    }

    public static function min(string $left, string $right): string
    {
        return self::isLessThan($left, $right) ? self::of($left) : self::of($right);
    }

    /**
     * Display amount with exactly two digits after the decimal.
     */
    public static function format(string|int|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        try {
            return (string) BigDecimal::of((string) $amount)
                ->toScale(self::DISPLAY_SCALE, RoundingMode::HalfUp);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Invalid monetary amount.', 0, $e);
        }
    }

    /**
     * Form value with two decimal places, or an empty string when blank.
     */
    public static function input(string|int|null $amount): string
    {
        if ($amount === null || trim((string) $amount) === '') {
            return '';
        }

        return self::format($amount);
    }

    public static function accepts(string $amount): bool
    {
        return (bool) preg_match(self::INPUT_PATTERN, $amount);
    }

    /**
     * Recursively format money-like snapshot values for display.
     */
    public static function formatSnapshot(mixed $value, ?string $key = null): mixed
    {
        if (is_array($value)) {
            $formatted = [];

            foreach ($value as $childKey => $childValue) {
                $formatted[$childKey] = self::formatSnapshot(
                    $childValue,
                    is_string($childKey) ? $childKey : $key,
                );
            }

            return $formatted;
        }

        if ($key === null || ! self::isSnapshotMoneyKey($key)) {
            return $value;
        }

        if ($value === null || $value === '') {
            return $value;
        }

        if (! is_numeric($value)) {
            return $value;
        }

        return self::format((string) $value);
    }

    private static function isSnapshotMoneyKey(string $key): bool
    {
        return in_array($key, [
            'total',
            'amount',
            'tax',
            'tax_amount',
            'taxable_amount',
            'discount',
            'discount_amount',
            'shipping',
            'unit_price',
            'line_total',
            'rate',
        ], true);
    }
}
