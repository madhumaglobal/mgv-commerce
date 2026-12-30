<?php

namespace App\Modules\Orders\Support;

use App\Core\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final class OrderSnapshotPresenter
{
    /**
     * @param  array<string, mixed>|null  $address
     * @return list<string>
     */
    public static function addressLines(?array $address): array
    {
        if ($address === null || $address === []) {
            return [];
        }

        $cityLine = collect([
            $address['city'] ?? null,
            $address['state'] ?? null,
            $address['postal_code'] ?? null,
        ])->filter(fn (mixed $value): bool => filled($value))->implode(' ');

        return collect([
            $address['name'] ?? null,
            $address['company'] ?? null,
            $address['line1'] ?? null,
            $address['line2'] ?? null,
            $cityLine !== '' ? $cityLine : null,
            $address['country_code'] ?? null,
            $address['phone'] ?? null,
        ])
            ->filter(fn (mixed $value): bool => filled($value))
            ->map(fn (mixed $value): string => (string) $value)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>|null  $tax
     * @return list<array{label: string, value: string}>
     */
    public static function taxDetails(?array $tax): array
    {
        if ($tax === null || $tax === []) {
            return [];
        }

        return self::rows([
            'Label' => $tax['label'] ?? 'Tax',
            'Total' => self::money($tax['total'] ?? null),
            'Tax enabled' => self::yesNo($tax['enabled'] ?? null),
            'Prices include tax' => self::yesNo($tax['prices_include_tax'] ?? null),
            'Calculated' => self::dateTime($tax['calculated_at'] ?? null),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $tax
     * @return list<array{label: string, rate: string, taxable: string, amount: string, location: string|null}>
     */
    public static function taxLines(?array $tax): array
    {
        $lines = $tax['lines'] ?? [];

        if (! is_array($lines)) {
            return [];
        }

        $presented = [];

        foreach ($lines as $line) {
            if (! is_array($line)) {
                continue;
            }

            $location = collect([
                $line['country_code'] ?? null,
                $line['state_code'] ?? null,
            ])->filter(fn (mixed $value): bool => filled($value))->implode(' / ');

            $presented[] = [
                'label' => (string) ($line['label'] ?? $line['tax_class_code'] ?? 'Tax'),
                'rate' => self::rate($line['rate'] ?? null),
                'taxable' => self::money($line['taxable_amount'] ?? null) ?? '—',
                'amount' => self::money($line['tax_amount'] ?? null) ?? '—',
                'location' => $location !== '' ? $location : null,
            ];
        }

        return $presented;
    }

    /**
     * @param  array<string, mixed>|null  $shipping
     * @return list<array{label: string, value: string}>
     */
    public static function shippingDetails(?array $shipping): array
    {
        if ($shipping === null || $shipping === []) {
            return [];
        }

        return self::rows([
            'Method' => $shipping['label'] ?? $shipping['method_name'] ?? null,
            'Amount' => self::money($shipping['amount'] ?? null),
            'Code' => $shipping['method_code'] ?? null,
            'Type' => self::headline($shipping['method_type'] ?? null),
            'Minimum order' => self::money($shipping['min_order_amount'] ?? null),
            'Free over' => self::money($shipping['free_over_amount'] ?? null),
            'Source' => self::headline($shipping['source'] ?? null),
            'Calculated' => self::dateTime($shipping['calculated_at'] ?? null),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $coupon
     * @return list<array{label: string, value: string}>
     */
    public static function couponDetails(?array $coupon): array
    {
        if ($coupon === null || $coupon === []) {
            return [];
        }

        return self::rows([
            'Code' => $coupon['code'] ?? null,
            'Label' => $coupon['label'] ?? null,
            'Amount' => self::money($coupon['amount'] ?? null),
            'Source' => self::headline($coupon['source'] ?? null),
            'Captured' => self::dateTime($coupon['captured_at'] ?? null),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $customer
     * @return list<array{label: string, value: string}>
     */
    public static function customerDetails(?array $customer): array
    {
        if ($customer === null || $customer === []) {
            return [];
        }

        return self::rows([
            'Name' => $customer['name'] ?? null,
            'Email' => $customer['email'] ?? null,
            'Phone' => $customer['phone'] ?? null,
            'Captured' => self::dateTime($customer['captured_at'] ?? null),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<array{label: string, value: string}>
     */
    private static function rows(array $values): array
    {
        $rows = [];

        foreach ($values as $label => $value) {
            if (! filled($value)) {
                continue;
            }

            $rows[] = [
                'label' => $label,
                'value' => (string) $value,
            ];
        }

        return $rows;
    }

    private static function money(mixed $amount): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        if (! is_numeric($amount)) {
            return (string) $amount;
        }

        return Money::format((string) $amount);
    }

    private static function rate(mixed $rate): string
    {
        if ($rate === null || $rate === '') {
            return '—';
        }

        if (! is_numeric($rate)) {
            return (string) $rate;
        }

        return Money::format((string) $rate).'%';
    }

    private static function yesNo(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
    }

    private static function dateTime(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->timezone(config('app.timezone'))->format('d-m-Y H:i');
        } catch (\Throwable) {
            return $value;
        }
    }

    private static function headline(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        return Str::headline(str_replace('_', ' ', (string) $value));
    }
}
