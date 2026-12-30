<?php

namespace App\Modules\Payments\Models;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Database\Factories\PaymentFactory;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'order_id',
        'method',
        'status',
        'amount',
        'refunded_amount',
        'currency',
        'intent_id',
        'transaction_reference',
        'refund_reference',
        'idempotency_key',
        'mode',
        'provider',
        'gateway',
        'failure_reason',
        'meta',
        'paid_at',
        'failed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'mode' => PaymentMode::class,
            'amount' => 'decimal:4',
            'refunded_amount' => 'decimal:4',
            'meta' => 'array',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function newFactory(): PaymentFactory
    {
        return PaymentFactory::new();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function webhookDeliveries(): HasMany
    {
        return $this->hasMany(PaymentWebhookDelivery::class);
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid
            || $this->status === PaymentStatus::PartiallyRefunded;
    }

    public function isCaptured(): bool
    {
        return $this->status?->isSuccessfulCapture() ?? false;
    }

    public function gatewayIdentifier(): string
    {
        return (string) ($this->gateway ?: $this->provider ?: '');
    }
}
