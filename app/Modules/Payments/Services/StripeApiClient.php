<?php

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Contracts\StripeClientContract;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeApiClient implements StripeClientContract
{
    private ?StripeClient $client = null;

    public function configure(array $credentials): void
    {
        $secret = (string) ($credentials['secret_key'] ?? '');

        if ($secret === '') {
            throw new PaymentProcessingException('Stripe secret key is incomplete.');
        }

        $this->client = new StripeClient($secret);
    }

    public function createPaymentIntent(array $payload): array
    {
        return $this->client()->paymentIntents->create($payload)->toArray();
    }

    public function retrievePaymentIntent(string $paymentIntentId): array
    {
        return $this->client()->paymentIntents->retrieve($paymentIntentId)->toArray();
    }

    public function createRefund(array $payload): array
    {
        return $this->client()->refunds->create($payload)->toArray();
    }

    public function constructWebhookEvent(string $payload, string $signatureHeader, string $webhookSecret): array
    {
        try {
            return Webhook::constructEvent($payload, $signatureHeader, $webhookSecret)->toArray();
        } catch (UnexpectedValueException|SignatureVerificationException $exception) {
            throw new PaymentProcessingException('Stripe webhook signature verification failed.', 0, $exception);
        }
    }

    private function client(): StripeClient
    {
        if (! $this->client) {
            throw new PaymentProcessingException('Stripe client has not been configured.');
        }

        return $this->client;
    }
}
