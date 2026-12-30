<?php

namespace App\Modules\Orders\Models;

use App\Core\Support\Money;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Database\Factories\OrderFactory;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Payments\Enums\PaymentMethod;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'number',
        'invoice_number',
        'invoiced_at',
        'placement_key',
        'customer_id',
        'email',
        'phone',
        'customer_name',
        'customer_snapshot',
        'billing_address',
        'shipping_address',
        'shipping_same_as_billing',
        'status',
        'currency',
        'subtotal',
        'discount_total',
        'coupon_code',
        'coupon_usage_id',
        'coupon_snapshot',
        'tax_total',
        'shipping_total',
        'grand_total',
        'prices_include_tax',
        'tax_breakdown',
        'shipping_method_id',
        'shipping_method_code',
        'shipping_method_name',
        'shipping_snapshot',
        'shipping_country_code',
        'shipping_state_code',
        'payment_method',
        'payment_status',
        'cart_id',
        'notes',
        'admin_notes',
        'placed_at',
        'cancelled_at',
        'completed_at',
        'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:4',
            'discount_total' => 'decimal:4',
            'tax_total' => 'decimal:4',
            'shipping_total' => 'decimal:4',
            'grand_total' => 'decimal:4',
            'prices_include_tax' => 'boolean',
            'shipping_same_as_billing' => 'boolean',
            'tax_breakdown' => 'array',
            'shipping_snapshot' => 'array',
            'billing_address' => 'array',
            'shipping_address' => 'array',
            'coupon_snapshot' => 'array',
            'customer_snapshot' => 'array',
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'placed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'refunded_at' => 'datetime',
            'invoiced_at' => 'datetime',
        ];
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function orderNotes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Historical tax total from the frozen snapshot — never recalculated from live rates.
     */
    public function snapshottedTaxTotal(): string
    {
        return (string) ($this->tax_breakdown['total'] ?? $this->tax_total);
    }

    public function shipmentStatus(): ?ShipmentStatus
    {
        $shipments = $this->relationLoaded('shipments')
            ? $this->shipments
            : $this->shipments()->get();

        $active = $shipments->filter(fn (Shipment $shipment) => $shipment->status !== ShipmentStatus::Cancelled);

        if ($active->isEmpty()) {
            $latest = $shipments->sortByDesc('updated_at')->first();

            return $latest?->status;
        }

        // Aggregate without coupling to OrderStatus — display-only.
        if ($active->every(fn (Shipment $shipment) => $shipment->status === ShipmentStatus::Delivered)) {
            return ShipmentStatus::Delivered;
        }

        if ($active->contains(fn (Shipment $shipment) => $shipment->status === ShipmentStatus::InTransit)) {
            return ShipmentStatus::InTransit;
        }

        if ($active->contains(fn (Shipment $shipment) => $shipment->status === ShipmentStatus::Shipped)) {
            return ShipmentStatus::Shipped;
        }

        if ($active->contains(fn (Shipment $shipment) => $shipment->status === ShipmentStatus::Processing)) {
            return ShipmentStatus::Processing;
        }

        return $active->sortByDesc('updated_at')->first()?->status;
    }

    public function isPaid(): bool
    {
        return $this->payment_status?->isSuccessfulCapture() ?? false;
    }

    public function isModifiable(): bool
    {
        return ! in_array($this->status, [OrderStatus::Cancelled, OrderStatus::Refunded], true)
            && ! $this->isPaid();
    }

    public function refundableAmount(): string
    {
        $payment = $this->latestPayment;
        if (! $payment || ! $payment->isCaptured()) {
            return Money::zero();
        }

        return Money::subtract((string) $payment->amount, (string) $payment->refunded_amount);
    }
}
