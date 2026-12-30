<?php

namespace App\Modules\Api\Support;

final class WebhookSignature
{
    public static function sign(string $payload, string $secret, int $timestamp): string
    {
        $base = $timestamp.'.'.$payload;

        return hash_hmac('sha256', $base, $secret);
    }

    public static function headerValue(string $signature, int $timestamp): string
    {
        return 't='.$timestamp.',v1='.$signature;
    }

    public static function verify(string $payload, string $secret, string $header, int $toleranceSeconds = 300): bool
    {
        $parts = [];
        foreach (explode(',', $header) as $segment) {
            [$key, $value] = array_pad(explode('=', trim($segment), 2), 2, null);
            if ($key !== null && $value !== null) {
                $parts[$key] = $value;
            }
        }

        $timestamp = isset($parts['t']) ? (int) $parts['t'] : 0;
        $signature = $parts['v1'] ?? '';

        if ($timestamp < 1 || $signature === '') {
            return false;
        }

        if (abs(time() - $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = self::sign($payload, $secret, $timestamp);

        return hash_equals($expected, $signature);
    }
}
