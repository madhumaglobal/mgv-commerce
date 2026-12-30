<?php

namespace Tests\Support;

use App\Modules\Payments\Contracts\RazorpayClientContract;
use App\Modules\Payments\Exceptions\PaymentProcessingException;

/**
 * In-memory Razorpay SDK stand-in for feature tests.
 */
class FakeRazorpayClient implements RazorpayClientContract
{
    /** @var array<string, mixed>|null */
    public ?array $lastCredentials = null;

    /** @var list<array<string, mixed>> */
    public array $createdOrders = [];

    /** @var list<array{payment_id: string, payload: array<string, mixed>}> */
    public array $refundCalls = [];

    public bool $rejectPaymentSignature = false;

    public bool $rejectWebhookSignature = false;

    /** @var array<string, array<string, mixed>> */
    private array $payments = [];

    /** @var array<string, array<string, mixed>> */
    private array $refunds = [];

    private int $orderSequence = 0;

    private int $paymentSequence = 0;

    private int $refundSequence = 0;

    public function configure(array $credentials): void
    {
        $this->lastCredentials = $credentials;
    }

    public function createOrder(array $payload): array
    {
        $this->orderSequence++;
        $order = [
            'id' => 'order_fake_'.$this->orderSequence,
            'entity' => 'order',
            'amount' => $payload['amount'],
            'currency' => $payload['currency'],
            'receipt' => $payload['receipt'] ?? null,
            'status' => 'created',
            'notes' => $payload['notes'] ?? [],
        ];
        $this->createdOrders[] = $order;

        return $order;
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    public function seedPayment(string $paymentId, array $payment): void
    {
        $this->payments[$paymentId] = array_merge([
            'id' => $paymentId,
            'entity' => 'payment',
            'status' => 'captured',
            'amount' => 0,
            'currency' => 'INR',
            'order_id' => null,
            'method' => 'card',
        ], $payment);
    }

    public function fetchPayment(string $paymentId): array
    {
        if (! isset($this->payments[$paymentId])) {
            throw new PaymentProcessingException("Fake Razorpay payment [{$paymentId}] not found.");
        }

        return $this->payments[$paymentId];
    }

    public function fetchRefund(string $refundId): array
    {
        if (! isset($this->refunds[$refundId])) {
            throw new PaymentProcessingException("Fake Razorpay refund [{$refundId}] not found.");
        }

        return $this->refunds[$refundId];
    }

    public function refundPayment(string $paymentId, array $payload = []): array
    {
        $this->refundSequence++;
        $refundId = 'rfnd_fake_'.$this->refundSequence;
        $refund = [
            'id' => $refundId,
            'entity' => 'refund',
            'amount' => $payload['amount'] ?? 0,
            'payment_id' => $paymentId,
            'status' => 'processed',
            'notes' => $payload['notes'] ?? [],
        ];
        $this->refunds[$refundId] = $refund;
        $this->refundCalls[] = ['payment_id' => $paymentId, 'payload' => $payload];

        return $refund;
    }

    public function verifyPaymentSignature(array $attributes): void
    {
        if ($this->rejectPaymentSignature) {
            throw new PaymentProcessingException('Razorpay payment signature verification failed.');
        }

        foreach (['razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature'] as $key) {
            if (! filled($attributes[$key] ?? null)) {
                throw new PaymentProcessingException('Razorpay payment signature verification failed.');
            }
        }
    }

    public function verifyWebhookSignature(string $payload, string $signature, string $secret): void
    {
        if ($this->rejectWebhookSignature) {
            throw new PaymentProcessingException('Razorpay webhook signature verification failed.');
        }

        $expected = hash_hmac('sha256', $payload, $secret);
        if (! hash_equals($expected, $signature)) {
            throw new PaymentProcessingException('Razorpay webhook signature verification failed.');
        }
    }

    public function nextPaymentId(): string
    {
        $this->paymentSequence++;

        return 'pay_fake_'.$this->paymentSequence;
    }
}
