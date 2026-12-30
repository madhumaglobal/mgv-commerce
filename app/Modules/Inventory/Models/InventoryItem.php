<?php

namespace App\Modules\Inventory\Models;

use App\Core\Support\Quantity;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'inventory_location_id',
        'product_variant_id',
        'product_id',
        'sku',
        'stock_reference',
        'on_hand',
        'reserved',
    ];

    protected function casts(): array
    {
        return [
            'on_hand' => 'decimal:3',
            'reserved' => 'decimal:3',
        ];
    }

    protected static function newFactory(): InventoryItemFactory
    {
        return InventoryItemFactory::new();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'inventory_location_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function availableQuantity(): string
    {
        return Quantity::max('0', Quantity::subtract($this->on_hand, $this->reserved));
    }

    public function isOutOfStock(): bool
    {
        return ! Quantity::isPositive($this->availableQuantity());
    }

    public function isLowStock(int $threshold): bool
    {
        $available = $this->availableQuantity();

        return Quantity::isPositive($available) && ! Quantity::isLessThan((string) $threshold, $available);
    }
}
