<?php

namespace App\Modules\Promotions\Models;

use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use App\Modules\Customers\Models\Customer;
use App\Modules\Promotions\Database\Factories\CouponFactory;
use App\Modules\Promotions\Enums\CouponType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'min_subtotal',
        'max_discount',
        'usage_limit',
        'usage_per_customer',
        'times_used',
        'allows_stacking',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'decimal:4',
            'min_subtotal' => 'decimal:4',
            'max_discount' => 'decimal:4',
            'usage_limit' => 'integer',
            'usage_per_customer' => 'integer',
            'times_used' => 'integer',
            'allows_stacking' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    protected static function newFactory(): CouponFactory
    {
        return CouponFactory::new();
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'coupon_product');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'coupon_category');
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'coupon_customer');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isCurrentlyValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }

    public function hasProductRestrictions(): bool
    {
        if ($this->relationLoaded('products')) {
            return $this->products->isNotEmpty();
        }

        return $this->products()->exists();
    }

    public function hasCategoryRestrictions(): bool
    {
        if ($this->relationLoaded('categories')) {
            return $this->categories->isNotEmpty();
        }

        return $this->categories()->exists();
    }

    public function hasCustomerRestrictions(): bool
    {
        if ($this->relationLoaded('customers')) {
            return $this->customers->isNotEmpty();
        }

        return $this->customers()->exists();
    }

    public function remainingUses(): ?int
    {
        if ($this->usage_limit === null) {
            return null;
        }

        return max(0, (int) $this->usage_limit - (int) $this->times_used);
    }
}
