<?php

namespace App\Modules\Customers\Support;

final class CustomerContactNormalizer
{
    public static function email(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    public static function name(?string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $name) ?? '');
    }

    public static function phone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $trimmed = trim($phone);
        if ($trimmed === '') {
            return null;
        }

        // Keep a leading +, digits, spaces, dashes, and parentheses only.
        $normalized = preg_replace('/[^\d+\-\s().]/', '', $trimmed) ?? '';
        $normalized = trim(preg_replace('/\s+/', ' ', $normalized) ?? '');

        return $normalized === '' ? null : $normalized;
    }

    /**
     * Digits-only identity used for uniqueness and lookup.
     * Numbers with 10 or more digits compare on the last 10 so a country code still matches the local mobile.
     */
    public static function phoneKey(?string $phone): ?string
    {
        $normalized = self::phone($phone);

        if ($normalized === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $normalized) ?? '';

        if (strlen($digits) < 8) {
            return null;
        }

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }

    /**
     * @param  array<string, mixed>  $address
     * @return array<string, mixed>
     */
    public static function address(array $address): array
    {
        return [
            'label' => filled($address['label'] ?? null) ? self::name((string) $address['label']) : null,
            'name' => self::name((string) ($address['name'] ?? '')),
            'phone' => self::phone($address['phone'] ?? null),
            'company' => filled($address['company'] ?? null) ? self::name((string) $address['company']) : null,
            'line1' => trim((string) ($address['line1'] ?? '')),
            'line2' => filled($address['line2'] ?? null) ? trim((string) $address['line2']) : null,
            'city' => trim((string) ($address['city'] ?? '')),
            'state' => filled($address['state'] ?? null) ? trim((string) $address['state']) : null,
            'postal_code' => trim((string) ($address['postal_code'] ?? '')),
            'country_code' => strtoupper(trim((string) ($address['country_code'] ?? ''))),
            'is_default_billing' => (bool) ($address['is_default_billing'] ?? false),
            'is_default_shipping' => (bool) ($address['is_default_shipping'] ?? false),
        ];
    }
}
