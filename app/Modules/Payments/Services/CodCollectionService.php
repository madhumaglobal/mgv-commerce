<?php

namespace App\Modules\Payments\Services;

use App\Core\Support\Money;
use App\Modules\Checkout\Services\CheckoutService;
use App\Modules\Payments\Enums\PaymentEventType;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Exceptions\PaymentProcessingException;
use App\Modules\Payments\Gateways\CodPaymentGateway;
use App\Modules\Payments\Models\CodSettlement;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Tracks COD cash collection and back-office settlement of collected funds.
 */
class CodCollectionService
{
    public function __construct(
        private readonly PaymentProcessor $processor,
        private readonly PaymentHistoryRecorder $history,
        private readonly CheckoutService $checkout,
    ) {}

    public function collect(Payment $payment, ?string $userId = null, ?string $notes = null): Payment
    {
        $this->assertCod($payment);

        if ($payment->isPaid() && ($payment->meta['cod_status'] ?? null) === CodPaymentGateway::COD_STATUS_COLLECTED) {
            return $payment->fresh(['events']) ?? $payment;
        }

        return DB::transaction(function () use ($payment, $userId, $notes) {
            $result = $this->processor->verify($payment, [
                'outcome' => 'collected',
                'collected_by' => $userId,
                'collected_at' => now()->toIso8601String(),
                'notes' => $notes,
            ]);

            if (! $result->successful || $result->status !== PaymentStatus::Paid) {
                throw new PaymentProcessingException($result->message ?? 'COD collection failed.');
            }

            $fresh = $payment->fresh() ?? $payment;

            CodSettlement::query()->create([
                'payment_id' => $fresh->id,
                'order_id' => $fresh->order_id,
                'type' => CodSettlement::TYPE_COLLECTED,
                'amount' => $fresh->amount,
                'currency' => $fresh->currency,
                'recorded_by' => $userId,
                'recorded_at' => now(),
                'notes' => $notes,
                'meta' => ['source' => 'admin_collection'],
            ]);

            $this->history->record($fresh, PaymentEventType::Collected, 'COD cash collection recorded.', [
                'collected_by' => $userId,
                'notes' => $notes,
            ]);

            $this->checkout->applyPaymentOutcome($fresh->order, PaymentStatus::Paid);

            return $fresh->fresh(['events', 'order']) ?? $fresh;
        });
    }

    public function settle(Payment $payment, ?string $userId = null, ?string $notes = null, ?string $amount = null): CodSettlement
    {
        $this->assertCod($payment);

        if (! $payment->isPaid() || ($payment->meta['cod_status'] ?? null) === CodPaymentGateway::COD_STATUS_AWAITING) {
            throw new PaymentProcessingException('Collect COD payment before recording a settlement.');
        }

        $existing = CodSettlement::query()
            ->where('payment_id', $payment->id)
            ->where('type', CodSettlement::TYPE_SETTLED)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($payment, $userId, $notes, $amount) {
            $settleAmount = Money::of($amount ?? (string) $payment->amount);

            $settlement = CodSettlement::query()->create([
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'type' => CodSettlement::TYPE_SETTLED,
                'amount' => $settleAmount,
                'currency' => $payment->currency,
                'recorded_by' => $userId,
                'recorded_at' => now(),
                'notes' => $notes,
                'meta' => ['source' => 'admin_settlement'],
            ]);

            $payment->forceFill([
                'meta' => array_merge($payment->meta ?? [], [
                    'cod_status' => CodPaymentGateway::COD_STATUS_SETTLED,
                    'settled_at' => now()->toIso8601String(),
                    'settled_by' => $userId,
                    'settlement_id' => $settlement->id,
                ]),
            ])->save();

            $this->history->record($payment, PaymentEventType::Settled, 'COD settlement recorded.', [
                'settlement_id' => $settlement->id,
                'amount' => $settleAmount,
                'settled_by' => $userId,
                'notes' => $notes,
            ]);

            return $settlement;
        });
    }

    private function assertCod(Payment $payment): void
    {
        if ($payment->gateway !== CodPaymentGateway::IDENTIFIER && $payment->method?->value !== 'cod') {
            throw new PaymentProcessingException('Payment is not a cash on delivery payment.');
        }
    }
}
