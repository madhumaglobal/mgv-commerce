<?php

namespace App\Modules\Tax\Models;

use App\Modules\Tax\Database\Factories\TaxClassFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxClass extends Model
{
    /** @use HasFactory<TaxClassFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): TaxClassFactory
    {
        return TaxClassFactory::new();
    }

    public function rates(): HasMany
    {
        return $this->hasMany(TaxRate::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
