<?php

namespace App\Modules\Payments\Database\Factories;

use App\Core\Support\Money;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $reference = 'txn_'.Str::lower(Str::random(16));

        return [
            'order_id' => Order::factory(),
            'method' => PaymentMethod::Cod,
            'status' => PaymentStatus::Pending,
            'amount' => Money::of('100.0000'),
            'refunded_amount' => Money::zero(),
            'currency' => 'USD',
            'intent_id' => $reference,
            'transaction_reference' => $reference,
            'idempotency_key' => (string) Str::ulid(),
            'mode' => PaymentMode::Test,
            'provider' => 'cod',
            'gateway' => 'cod',
            'meta' => [],
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function card(): static
    {
        return $this->state(fn () => [
            'method' => PaymentMethod::Card,
            'provider' => 'test',
            'gateway' => 'test',
        ]);
    }
}
