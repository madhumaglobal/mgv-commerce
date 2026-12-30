<?php

declare(strict_types=1);

namespace App\Core\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Decimal quantity helper. Pieces and weight quantities share the same scale; never use PHP floats for the math.
 */
final class Quantity
{
    public const SCALE = 3;

    public static function of(string|int $amount): string
    {
        try {
            return (string) BigDecimal::of((string) $amount)
                ->toScale(self::SCALE, RoundingMode::HalfUp);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Invalid quantity.', 0, $e);
        }
    }

    public static function zero(): string
    {
        return self::of('0');
    }

    public static function add(string|int ...$amounts): string
    {
        $total = BigDecimal::zero();

        foreach ($amounts as $amount) {
            $total = $total->plus(self::of($amount));
        }

        return (string) $total->toScale(self::SCALE, RoundingMode::HalfUp);
    }

    public static function subtract(string|int $left, string|int $right): string
    {
        return (string) BigDecimal::of(self::of($left))
            ->minus(self::of($right))
            ->toScale(self::SCALE, RoundingMode::HalfUp);
    }

    public static function compare(string|int $left, string|int $right): int
    {
        return BigDecimal::of(self::of($left))->compareTo(BigDecimal::of(self::of($right)));
    }

    public static function isLessThan(string|int $left, string|int $right): bool
    {
        return self::compare($left, $right) < 0;
    }

    public static function isPositive(string|int $amount): bool
    {
        return self::compare($amount, '0') > 0;
    }

    public static function max(string|int $left, string|int $right): string
    {
        return self::compare($left, $right) >= 0 ? self::of($left) : self::of($right);
    }

    public static function min(string|int $left, string|int $right): string
    {
        return self::compare($left, $right) <= 0 ? self::of($left) : self::of($right);
    }

    public static function multiply(string|int $amount, string|int $multiplier): string
    {
        return (string) BigDecimal::of(self::of($amount))
            ->multipliedBy((string) $multiplier)
            ->toScale(self::SCALE, RoundingMode::HalfUp);
    }

    public static function isWhole(string|int $amount): bool
    {
        return BigDecimal::of(self::of($amount))->getFractionalPart()->isZero();
    }

    /**
     * Human quantity with an optional unit suffix. Pieces stay whole; weight keeps unused decimals removed.
     */
    public static function label(string|int|null $amount, ?string $unit = null): string
    {
        $formatted = self::format($amount, filled($unit));

        if ($formatted === '—' || ! filled($unit)) {
            return $formatted;
        }

        return $formatted.' '.self::unit($unit);
    }

    /**
     * Unit name as shown to people, with the first letter capitalised.
     */
    public static function unit(string $unit): string
    {
        return Str::ucfirst(trim($unit));
    }

    /**
     * Human quantity: pieces as a whole number, weight with unused decimals removed.
     */
    public static function format(string|int|null $amount, bool $weight = false): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $value = self::of($amount);

        if (! $weight && self::isWhole($value)) {
            return (string) BigDecimal::of($value)->toScale(0, RoundingMode::HalfUp);
        }

        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
    }
}
