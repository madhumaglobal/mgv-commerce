<?php

namespace App\Modules\Promotions\Models;

use App\Modules\Customers\Models\Customer;
use App\Modules\Promotions\Enums\CouponUsageStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponUsage extends Model
{
    use HasUlids;

    protected $fillable = [
        'coupon_id',
        'customer_id',
        'order_id',
        'cart_id',
        'discount_amount',
        'free_shipping',
        'status',
        'redeemed_at',
        'released_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'discount_amount' => 'decimal:4',
            'free_shipping' => 'boolean',
            'status' => CouponUsageStatus::class,
            'redeemed_at' => 'datetime',
            'released_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isRedeemed(): bool
    {
        return $this->status === CouponUsageStatus::Redeemed;
    }
}
