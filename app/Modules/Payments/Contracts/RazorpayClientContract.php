<?php

namespace App\Modules\Payments\Contracts;

/**
 * Narrow wrapper around the official Razorpay PHP SDK for testability.
 */
interface RazorpayClientContract
{
    /**
     * @param  array{key_id: string, key_secret: string}  $credentials
     */
    public function configure(array $credentials): void;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createOrder(array $payload): array;

    /**
     * @return array<string, mixed>
     */
    public function fetchPayment(string $paymentId): array;

    /**
     * @return array<string, mixed>
     */
    public function fetchRefund(string $refundId): array;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function refundPayment(string $paymentId, array $payload = []): array;

    /**
     * @param  array{razorpay_order_id: string, razorpay_payment_id: string, razorpay_signature: string}  $attributes
     */
    public function verifyPaymentSignature(array $attributes): void;

    public function verifyWebhookSignature(string $payload, string $signature, string $secret): void;
}
