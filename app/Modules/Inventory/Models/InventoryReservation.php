<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReservation extends Model
{
    use HasUlids;

    protected $fillable = [
        'inventory_item_id',
        'product_variant_id',
        'quantity',
        'status',
        'reference_type',
        'reference_id',
        'idempotency_key',
        'expires_at',
        'committed_at',
        'released_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'status' => ReservationStatus::class,
            'expires_at' => 'datetime',
            'committed_at' => 'datetime',
            'released_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
