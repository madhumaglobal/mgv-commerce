<?php

namespace App\Modules\Payments\Contracts;

/**
 * Narrow wrapper around the official Stripe PHP SDK for testability.
 */
interface StripeClientContract
{
    /**
     * @param  array{secret_key: string}  $credentials
     */
    public function configure(array $credentials): void;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createPaymentIntent(array $payload): array;

    /**
     * @return array<string, mixed>
     */
    public function retrievePaymentIntent(string $paymentIntentId): array;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createRefund(array $payload): array;

    /**
     * @return array<string, mixed>
     */
    public function constructWebhookEvent(string $payload, string $signatureHeader, string $webhookSecret): array;
}
