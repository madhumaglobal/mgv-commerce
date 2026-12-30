<?php

namespace Tests\Support;

use App\Modules\Payments\Contracts\StripeClientContract;
use App\Modules\Payments\Exceptions\PaymentProcessingException;

class FakeStripeClient implements StripeClientContract
{
    /** @var array<string, mixed>|null */
    public ?array $lastCredentials = null;

    /** @var list<array<string, mixed>> */
    public array $createdIntents = [];

    /** @var list<array<string, mixed>> */
    public array $refundCalls = [];

    public bool $rejectWebhookSignature = false;

    /** @var array<string, array<string, mixed>> */
    private array $intents = [];

    private int $intentSequence = 0;

    private int $refundSequence = 0;

    public function configure(array $credentials): void
    {
        $this->lastCredentials = $credentials;
    }

    public function createPaymentIntent(array $payload): array
    {
        $this->intentSequence++;
        $id = 'pi_fake_'.$this->intentSequence;
        $intent = [
            'id' => $id,
            'object' => 'payment_intent',
            'amount' => $payload['amount'],
            'currency' => $payload['currency'],
            'status' => 'requires_payment_method',
            'client_secret' => $id.'_secret_fake',
            'metadata' => $payload['metadata'] ?? [],
        ];
        $this->intents[$id] = $intent;
        $this->createdIntents[] = $intent;

        return $intent;
    }

    /**
     * @param  array<string, mixed>  $intent
     */
    public function seedPaymentIntent(string $id, array $intent): void
    {
        $this->intents[$id] = array_merge([
            'id' => $id,
            'object' => 'payment_intent',
            'status' => 'succeeded',
            'amount' => 0,
            'currency' => 'usd',
            'client_secret' => $id.'_secret_fake',
        ], $intent);
    }

    public function retrievePaymentIntent(string $paymentIntentId): array
    {
        if (! isset($this->intents[$paymentIntentId])) {
            throw new PaymentProcessingException("Fake Stripe PaymentIntent [{$paymentIntentId}] not found.");
        }

        return $this->intents[$paymentIntentId];
    }

    public function createRefund(array $payload): array
    {
        $this->refundSequence++;
        $refund = [
            'id' => 're_fake_'.$this->refundSequence,
            'object' => 'refund',
            'amount' => $payload['amount'] ?? 0,
            'payment_intent' => $payload['payment_intent'] ?? null,
            'status' => 'succeeded',
            'metadata' => $payload['metadata'] ?? [],
        ];
        $this->refundCalls[] = $payload;

        return $refund;
    }

    public function constructWebhookEvent(string $payload, string $signatureHeader, string $webhookSecret): array
    {
        if ($this->rejectWebhookSignature) {
            throw new PaymentProcessingException('Stripe webhook signature verification failed.');
        }

        $expected = hash_hmac('sha256', $payload, $webhookSecret);
        if (! hash_equals($expected, $signatureHeader)) {
            throw new PaymentProcessingException('Stripe webhook signature verification failed.');
        }

        $decoded = json_decode($payload, true);
        if (! is_array($decoded)) {
            throw new PaymentProcessingException('Invalid Stripe webhook JSON.');
        }

        return $decoded;
    }
}
