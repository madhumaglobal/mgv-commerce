<?php

namespace App\Modules\Shipping\Models;

use App\Modules\Shipping\Database\Factories\ShippingMethodFactory;
use App\Modules\Shipping\Enums\ShippingMethodType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingMethod extends Model
{
    /** @use HasFactory<ShippingMethodFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'shipping_zone_id',
        'name',
        'code',
        'type',
        'flat_amount',
        'free_over_amount',
        'min_order_amount',
        'weight_rate_per_unit',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => ShippingMethodType::class,
            'flat_amount' => 'decimal:4',
            'free_over_amount' => 'decimal:4',
            'min_order_amount' => 'decimal:4',
            'weight_rate_per_unit' => 'decimal:4',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function newFactory(): ShippingMethodFactory
    {
        return ShippingMethodFactory::new();
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    public function weightRates(): HasMany
    {
        return $this->hasMany(ShippingMethodWeightRate::class)->orderBy('min_weight');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
