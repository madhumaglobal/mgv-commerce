<?php

namespace App\Modules\Purchases\Models;

use App\Modules\Customers\Support\CustomerContactNormalizer;
use App\Modules\Purchases\Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'tax_number',
        'address',
        'notes',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Supplier $supplier) {
            if ($supplier->isDirty('phone')) {
                $supplier->phone = CustomerContactNormalizer::phone($supplier->phone);
                $supplier->phone_normalized = CustomerContactNormalizer::phoneKey($supplier->phone);
            }
        });
    }

    protected static function newFactory(): SupplierFactory
    {
        return SupplierFactory::new();
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
