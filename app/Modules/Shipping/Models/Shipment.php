<?php

namespace App\Modules\Shipping\Models;

use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Database\Factories\ShipmentFactory;
use App\Modules\Shipping\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'order_id',
        'sequence',
        'shipping_method_id',
        'method_name',
        'provider_key',
        'provider_name',
        'amount',
        'tracking_number',
        'tracking_url',
        'shipment_date',
        'status',
        'shipped_at',
        'delivered_at',
        'notes',
        'notify_customer',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'status' => ShipmentStatus::class,
            'shipment_date' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'notify_customer' => 'boolean',
            'meta' => 'array',
            'sequence' => 'integer',
        ];
    }

    protected static function newFactory(): ShipmentFactory
    {
        return ShipmentFactory::new();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ShipmentStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function isCancelled(): bool
    {
        return $this->status === ShipmentStatus::Cancelled;
    }

    public function isActive(): bool
    {
        return ! $this->isCancelled();
    }

    public function resolvedTrackingUrl(): ?string
    {
        if (filled($this->tracking_url)) {
            return $this->tracking_url;
        }

        return null;
    }
}
