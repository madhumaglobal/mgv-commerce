<?php

namespace App\Services\MgOne;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Checks a Pro license with Madhuma Global. Free core never depends on this call.
 */
class ProductProClient
{
    /**
     * @return array{valid: bool, expires_at: string|null}
     *
     * @throws ProductProException
     */
    public function validate(string $licenseKey, string $siteUrl): array
    {
        $base = rtrim((string) config('mgone.api_url'), '/');
        $productCode = (string) config('mgone.product_code');

        if ($base === '' || $productCode === '') {
            throw new ProductProException('The license API URL is not configured.');
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout(3)
                ->timeout((int) config('mgone.timeout', 15))
                ->withUserAgent('MGV-Commerce-Pro')
                ->post($base.'/products/'.rawurlencode($productCode).'/pro/validate', [
                    'license_key' => $licenseKey,
                    'site_url' => $siteUrl,
                ]);
        } catch (ConnectionException $e) {
            throw new ProductProException('The license service could not be reached. Please try again.', 0, $e);
        } catch (Throwable $e) {
            throw new ProductProException('The Pro license could not be checked. Please try again.', 0, $e);
        }

        $decoded = $response->json();

        if ($response->failed() || ! is_array($decoded) || ! is_array($decoded['data'] ?? null)) {
            throw new ProductProException('The Pro license could not be checked. Please try again.');
        }

        $expires = $decoded['data']['expires_at'] ?? null;

        return [
            'valid' => (bool) ($decoded['data']['valid'] ?? false),
            'expires_at' => is_string($expires) && $expires !== '' ? $expires : null,
        ];
    }
}
