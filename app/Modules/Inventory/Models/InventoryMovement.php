<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Enums\InventoryMovementType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use HasUlids;

    protected $fillable = [
        'inventory_item_id',
        'inventory_location_id',
        'product_variant_id',
        'type',
        'quantity',
        'on_hand_delta',
        'reserved_delta',
        'on_hand_before',
        'on_hand_after',
        'reserved_before',
        'reserved_after',
        'reason',
        'reference_type',
        'reference_id',
        'idempotency_key',
        'actor_type',
        'actor_id',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'type' => InventoryMovementType::class,
            'quantity' => 'decimal:3',
            'on_hand_delta' => 'decimal:3',
            'reserved_delta' => 'decimal:3',
            'on_hand_before' => 'decimal:3',
            'on_hand_after' => 'decimal:3',
            'reserved_before' => 'decimal:3',
            'reserved_after' => 'decimal:3',
            'meta' => 'array',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'inventory_location_id');
    }
}
