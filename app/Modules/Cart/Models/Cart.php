<?php

namespace App\Modules\Cart\Models;

use App\Modules\Customers\Models\Customer;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasUlids;

    protected $fillable = [
        'customer_id',
        'guest_token_hash',
        'coupon_code',
        'currency',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('created_at');
    }

    public function isGuest(): bool
    {
        return $this->customer_id === null;
    }
}
