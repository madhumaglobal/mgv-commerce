<?php

namespace App\Modules\Orders\Models;

use App\Core\Support\Quantity;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasUlids;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'name',
        'variant_name',
        'sku',
        'quantity',
        'unit_price',
        'line_total',
        'tax_class',
        'tax_rate',
        'tax_amount',
        'tax_snapshot',
        'product_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:4',
            'line_total' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'tax_snapshot' => 'array',
            'product_snapshot' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function quantityUnit(): ?string
    {
        $unit = $this->product_snapshot['unit'] ?? null;

        return filled($unit) ? Quantity::unit((string) $unit) : null;
    }

    public function soldByWeight(): bool
    {
        return $this->quantityUnit() !== null;
    }

    public function formattedQuantity(): string
    {
        return Quantity::label($this->quantity, $this->quantityUnit());
    }
}
