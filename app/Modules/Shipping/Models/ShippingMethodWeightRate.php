<?php

namespace App\Modules\Shipping\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingMethodWeightRate extends Model
{
    use HasUlids;

    protected $fillable = [
        'shipping_method_id',
        'min_weight',
        'max_weight',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'min_weight' => 'decimal:4',
            'max_weight' => 'decimal:4',
            'amount' => 'decimal:4',
        ];
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }
}
