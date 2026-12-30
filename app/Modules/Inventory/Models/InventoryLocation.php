<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Database\Factories\InventoryLocationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryLocation extends Model
{
    /** @use HasFactory<InventoryLocationFactory> */
    use HasFactory, HasUlids;

    public const DEFAULT_CODE = 'default';

    protected $fillable = [
        'code',
        'name',
        'is_default',
        'is_active',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'meta' => 'array',
        ];
    }

    protected static function newFactory(): InventoryLocationFactory
    {
        return InventoryLocationFactory::new();
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }
}
