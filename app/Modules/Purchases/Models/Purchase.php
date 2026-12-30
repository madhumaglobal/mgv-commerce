<?php

namespace App\Modules\Purchases\Models;

use App\Modules\Purchases\Enums\PurchaseStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use HasUlids;

    protected $fillable = [
        'number',
        'entry_key',
        'supplier_id',
        'supplier_name',
        'reference',
        'purchased_on',
        'status',
        'currency',
        'total',
        'notes',
        'created_by',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'purchased_on' => 'date',
            'status' => PurchaseStatus::class,
            'total' => 'decimal:4',
            'cancelled_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
