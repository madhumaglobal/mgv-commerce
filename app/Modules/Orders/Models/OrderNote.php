<?php

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderNote extends Model
{
    use HasUlids;

    public const VISIBILITY_ADMIN = 'admin';

    public const VISIBILITY_CUSTOMER = 'customer';

    protected $fillable = [
        'order_id',
        'visibility',
        'body',
        'author_type',
        'author_id',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isCustomerVisible(): bool
    {
        return $this->visibility === self::VISIBILITY_CUSTOMER;
    }
}
