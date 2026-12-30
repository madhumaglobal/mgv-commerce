<?php

namespace App\Modules\Payments\Support;

final class SecretRedactor
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'secret',
        'secret_key',
        'api_key',
        'api_secret',
        'webhook_secret',
        'password',
        'token',
        'access_token',
        'private_key',
        'client_secret',
        'authorization',
        'credentials',
    ];

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $extraKeys
     * @return array<string, mixed>
     */
    public static function redact(array $payload, array $extraKeys = []): array
    {
        $keys = array_unique([...self::SENSITIVE_KEYS, ...$extraKeys]);

        return self::walk($payload, $keys);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private static function walk(array $payload, array $keys): array
    {
        $redacted = [];

        foreach ($payload as $key => $value) {
            $normalized = strtolower((string) $key);

            if (in_array($normalized, $keys, true) || self::keyLooksSensitive($normalized)) {
                $redacted[$key] = '[redacted]';

                continue;
            }

            $redacted[$key] = is_array($value) ? self::walk($value, $keys) : $value;
        }

        return $redacted;
    }

    private static function keyLooksSensitive(string $key): bool
    {
        foreach (['secret', 'password', 'token', 'credential'] as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
