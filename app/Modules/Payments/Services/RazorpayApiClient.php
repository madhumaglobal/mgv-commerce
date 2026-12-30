<?php

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Contracts\RazorpayClientContract;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\Error as RazorpayError;

class RazorpayApiClient implements RazorpayClientContract
{
    private ?Api $api = null;

    public function configure(array $credentials): void
    {
        $keyId = (string) ($credentials['key_id'] ?? '');
        $keySecret = (string) ($credentials['key_secret'] ?? '');

        if ($keyId === '' || $keySecret === '') {
            throw new PaymentProcessingException('Razorpay API credentials are incomplete.');
        }

        $this->api = new Api($keyId, $keySecret);
    }

    public function createOrder(array $payload): array
    {
        return $this->toArray($this->api()->order->create($payload));
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->toArray($this->api()->payment->fetch($paymentId));
    }

    public function fetchRefund(string $refundId): array
    {
        return $this->toArray($this->api()->refund->fetch($refundId));
    }

    public function refundPayment(string $paymentId, array $payload = []): array
    {
        return $this->toArray($this->api()->payment->fetch($paymentId)->refund($payload));
    }

    public function verifyPaymentSignature(array $attributes): void
    {
        try {
            $this->api()->utility->verifyPaymentSignature($attributes);
        } catch (RazorpayError $exception) {
            throw new PaymentProcessingException('Razorpay payment signature verification failed.', 0, $exception);
        }
    }

    public function verifyWebhookSignature(string $payload, string $signature, string $secret): void
    {
        try {
            $this->api()->utility->verifyWebhookSignature($payload, $signature, $secret);
        } catch (RazorpayError $exception) {
            throw new PaymentProcessingException('Razorpay webhook signature verification failed.', 0, $exception);
        }
    }

    private function api(): Api
    {
        if (! $this->api) {
            throw new PaymentProcessingException('Razorpay client has not been configured.');
        }

        return $this->api;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(mixed $entity): array
    {
        if (is_array($entity)) {
            return $entity;
        }

        if (is_object($entity) && method_exists($entity, 'toArray')) {
            /** @var array<string, mixed> $array */
            $array = $entity->toArray();

            return $array;
        }

        return (array) $entity;
    }
}
